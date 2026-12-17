<?php
declare(strict_types=1);
// Disposable CI database only. Never run against a real site.
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'){http_response_code(404);exit(1);}
[$unused,$phase,$root,$snapshot]=$argv;
if(!in_array($phase,['before','after'],true)||!is_dir($root)){throw new RuntimeException('Invalid test arguments');}
require $root.'/core/bootstrap.php';
$db=['host'=>'127.0.0.1','port'=>3306,'name'=>'postmo_ci','user'=>'postmo_ci','password'=>'postmo_ci_fixture'];
function check_upgrade(bool $ok,string $what):void{if(!$ok){throw new RuntimeException($what);}echo "PASS: $what\n";}
function snapshot_rows(PDO $pdo):array{
    $out=[];
    foreach($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){
        if(!preg_match('/\Acms_[a-z_]+\z/D',$table)){throw new RuntimeException('Unexpected table');}
        if($table==='cms_schema_migrations'){continue;}
        $rows=$pdo->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);
        if($table==='cms_materials'){
            foreach($rows as &$row){unset($row['summary']);}unset($row);
        }
        if($table==='cms_content_types'){
            foreach($rows as &$row){if($row['machine_name']==='page'){$row['machine_name']='material';}}unset($row);
        }
        if($table==='cms_settings'){
            foreach($rows as &$row){if($row['name']==='catalog_config'){$row['value']='verified separately';}}unset($row);
        }
        $encoded=array_map(static function(array $row):string{ksort($row);return json_encode($row,JSON_THROW_ON_ERROR);},$rows);
        sort($encoded,SORT_STRING);$out[$table]=$encoded;
    }
    ksort($out);return $out;
}
if($phase==='before'){
    check_upgrade(CMS_VERSION==='3.2.8'&&CMS_SCHEMA_VERSION===20,'old code');
    require $root.'/core/installer.php';
    $pdo=connect_database($db);
    check_upgrade($pdo->query('SHOW TABLES')->fetchAll()===[],'empty disposable database');
    install_cms($db,'Postmo migration fixture','fixture_admin','fixture-password-123');
    $pdo=connect_database($db);
    $base=(int)$pdo->query("SELECT id FROM cms_content_types WHERE machine_name='material'")->fetchColumn();
    $author=(int)$pdo->query("SELECT id FROM cms_users WHERE username='fixture_admin'")->fetchColumn();
    check_upgrade($base>0&&$author>0&&schema_version($pdo)===20,'old schema');
    $pdo->exec("INSERT INTO cms_content_types(machine_name,label,description) VALUES('concept','Понятие','Fixture')");
    $concept=(int)$pdo->lastInsertId();
    $q=$pdo->prepare("INSERT INTO cms_materials(title,body,material_date,status,author_id) VALUES(?,?,'2026-12-17',?,?)");
    foreach([['Словник','Текст страницы','published',$base],['Понятие','Текст понятия','draft',$concept],['Статья','Текст статьи','published',$concept]] as [$title,$body,$status,$type]){
        $q->execute([$title,$body,$status,$author]);$id=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO cms_material_type_map(material_id,type_id) VALUES(?,?)')->execute([$id,$type]);
    }
    $pdo->prepare('INSERT INTO cms_settings(name,value) VALUES(?,?)')->execute(['catalog_config','{"home":"alphabetical","scope":"selected","types":["material","concept"],"labels":{"material":"Страницы","concept":"Понятия"}}']);
    file_put_contents($snapshot,json_encode(['base'=>$base,'rows'=>snapshot_rows($pdo)],JSON_THROW_ON_ERROR),LOCK_EX);
}else{
    check_upgrade(CMS_VERSION==='3.3.0'&&CMS_SCHEMA_VERSION===22,'new code');
    $pdo=connect_database($db);
    $old=json_decode(file_get_contents($snapshot),true,64,JSON_THROW_ON_ERROR);
    check_upgrade(schema_version($pdo)===20,'source schema 20');
    // A conflict must not modify the old type or schema.
    $pdo->exec("INSERT INTO cms_content_types(machine_name,label,description) VALUES('page','Conflict','Fixture')");
    $rejected=false;
    try{update_schema($pdo);}catch(RuntimeException $error){$rejected=true;}
    check_upgrade($rejected&&schema_version($pdo)===20&&(int)$pdo->query("SELECT id FROM cms_content_types WHERE machine_name='material'")->fetchColumn()===$old['base'],'conflicting page type rejected');
    $pdo->exec("DELETE FROM cms_content_types WHERE machine_name='page'");
    update_schema($pdo);
    check_upgrade(schema_version($pdo)===22,'schema migrated 20 to 22');
    check_upgrade((int)$pdo->query("SELECT id FROM cms_content_types WHERE machine_name='page'")->fetchColumn()===$old['base'],'base type ID preserved');
    check_upgrade((int)$pdo->query('SELECT COUNT(*) FROM cms_materials WHERE summary IS NOT NULL')->fetchColumn()===0,'new summary column without invented data');
    $catalog=json_decode($pdo->query("SELECT value FROM cms_settings WHERE name='catalog_config'")->fetchColumn(),true,32,JSON_THROW_ON_ERROR);
    check_upgrade($catalog['types']===['page','concept']&&$catalog['labels']===['concept'=>'Понятия','page'=>'Страницы']&&$catalog['home']==='alphabetical','catalog converted');
    check_upgrade(snapshot_rows($pdo)===$old['rows'],'existing fixture records preserved in every table');
    update_schema($pdo);
    check_upgrade(schema_version($pdo)===22&&snapshot_rows($pdo)===$old['rows'],'repeat update is harmless');
}
