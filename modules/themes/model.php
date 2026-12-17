<?php
declare(strict_types=1);

function theme_fonts(): array
{
    return ['system'=>'system-ui,-apple-system,"Segoe UI",sans-serif','serif'=>'Georgia,"Times New Roman",serif','sans'=>'Arial,Helvetica,sans-serif','mono'=>'Consolas,"Courier New",monospace'];
}

function theme_defaults(): array
{
    return ['background'=>'#f4f6f8','surface'=>'#ffffff','text'=>'#233044','accent'=>'#175fa8','header'=>'#17283b','header_text'=>'#ffffff','font'=>'system','heading_font'=>'system','font_size'=>16,'site_width'=>1080,'sidebar_width'=>220,'radius'=>12,'custom_css'=>''];
}

function theme_normalize(array $raw): array
{
    $data=theme_defaults();
    foreach(['background','surface','text','accent','header','header_text'] as $key){
        $value=$raw[$key]??null;
        if(!is_string($value)||!preg_match('/\A#[0-9a-fA-F]{6}\z/D',$value)){throw new InvalidArgumentException('Цвет должен иметь формат #RRGGBB.');}
        $data[$key]=strtolower($value);
    }
    foreach(['font','heading_font'] as $key){
        if(!is_string($raw[$key]??null)||!isset(theme_fonts()[$raw[$key]])){throw new InvalidArgumentException('Выберите допустимый шрифт.');}
        $data[$key]=$raw[$key];
    }
    foreach(['font_size'=>[14,24],'site_width'=>[800,1800],'sidebar_width'=>[160,360],'radius'=>[0,24]] as $key=>$range){
        $value=filter_var($raw[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>$range[0],'max_range'=>$range[1]]]);
        if($value===false){throw new InvalidArgumentException('Проверьте размер шрифта, ширину сайта и колонок, скругление.');}
        $data[$key]=$value;
    }
    $css=$raw['custom_css']??'';
    if(!is_string($css)||strlen($css)>40000||preg_match('//u',$css)!==1||str_contains($css,"\0")){throw new InvalidArgumentException('Пользовательский CSS должен быть корректным текстом до 40 КБ.');}
    $data['custom_css']=$css;
    return $data;
}

// Themes are trusted local code, never uploaded from an HTTP request.
function theme_registry(): array
{
    static $themes=null;
    if($themes!==null){return $themes;}
    $themes=[];
    foreach(array_merge(glob(CMS_ROOT.'/themes/*',GLOB_ONLYDIR)?:[],glob(CMS_ROOT.'/site/themes/*',GLOB_ONLYDIR)?:[]) as $dir){
        $key=basename($dir);
        if(!valid_machine_name($key)||$key==='base'||isset($themes[$key])||is_link($dir)||is_link($dir.'/theme.json')||is_link($dir.'/style.css')||!is_file($dir.'/theme.json')){continue;}
        try{
            $manifest=json_decode((string)file_get_contents($dir.'/theme.json'),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($manifest)||!is_string($manifest['label']??null)||!valid_label($manifest['label'])||!is_file($dir.'/style.css')){continue;}
            $defaults=theme_normalize(array_replace(theme_defaults(),is_array($manifest['defaults']??null)?$manifest['defaults']:[]));
            $themes[$key]=['key'=>$key,'label'=>$manifest['label'],'description'=>is_string($manifest['description']??null)?$manifest['description']:'','defaults'=>$defaults,'directory'=>$dir,'asset_path'=>(str_starts_with($dir,CMS_ROOT.'/site/themes/')?'site/themes/':'themes/').$key];
        }catch(Throwable $error){error_log('CMS theme manifest: '.$key);}
    }
    return $themes;
}

// Adopt the new Postmo defaults for settings which still equal the 3.0.1 defaults.
 // Explicitly different values and custom CSS remain intact. No database rewrite.
function theme_postmo_refresh_defaults(array $saved,array $defaults): array
{
    $legacy=['background'=>'#f5f6f7','surface'=>'#ffffff','text'=>'#25313b','accent'=>'#c92e42','header'=>'#f5f6f7','header_text'=>'#263746','font'=>'sans','heading_font'=>'sans','font_size'=>16,'site_width'=>1210,'sidebar_width'=>360,'radius'=>4];
    foreach($legacy as $key=>$value){
        if(array_key_exists($key,$saved)&&$saved[$key]===$value&&isset($defaults[$key])){$saved[$key]=$defaults[$key];}
    }
    return $saved;
}

// Upgrade the 3.0.2 typography without touching custom colours or other settings.
function theme_postmo_refresh_typography(array $saved,array $defaults): array
{
    $previous=['font'=>'system','heading_font'=>'serif'];
    foreach($previous as $key=>$value){
        if(($saved[$key]??null)===$value&&isset($defaults[$key])){$saved[$key]=$defaults[$key];}
    }
    return $saved;
}

function theme_config(string $key): array
{
    $registry=theme_registry();
    $defaults=$registry[$key]['defaults']??theme_defaults();
    $stmt=database()->prepare('SELECT config_json FROM cms_theme_settings WHERE theme_key=?');
    $stmt->execute([$key]);
    $raw=$stmt->fetchColumn();
    if($raw===false){return $defaults;}
    try{
        $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        $data=is_array($data)?$data:[];
        if($key==='postmo'){
            $design=$data['_postmo_design']??null;
            if($design!==2&&$design!==3){$data=theme_postmo_refresh_defaults($data,$defaults);}
            if($design===2){$data=theme_postmo_refresh_typography($data,$defaults);}
        }
        return theme_normalize(array_replace($defaults,$data));
    }
    catch(Throwable $error){error_log('CMS theme settings: '.$key);return $defaults;}
}

function theme_public_state(): array
{
    static $state=null;
    if($state!==null){return $state;}
    $state=['key'=>'modern','site_name'=>CMS_NAME,'logo'=>'','config'=>theme_defaults()];
    try{
        if(!installed()){return $state;}
        $settings=site_settings();
        $state['site_name']=$settings['site_name']??CMS_NAME;
        if(!materials_ready()){return $state;}
        $registry=theme_registry();
        $key=$settings['active_theme']??'modern';
        if(!isset($registry[$key])){$key=isset($registry['modern'])?'modern':(array_key_first($registry)??'modern');}
        $state['key']=$key;$state['logo']=$settings['site_logo']??'';
        $state['config']=theme_config($key);
    }catch(Throwable $error){error_log('CMS theme: '.get_class($error));}
    return $state;
}

// A new uploaded logo has a new filename; its fingerprint invalidates cached tab icons.
function theme_favicon_path(string $logo): string
{
    if($logo===''||!image_path($logo)){return '';}
    return 'logo.php?v='.substr(hash('sha256',$logo),0,16);
}

function render_site_favicon(string $logo): void
{
    $path=theme_favicon_path($logo);
    if($path!==''){
        echo '<link rel="icon" href="'.e(url($path)).'">'."\n";
    }
}

function theme_setting_set(PDO $pdo,string $key,string $value): void
{
    $pdo->prepare('INSERT INTO cms_settings(name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)')->execute([$key,$value]);
}

function theme_save(string $key,array $data,string $siteName,string $logo,bool $activate,array $extras=[]): void
{
    if(!isset(theme_registry()[$key])||!valid_label($siteName)){throw new InvalidArgumentException('Проверьте тему и название сайта (до 160 символов).');}
    $data=theme_normalize($data);
    if($key==='postmo'){$data['_postmo_design']=3;}
    $pdo=database();$pdo->beginTransaction();
    try{
        $pdo->prepare('INSERT INTO cms_theme_settings(theme_key,config_json) VALUES(?,?) ON DUPLICATE KEY UPDATE config_json=VALUES(config_json)')->execute([$key,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        theme_setting_set($pdo,'site_name',$siteName);
        theme_setting_set($pdo,'site_logo',$logo);
        if($key==='postmo'){
            foreach(['postmo_intro','postmo_cover'] as $name){if(isset($extras[$name])){theme_setting_set($pdo,$name,$extras[$name]);}}
        }
        if($activate){theme_setting_set($pdo,'active_theme',$key);}
        $pdo->commit();
    }catch(Throwable $error){if($pdo->inTransaction()){$pdo->rollBack();}throw $error;}
}

function theme_css(array $config): string
{
    $c=theme_normalize($config);$fonts=theme_fonts();
    $css=":root {\n";
    foreach(['background','surface','text','accent','header','header_text'] as $key){$css.='  --cms-'.str_replace('_','-',$key).': '.$c[$key].";\n";}
    $css.='  --cms-font: '.$fonts[$c['font']].";\n".'  --cms-heading-font: '.$fonts[$c['heading_font']].";\n";
    foreach(['font_size','site_width','sidebar_width','radius'] as $key){$css.='  --cms-'.str_replace('_','-',$key).': '.$c[$key]."px;\n";}
    return $css."}\n".$c['custom_css']."\n";
}

// Only named template slots are allowed; local PHP templates are trusted.
function theme_stylesheet_path(string $key): string
{
    $theme=theme_registry()[$key]??null;
    return $theme?$theme['asset_path'].'/style.css':'themes/modern/style.css';
}

// Cache the stylesheet by its actual content, independently of the engine release.
function theme_stylesheet_versioned_path(string $key): string
{
    $path=theme_stylesheet_path($key);
    $hash=@hash_file('sha256',CMS_ROOT.'/'.$path);
    return $path.'?v='.($hash===false?CMS_VERSION:substr($hash,0,16));
}

function theme_template(string $slot): string
{
    if(!in_array($slot,['page-start','page-end','layout-body-start','layout-body-end','taxonomy-map','index-list','material','block','view-results','home','catalog','search','taxonomy','views','term','vocabulary'],true)){throw new InvalidArgumentException('Неизвестный шаблон.');}
    $key=$GLOBALS['cms_render_theme']??'';
    if(isset(theme_registry()[$key])){
        $file=theme_registry()[$key]['directory'].'/templates/'.$slot.'.php';
        if(is_file($file)){return $file;}
    }
    return CMS_ROOT.'/themes/base/templates/'.$slot.'.php';
}
