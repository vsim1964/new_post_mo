<?php
declare(strict_types=1);

// Stable page-type codes are shared by routing, aliases, menus and block visibility.
// Source is a data category, not a content type or a template.
function page_registry(): array
{
    return [
        'home'=>['label'=>'Главная страница','source'=>'Настраиваемый источник','script'=>'index.php','identity'=>null,'alias'=>false,'template'=>'home'],
        'catalog'=>['label'=>'Каталог материалов','source'=>'Выборка материалов','script'=>'catalog.php','identity'=>null,'alias'=>true,'template'=>'catalog'],
        'section'=>['label'=>'Раздел материалов','source'=>'Тип материала','script'=>'catalog.php','identity'=>'type','alias'=>true,'template'=>'catalog'],
        'material'=>['label'=>'Страница материала','source'=>'Материал','script'=>'material.php','identity'=>'id','alias'=>true,'template'=>'material'],
        'taxonomy'=>['label'=>'Каталог словарей','source'=>'Список словарей','script'=>'taxonomy.php','identity'=>null,'alias'=>true,'template'=>'taxonomy'],
        'vocabulary'=>['label'=>'Страница словаря','source'=>'Словарь','script'=>'vocabulary.php','identity'=>'id','alias'=>true,'template'=>'vocabulary'],
        'term'=>['label'=>'Страница термина','source'=>'Термин и связанные материалы','script'=>'term.php','identity'=>'id','alias'=>true,'template'=>'term'],
        'search'=>['label'=>'Страница поиска','source'=>'Поисковая выборка','script'=>'search.php','identity'=>null,'alias'=>true,'template'=>'search'],
        'views'=>['label'=>'Каталог представлений','source'=>'Список представлений','script'=>'views.php','identity'=>null,'alias'=>true,'template'=>'views'],
        'view'=>['label'=>'Страница представления','source'=>'Представление','script'=>'view.php','identity'=>'name','alias'=>true,'template'=>'view-results'],
    ];
}

function page_type_labels(bool $aliasOnly=false): array
{
    $out=[];
    foreach(page_registry() as $kind=>$def){if(!$aliasOnly||$def['alias']){$out[$kind]=$def['label'];}}
    return $out;
}

function page_system_path(string $kind,int $id=0,?string $name=null): ?string
{
    $def=page_registry()[$kind]??null;if(!$def){return null;}
    if($def['identity']===null){return $id===0?($kind==='home'?'':$def['script']):null;}
    if($id<1){return null;}
    if($def['identity']==='name'){
        return $name!==null&&preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D',$name)?$def['script'].'?name='.rawurlencode($name):null;
    }
    return $def['script'].'?'.$def['identity'].'='.$id;
}

// Canonical identity is separated from query parameters such as pagination and search.
function page_path_parts(string $path): array
{
    $parts=explode('?',$path,2);$script=$parts[0];$params=$parts[1]??'';
    $identity=null;
    if(in_array($script,['material.php','term.php','vocabulary.php'],true)){$identity='id';}
    elseif($script==='view.php'){$identity='name';}
    elseif($script==='catalog.php'){$identity='type';}
    if($identity===null){return [$script,$params];}
    $rest=[];$value=null;
    foreach($params===''?[]:explode('&',$params) as $part){
        $kv=explode('=',$part,2);
        if($kv[0]===$identity&&$value===null){$value=$kv[1]??'';}else{$rest[]=$part;}
    }
    if($script==='catalog.php'&&($value===null||$value==='0'||$value==='')){return [$script,implode('&',$rest)];}
    if($value===null){return [$path,''];}
    return [$script.'?'.$identity.'='.$value,implode('&',$rest)];
}

function page_is_system_path(string $path): bool
{
    $script=explode('?',$path,2)[0];
    foreach(page_registry() as $kind=>$def){if($kind!=='home'&&$script===$def['script']){return true;}}
    return false;
}

function page_target_context(string $kind,int $id=0,string $name=''): array
{
    if(!isset(page_registry()[$kind])){throw new InvalidArgumentException('Неизвестный тип страницы.');}
    $context=['scope'=>$kind];
    if(page_registry()[$kind]['identity']!==null&&$id>0){$context['page_id']=$id;}
    if($kind==='view'){$context['key']=$name;}
    elseif(in_array($kind,['material','term','vocabulary','section'],true)){$context['key']=(string)$id;}
    return $context;
}

// The Postmo content profile is independent of the current visual theme.
// Existing encyclopedia installations are detected from their content types.
function page_catalog_profile(array $settings,array $types): string
{
    $profile=$settings['catalog_profile']??'';
    if(in_array($profile,['general','postmo'],true)){return $profile;}
    $names=array_column($types,'machine_name');
    return !array_diff(['concept','school_of_thought','person','work'],$names)?'postmo':'general';
}
function page_catalog_sections(): array
{
    return ['concept'=>'Понятия','school_of_thought'=>'Направления','person'=>'Персоналии','work'=>'Произведения','problem_article'=>'Проблемные статьи','interpretation'=>'Интерпретации','author_article'=>'Статьи Владимира Симиненко'];
}
function page_catalog_default_types(array $settings,array $types): array
{
    return page_catalog_profile($settings,$types)==='postmo'?['concept','school_of_thought','person','work']:[];
}
function page_catalog_letters(): array
{
    return array_merge(preg_split('//u','АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ',-1,PREG_SPLIT_NO_EMPTY),['latin','other']);
}
function page_catalog_url(string $letter='',int $type=0,int $page=1): string
{
    $params=[];
    if($type>0){$params['type']=$type;}
    if($letter!==''){$params['letter']=$letter;}
    if($page>1){$params['page']=$page;}
    return url('catalog.php'.($params?'?'.http_build_query($params):''));
}
function page_catalog_filter(string $letter): string
{
    return in_array($letter,page_catalog_letters(),true)?$letter:'';
}
function page_catalog_rows(string $letter,int $type,int $page,array $settings,array $types): array
{
    $conditions=["m.status='published'"];$args=[];
    if($type){$conditions[]='mt.type_id=?';$args[]=$type;}
    else{
        $names=page_catalog_default_types($settings,$types);
        if($names){$conditions[]='ct.machine_name IN ('.implode(',',array_fill(0,count($names),'?')).')';$args=array_merge($args,$names);}
    }
    $initial='UPPER(LEFT(LTRIM(m.title),1))';
    if($letter==='latin'){$conditions[]="$initial REGEXP '^[A-Z]$'";}
    elseif($letter==='other'){$conditions[]="$initial NOT REGEXP '^[А-ЯЁA-Z]$'";}
    elseif($letter!==''){$conditions[]="BINARY $initial=BINARY ?";$args[]=$letter;}
    $offset=(max(1,min(100000,$page))-1)*100;
    $q=database()->prepare('SELECT m.id,m.title,ct.label AS type_label FROM cms_materials m JOIN cms_material_type_map mt ON mt.material_id=m.id JOIN cms_content_types ct ON ct.id=mt.type_id WHERE '.implode(' AND ',$conditions).' ORDER BY m.title,m.id LIMIT 101 OFFSET '.$offset);
    $q->execute($args);return $q->fetchAll();
}
function page_catalog_title(?array $type,array $settings,array $types): string
{
    if(!$type){return 'Алфавитный указатель';}
    return page_catalog_profile($settings,$types)==='postmo'?(page_catalog_sections()[$type['machine_name']]??$type['label']):$type['label'];
}


// Main-source blocks for the seven page types without granular context blocks.
function page_main_block_types(): array
{
    return [
        'page_home_main'=>['label'=>'Основное содержание главной','scopes'=>['home']],
        'page_catalog_main'=>['label'=>'Каталог материалов: текущая выборка','scopes'=>['catalog','section']],
        'page_taxonomy_main'=>['label'=>'Каталог словарей: текущая выборка','scopes'=>['taxonomy']],
        'page_search_main'=>['label'=>'Поиск: форма и результаты','scopes'=>['search']],
        'page_views_main'=>['label'=>'Каталог представлений данных','scopes'=>['views']],
        'page_view_main'=>['label'=>'Текущее представление данных (Views)','scopes'=>['view']],
    ];
}
function page_main_block_kind(string $scope): ?string
{
    foreach(page_main_block_types() as $kind=>$def){if(in_array($scope,$def['scopes'],true)){return $kind;}}
    return null;
}
function page_main_renderer(string $slot,array $vars): Closure
{
    if(!in_array($slot,['home','catalog','taxonomy','search','views','material'],true)){throw new InvalidArgumentException('Неизвестный источник представления.');}
    return static function(array $context) use($slot,$vars): void{
        extract($vars,EXTR_SKIP);
        require theme_template($slot);
    };
}
