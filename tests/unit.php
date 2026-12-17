<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../core/http.php';
require __DIR__ . '/../core/database.php';
require __DIR__ . '/../modules/materials/model.php';
require __DIR__ . '/../modules/materials/optimization.php';
require __DIR__ . '/../modules/materials/remote-image.php';
require __DIR__ . '/../modules/materials/images.php';
require __DIR__ . '/../modules/materials/svg.php';
require __DIR__ . '/../modules/materials/rich.php';
const CMS_ROOT = __DIR__ . '/..';
require __DIR__ . '/../modules/types/model.php';
require __DIR__ . '/../modules/types/conversion.php';
require __DIR__ . '/../modules/taxonomy/model.php';
require __DIR__ . '/../modules/views/model.php';
require __DIR__ . '/../modules/references/model.php';
require __DIR__ . '/../modules/blocks/regions.php';
require __DIR__ . '/../modules/blocks/model.php';
require __DIR__ . '/../modules/themes/model.php';
require __DIR__ . '/../modules/users/model.php';
require __DIR__ . '/../modules/users/permissions.php';
require __DIR__ . '/../modules/site/pages.php';
require __DIR__ . '/../modules/site/model.php';
require __DIR__ . '/../modules/site/backup.php';

function check(bool $condition, string $name): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
    echo "OK: $name\n";
}
$postmoTypography=['font'=>'serif','heading_font'=>'system'];
check(theme_postmo_refresh_typography(['font'=>'system','heading_font'=>'serif','accent'=>'#123456'],$postmoTypography)===['font'=>'serif','heading_font'=>'system','accent'=>'#123456'],'Postmo 3.0.3 typography defaults');
check(theme_postmo_refresh_typography(['font'=>'mono','heading_font'=>'sans'],$postmoTypography)===['font'=>'mono','heading_font'=>'sans'],'Postmo custom typography retained');
foreach (['/index.php' => '/', '/CMS/index.php' => '/CMS/', '/CMS/admin/index.php' => '/CMS/', '/CMS/install/index.php' => '/CMS/', '/sub/CMS/admin/login.php' => '/sub/CMS/'] as $script => $expected) {
    $_SERVER['SCRIPT_NAME'] = $script;
    check(base_path() === $expected, 'base path ' . $script);
}
check(url('assets/css/main.css') === '/sub/CMS/assets/css/main.css', 'asset URL');
check(e('<script>"&') === '&lt;script&gt;&quot;&amp;', 'HTML escaping');
check(valid_database_name('cms_test_01'), 'valid database');
check(!valid_database_name('cms;DROP'), 'reject database injection');
check(!valid_database_name(''), 'reject empty database');
check(!valid_database_name(str_repeat('a', 65)), 'reject long database');
check(valid_material_date('2024-02-29'), 'leap day');
check(!valid_material_date('2025-02-29'), 'invalid leap day');
check(!valid_material_date('2026-13-01'), 'invalid month');
check(material_id('12') === 12, 'valid id');
check(material_id('-1') === 0 && material_id(['1']) === 0, 'invalid ids');
$valid = ['title'=>'История','body'=>'Текст','material_date'=>'2026-12-14','status'=>'draft'];
check(validate_material($valid) === [], 'valid material');
check(count(validate_material(array_replace($valid, ['status'=>'other']))) === 1, 'invalid status');
check(validate_material(array_replace($valid,['status'=>'review']))===[],'review status valid');
check(validate_material(array_replace($valid, ['body'=>''])) === [], 'optional body');
check(count(validate_material(array_replace($valid, ['title'=>str_repeat('я',256)]))) === 1, 'long title');
check(image_path('../secret.php') === null, 'reject unsafe image path');
check(theme_favicon_path('')===''&&theme_favicon_path('../secret.php')==='', 'no favicon for empty or invalid logo');
$logoA=str_repeat('a',32).'.png';$logoB=str_repeat('b',32).'.png';
check(str_starts_with(theme_favicon_path($logoA),'logo.php?v=')&&theme_favicon_path($logoA)!==theme_favicon_path($logoB),'favicon version changes with logo');
check(image_path(str_repeat('a',32).'.png') !== null, 'safe image path');
check(type_conversion_compatible(['field_type'=>'textarea'],['kind'=>'text']),'conversion text to textarea');
check(type_conversion_compatible(['field_type'=>'decimal'],['kind'=>'integer']),'conversion integer to decimal');
check(!type_conversion_compatible(['field_type'=>'date'],['kind'=>'text']),'conversion incompatible kinds');
$conversionField=['id'=>81,'machine_name'=>'summary','label'=>'Summary','field_type'=>'text','required_flag'=>0,'options_json'=>'[]'];
check(type_conversion_prefill([$conversionField],['fields'=>['summary'=>['kind'=>'text','value'=>'Current']]],['fields'=>['summary'=>['kind'=>'text','value'=>'Archived']]],1)===[81=>'Current'],'conversion current value priority');
check(type_conversion_prefill([$conversionField],['fields'=>[]],['fields'=>['summary'=>['kind'=>'textarea','value'=>'Archived']]],1)===[81=>'Archived'],'conversion restores target value');
check(type_conversion_prefill([$conversionField],['fields'=>['summary'=>['kind'=>'textarea','value'=>"a\nb"]]],[],1)===[],'conversion rejects invalid value');
check(valid_machine_name('book_1') && !valid_machine_name('Книга') && !valid_machine_name('1book'), 'machine names');
check(parse_field_options("История\nФилософия\nИстория")===['История','Философия'], 'select options');
$f=['id'=>1,'label'=>'Год','field_type'=>'integer','required_flag'=>1,'options_json'=>'[]'];
check(valid_field_value($f,'-123')&&!valid_field_value($f,'1.5')&&!valid_field_value($f,''),'integer validation');
check(valid_field_value(array_replace($f,['field_type'=>'decimal']),'12.25'),'decimal validation');
check(!valid_field_value(array_replace($f,['field_type'=>'url']),'javascript:alert(1)'),'reject unsafe URL');
check(valid_field_value(array_replace($f,['field_type'=>'url']),'https://example.com'),'valid URL');
check(valid_field_value(array_replace($f,['field_type'=>'boolean']),'0'),'boolean false is a value');
check(!valid_field_value(array_replace($f,['field_type'=>'select','options_json'=>'["A","B"]']),'C'),'reject unknown option');
[$values,$errors]=submitted_fields([$f],[1=>'2000',2=>'ignore']);
check($values===[1=>'2000']&&$errors===[],'only defined fields');
$terms=[['id'=>1,'parent_id'=>null,'label'=>'A'],['id'=>2,'parent_id'=>1,'label'=>'B'],['id'=>3,'parent_id'=>null,'label'=>'C'],['id'=>4,'parent_id'=>2,'label'=>'D']];
$tree=taxonomy_tree($terms);
check(array_column($tree,'id')===[1,2,4,3],'taxonomy tree order');
check(array_column($tree,'depth')===[0,1,2,0],'taxonomy depth');
check(valid_term_parent($terms,1,0)&&valid_term_parent($terms,2,3),'valid parents');
check(!valid_term_parent($terms,1,4)&&!valid_term_parent($terms,2,2)&&!valid_term_parent($terms,2,999),'reject cycles and unknown parents');
check(validated_term_ids([['terms'=>$tree]],['2','2','4'])===[2,4],'taxonomy multi selection deduplicated');
check(validated_term_ids([],[])===[],'taxonomy empty selection');
try{validated_term_ids([['terms'=>$tree]],['999']);check(false,'reject unrelated term');}catch(InvalidArgumentException $e){check(true,'reject unrelated term');}
$catalog=['title'=>['label'=>'Title','kind'=>'text','expr'=>'m.title'],'date'=>['label'=>'Date','kind'=>'date','expr'=>'m.material_date'],'body'=>['label'=>'Body','kind'=>'textarea','expr'=>'m.body'],'f_1'=>['label'=>'Year','kind'=>'integer','expr'=>'fv.field_value'],'v_2'=>['label'=>'Country','kind'=>'term','vocab'=>2,'options'=>[['value'=>'7','label'=>'Russia']]]];
$vc=view_default_config();$vc['types']=[1];$vc['sort']='f_1';$vc['direction']='asc';$vc['conditions']=[['field'=>'f_1','op'=>'gte','value'=>'10'],['field'=>'v_2','op'=>'eq','value'=>'7']];$vc['filters']=['title'];$vc['page_size']=2;
$vc=view_normalize_config($vc,$catalog,[['id'=>1]]);
$active=view_public_filters($vc,$catalog,['filter'=>['title'=>'x%_','secret'=>'x']]);
check($active===['title'=>'x%_'],'allowed public filters only');
[$sql,$params]=view_query_plan($vc,$catalog,$active,2);
check(str_contains($sql,"m.status='published'")&&str_contains($sql,'CAST(fv.field_value AS DECIMAL(23,8))')&&str_contains($sql,'EXISTS')&&str_contains($sql,'LIMIT 3 OFFSET 2'),'view query structure');
check($params===[1,'10',7,'x%_'],'view query bound values');
check(!str_contains($sql,'x%_'),'view query no interpolated user values');
$metricsCatalog=$catalog+['created_at'=>['label'=>'Created','kind'=>'datetime','expr'=>'m.created_at'],'updated_at'=>['label'=>'Updated','kind'=>'datetime','expr'=>'m.updated_at'],'views'=>['label'=>'Views','kind'=>'integer','expr'=>'COALESCE(mv.view_count,0)']];
$metrics=view_normalize_config(array_replace(view_default_config(),['columns'=>['title','views'],'sort'=>'views','conditions'=>[['field'=>'views','op'=>'gt','value'=>'0']],'page_size'=>1]),$metricsCatalog,[['id'=>1]]);
[$metricsSql,$metricsParams]=view_query_plan($metrics,$metricsCatalog,[],1);
check(str_contains($metricsSql,'LEFT JOIN cms_material_views mv ON mv.material_id=m.id')&&str_contains($metricsSql,'COALESCE(mv.view_count,0)')&&$metricsParams===['0'],'view count filter and sort');
$metrics=view_normalize_config(array_replace($metrics,['sort'=>'created_at','conditions'=>[]]),$metricsCatalog,[['id'=>1]]);
[$metricsSql,$metricsParams]=view_query_plan($metrics,$metricsCatalog,[],1);
check(str_contains($metricsSql,'m.created_at AS sort_value')&&$metricsParams===[],'latest creation time sort');
try{view_normalize_config(array_replace($vc,['columns'=>['private_field']]),$catalog,[['id'=>1]]);check(false,'reject unavailable field');}catch(InvalidArgumentException $e){check(true,'reject unavailable field');}
try{view_public_filters(array_replace($vc,['filters'=>['v_2']]),$catalog,['filter'=>['v_2'=>'999']]);check(false,'reject unknown term filter');}catch(InvalidArgumentException $e){check(true,'reject unknown term filter');}
check(reference_ids(['2','3','2'],true,true,1)===[2,3],'reference ids deduplicated');
check(reference_ids([''],false,false)===[],'empty optional reference');
foreach([[['1'],true,false,1],[['2','3'],false,false,0],[[],true,true,0],[['abc'],true,false,0]] as $args){
    try{reference_ids(...$args);check(false,'invalid reference accepted');}catch(InvalidArgumentException $e){check(true,'invalid reference rejected');}
}
$refField=['kind'=>'entity_reference','reference'=>4,'options'=>[['value'=>'10','label'=>'Author']]];
$params=[];$sql=view_condition_sql($refField,'eq','10',$params);
check(str_contains($sql,'cms_material_references')&&str_contains($sql,"target.status='published'")&&$params===[4,10],'view reference SQL and params');
check(!view_sortable($refField)&&!view_valid_value($refField,'999'),'reference filter validation');
$block=array_replace(block_defaults(),['label'=>'Test','body'=>'<script>test</script>']);
$block=block_normalize($block,[],[],[]);
check(count(block_regions())===13,'thirteen registered regions');
check(block_matches($block,['scope'=>'home'])&&block_matches($block,['scope'=>'term','key'=>'1']),'all public pages');
check(!block_matches($block,[])&&!block_matches(array_replace($block,['enabled'=>0]),['scope'=>'home']),'missing context and disabled block');
$b=array_replace($block,['page_scope'=>'material','material_type_id'=>2,'page_key'=>'7']);
check(block_matches($b,['scope'=>'material','type_id'=>2,'key'=>'7']),'block specific page');
check(!block_matches($b,['scope'=>'material','type_id'=>3,'key'=>'7'])&&!block_matches($b,['scope'=>'material','type_id'=>2,'key'=>'8']),'block combines visibility conditions');
check(!block_matches($b,['scope'=>'home']),'block scope mismatch');
$v=block_normalize(array_replace($block,['kind'=>'view','view_id'=>'3','page_scope'=>'view','page_key'=>'books']),[['id'=>3]],[],[]);
check($v['view_id']===3&&$v['body']===''&&block_matches($v,['scope'=>'view','key'=>'books']),'view block source and page');
foreach([['region'=>'bad'],['kind'=>'view','view_id'=>999],['page_scope'=>'home','material_type_id'=>2],['page_scope'=>'all','page_key'=>'7'],['item_limit'=>21]] as $invalid){
    try{block_normalize(array_replace($block,$invalid),[],[],[['id'=>2]]);check(false,'invalid block accepted');}catch(InvalidArgumentException $e){check(true,'invalid block rejected');}
}
$theme=theme_normalize(theme_defaults());
check($theme['site_width']===1080&&$theme['font_size']===16,'theme defaults');
$css=theme_css(array_replace($theme,['accent'=>'#ABCDEF','font'=>'serif','custom_css'=>'.public-theme h1 { color: red; }']));
check(str_contains($css,'--cms-accent: #abcdef;')&&str_contains($css,'--cms-font: Georgia')&&str_contains($css,'.public-theme h1 { color: red; }'),'theme css');
foreach([['background'=>'red;display:none'],['font'=>'bad'],['site_width'=>9000],['sidebar_width'=>0],['font_size'=>1]] as $invalid){
    try{theme_normalize(array_replace($theme,$invalid));check(false,'invalid theme accepted');}catch(InvalidArgumentException $e){check(true,'invalid theme rejected');}
}
check(isset(theme_registry()['modern'],theme_registry()['classic'],theme_registry()['dark']),'built-in themes');
check(theme_stylesheet_path('modern')==='themes/modern/style.css','built-in theme asset path');
check((bool)preg_match('~^themes/modern/style\\.css\\?v=[0-9a-f]{16}$~D',theme_stylesheet_versioned_path('modern')),'theme CSS content fingerprint');
if(is_file(CMS_ROOT.'/site/themes/postmo/theme.json')){
    check(theme_stylesheet_path('postmo')==='site/themes/postmo/style.css','site theme asset path');
    $GLOBALS['cms_render_theme']='postmo';
    check(theme_template('catalog')===CMS_ROOT.'/site/themes/postmo/templates/catalog.php','site template path');
    unset($GLOBALS['cms_render_theme']);
}
$GLOBALS['cms_render_theme']='modern';
check(is_file(theme_template('material'))&&is_file(theme_template('view-results')),'template fallback');
try{theme_template('../config/local');check(false,'invalid slot accepted');}catch(InvalidArgumentException $e){check(true,'invalid template slot rejected');}
$actor=['id'=>8,'role'=>'member','grants'=>['global'=>['view_own'],'types'=>[2=>['create','edit_own','delete_own']]]];
$own=['author_id'=>8,'status'=>'draft'];$other=['author_id'=>9,'status'=>'draft'];
check(has_permission($actor,'create',2)&&!has_permission($actor,'create',3),'type permission');
check(material_permission($actor,'edit',$own,2)&&!material_permission($actor,'edit',$other,2),'own edit');
check(material_can_read($actor,$own,3)&&!material_can_read($actor,$other,2),'draft visibility');
check(!material_permission($actor,'edit',array_replace($own,['status'=>'published']),2),'published editing needs publish');
check(!material_permission($actor,'delete',array_replace($own,['status'=>'published']),2),'published deletion needs publish');
check(material_can_read(null,array_replace($other,['status'=>'published']),2),'public published');
check(!has_permission($actor,'manage_users')&&!has_permission($actor,'manage_types'),'no privilege escalation');
check(has_permission(['role'=>'administrator'],'manage_types'),'protected administrator');
[$sql,$params]=material_access_sql($actor);
check(str_contains($sql,'author_id=?')&&str_contains($sql,'t.id IN (?)')&&in_array(8,$params,true),'scoped admin list SQL');
check(normalize_grants(['create','create'],[2=>['edit_own','edit_own']],[2])===['global'=>['create'],'types'=>[2=>['edit_own']]],'role permission normalization');
foreach([[['manage_users'],[]],[[],[99=>['create']]],[[],[2=>['manage_themes']]]] as [$g,$t]){
    try{normalize_grants($g,$t,[2]);check(false,'invalid grant accepted');}catch(InvalidArgumentException $e){check(true,'invalid grant rejected');}
}
check(valid_user_password('123456789012')&&!valid_user_password('short')&&!valid_user_password(str_repeat('x',73)),'password boundaries');
check(valid_alias('library/books_2026')&&!valid_alias('admin/books')&&!valid_alias('../secret')&&!valid_alias('books.php'),'alias validation');
check(valid_external_link('https://example.org/a')&&!valid_external_link('javascript:alert(1)')&&!valid_external_link('file:///tmp/x'),'external link validation');
$items=[['id'=>1,'parent_id'=>null],['id'=>2,'parent_id'=>1],['id'=>3,'parent_id'=>2]];
check(menu_valid_parent($items,3,1)&&!menu_valid_parent($items,1,3)&&!menu_valid_parent($items,1,99),'menu cycle prevention');
check(count(backup_tables())===32&&count(array_unique(backup_tables()))===32,'backup table allowlist');
$ordered=backup_parent_order([['id'=>2,'vocabulary_id'=>1,'parent_id'=>1],['id'=>1,'vocabulary_id'=>1,'parent_id'=>null]],'vocabulary_id');
check(array_column($ordered,'id')===[1,2],'restore parent order');
try{backup_parent_order([['id'=>1,'menu_id'=>1,'parent_id'=>2],['id'=>2,'menu_id'=>1,'parent_id'=>1]],'menu_id');check(false,'cyclic backup accepted');}catch(InvalidArgumentException $e){check(true,'cyclic backup rejected');}
check(type_metadata_options([],1)===['show_type'=>false,'show_date'=>false],'metadata hidden by default');
check(type_metadata_options(['type_metadata_1_type'=>'1','type_metadata_2_date'=>'1'],1)===['show_type'=>true,'show_date'=>false],'metadata independent by type');
check(type_metadata_options(['type_metadata_1_date'=>'1'],1)===['show_type'=>false,'show_date'=>true],'date independently visible');
check(rich_material_target('material.php?id=25')===25&&rich_material_target('material.php?id=0')===0&&rich_material_target('../material.php?id=25')===0&&rich_material_target('material.php?id=25&x=1')===0,'internal link target validation');
check(rich_link('https://example.org/page')&&!rich_link('javascript:alert(1)')&&!rich_link('https://example.org/a b'),'rich link schemes');
check(plain_to_rich('<b>Текст</b>')==='<p>&lt;b&gt;Текст&lt;/b&gt;</p>','legacy text escaping');
if(class_exists('DOMDocument')){
    $clean=rich_clean('<p style="text-align:center;color:red" onclick="alert(1)"><b>Текст</b> <i>курсив</i></p><script>alert(1)</script><a href="javascript:alert(2)">ссылка</a><svg><script>alert(3)</script></svg>');
    check(str_contains($clean,'class="rich-center"')&&str_contains($clean,'<strong>Текст</strong>')&&str_contains($clean,'<em>курсив</em>'),'rich formatting');
    check(!preg_match('/script|onclick|javascript:|style=|<svg/i',$clean),'reject executable content');
    check(rich_color('#A1B2C3')==='#a1b2c3'&&rich_color('rgb(12, 34, 56)')==='#0c2238'&&rich_color('rgb(999,0,0)')===null&&rich_color('red;position:fixed')===null,'safe color values');
    $sourceCheck=rich_clean('<h2>Подзаголовок</h2><p><strong>Жирный</strong> и <em>курсив</em></p><script>alert(1)</script><p onclick="alert(1)">Текст</p>');
    check($sourceCheck==='<h2>Подзаголовок</h2><p><strong>Жирный</strong> и <em>курсив</em></p><p>Текст</p>','source editor safe formatting');
    check(rich_clean($sourceCheck)===$sourceCheck&&rich_clean('')==='','source editor round trip and empty content');
    $internal='<a href="material.php?id=25">Статья</a>';
    check(rich_clean($internal)===$internal&&rich_clean(rich_clean($internal))===$internal,'internal link persists');
    check(!str_contains(rich_clean('<a href="../admin/">Опасный путь</a>'),'href='),'reject arbitrary relative link');
    $colored=rich_clean('<font color="#c12345" onclick="alert(1)">Красный</font><span style="color:rgb(12,34,56);position:fixed">Синий</span>');
    check(str_contains($colored,'<font color="#c12345">Красный</font>')&&str_contains($colored,'<font color="#0c2238">Синий</font>')&&!str_contains($colored,'onclick')&&!str_contains($colored,'style=')&&rich_clean($colored)===$colored,'color persistence and sanitization');
    check(rich_plain('<p>Первый</p><p>Второй</p>')==="Первый\nВторой",'rich plain search text');
    $illustrated='<p>Первый абзац.</p><figure><img src="photo.png" alt="Альтернативный текст"><figcaption>Подпись фото</figcaption></figure><p><br></p><p>Второй абзац.</p>';
    check(rich_excerpt($illustrated)==='Первый абзац. Второй абзац.','teaser skips image and caption and blank paragraphs');
    check(str_contains(rich_plain($illustrated),'Альтернативный текст')&&str_contains(rich_plain($illustrated),'Подпись фото'),'image metadata remains searchable');
    check(rich_excerpt('<p>До<img alt="Описание">после</p>')==='До после','teaser skips standalone inline image');
    check(rich_excerpt('<figure><img alt="Описание"><figcaption>Подпись</figcaption></figure>')==='','image-only teaser is empty');
    check(excerpt_text(str_repeat('я',361))===str_repeat('я',360),'teaser Unicode length');
    check(str_contains(rich_clean('<table><tr><td colspan="2">А</td></tr></table>'),'<td colspan="2">А</td>'),'rich table');
    check(str_contains(rich_clean('<blockquote class="rich-epigraph">Цитата</blockquote>'),'rich-epigraph'),'epigraph');
    $png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII=';
    check(rich_image($png)!==null&&rich_image('data:image/svg+xml;base64,PHN2Zz4=')===null,'raster and invalid SVG validation');
    $svg='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 80"><defs><marker id="arrow" markerWidth="6" markerHeight="6" refX="5" refY="3" orient="auto"><path d="M0 0 L6 3 L0 6 Z" fill="#333"/></marker><linearGradient id="g"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#ccc"/></linearGradient></defs><rect x="2" y="2" width="100" height="60" fill="url(#g)"/><line x1="0" y1="0" x2="90" y2="40" marker-end="url(#arrow)"/><text x="10" y="30" style="font-size:14px;fill:#222">Схема &amp; текст</text></svg>';
    $cleanSvg=svg_clean($svg);$svgURI=svg_data_uri($svg);
    check(svg_clean($cleanSvg)===$cleanSvg&&rich_image($svgURI)===$svgURI,'safe SVG round trip');
    check(str_contains($cleanSvg,'Схема &amp; текст')&&str_contains($cleanSvg,'marker-end="url(#arrow)"')&&!str_contains($cleanSvg,'style='),'SVG text and markers');
    check(str_contains(rich_clean('<figure><img src="'.$svgURI.'" alt="Схема"></figure>'),$svgURI),'inline SVG survives HTML filter');
    foreach([
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>',
        '<svg xmlns="http://www.w3.org/2000/svg"><foreignObject><div>HTML</div></foreignObject></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><image href="https://example.org/a.png"/></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect fill="url(https://example.org/a)"/></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><style>rect {fill:red}</style></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><animate attributeName="x"/></svg>',
        '<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg>&x;</svg>',
        '<?xml-stylesheet href="https://example.org/style.css"?><svg/>',
        '<svg xmlns="http://www.w3.org/2000/svg"><defs><marker id="m"><path d="M0 0" marker-end="url(#m)"/></marker></defs></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><use href="#x"/></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><g xmlns="urn:other"/></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg" width="10000000"/>',
        '<svg xmlns="http://www.w3.org/2000/svg"><path d="M1e000999 0"/></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><defs><marker id="a"/></defs><g marker-end="url(#a)"><path d="M0 0 L1 1"/></g></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg" xml:base="https://example.org/"/>',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect fill="url(#missing)"/></svg>',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect style="fill:url(https://example.org/a)"/></svg>'
    ] as $badSvg){
        try{svg_clean($badSvg);check(false,'unsafe SVG accepted');}catch(InvalidArgumentException $e){check(true,'unsafe SVG rejected');}
        check(rich_image('data:image/svg+xml;base64,'.base64_encode($badSvg))===null,'unsafe SVG rejected by HTML filter');
    }
    try{rich_clean('<img src="https://example.org/photo.png" onerror="alert(1)">');check(false,'external image rejected');}catch(InvalidArgumentException $e){check(true,'external image rejected');}
}else{echo "SKIP: rich DOM tests require PHP DOM.\n";}
$statusAdmin=['id'=>1,'role'=>'administrator'];
$statusDraft=['author_id'=>2,'status'=>'draft'];$statusPublished=['author_id'=>2,'status'=>'published'];
$statusAuthor=['id'=>2,'role'=>'member','grants'=>['global'=>['edit_own'],'types'=>[]]];
$statusEditor=['id'=>2,'role'=>'member','grants'=>['global'=>['edit_own','publish'],'types'=>[]]];
$statusPublisher=['id'=>2,'role'=>'member','grants'=>['global'=>['publish'],'types'=>[]]];
$statusReview=array_replace($statusDraft,['status'=>'review']);
check(material_can_change_status($statusAdmin,$statusDraft,1,'review')&&material_can_change_status($statusAdmin,$statusReview,1,'published')&&material_can_change_status($statusAdmin,$statusPublished,1,'review'),'admin adjacent transitions');
check(!material_can_change_status($statusAdmin,$statusDraft,1,'published')&&!material_can_change_status($statusAdmin,$statusPublished,1,'draft'),'even admin cannot skip review');
check(!material_can_change_status(null,$statusReview,1,'published')&&!material_can_change_status($statusAuthor,$statusReview,1,'published')&&!material_can_change_status($statusPublisher,$statusReview,1,'published'),'publication requires edit and publish');
check(material_can_change_status($statusEditor,$statusReview,1,'published')&&!material_can_change_status($statusEditor,['author_id'=>3,'status'=>'review'],1,'published'),'editor own publication');
check(material_can_change_status($statusAuthor,$statusDraft,1,'review'),'author can submit to review');
check(material_can_change_status($statusAuthor,$statusReview,1,'draft'),'author can return review');
check(!material_can_read(null,$statusReview,1)&&!material_can_change_status($statusAuthor,$statusPublished,1,'review'),'review private and published protection retained');
check(material_has_status_action($statusAuthor,$statusReview,1),'review row selectable for return to draft');
check(!material_status_transition_allowed('review','review')&&material_status_message('published')==='Материал опубликован','same state not an action; status label');
check(material_display_path(7,'review')==='admin/material-preview.php?id=7','review destination');
check(material_display_path(7,'draft')==='admin/material-preview.php?id=7'&&material_display_path(7,'published')==='material.php?id=7','status destination');
if(class_exists('DOMDocument')){
    $testImage='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII=';
    $map=rich_source_images(json_encode(['cms-image:1'=>$testImage],JSON_THROW_ON_ERROR));
    $short='<p><img src="cms-image:1" alt="Фото"></p>';
    check(rich_clean($short,false,$map)===rich_clean('<p><img src="'.$testImage.'" alt="Фото"></p>'),'short image reference resolution');
    try{rich_clean($short);check(false,'missing image reference rejected');}catch(InvalidArgumentException $e){check(true,'missing image reference rejected');}
    try{rich_source_images('{"cms-image:1":"https://example.org/image.png"}');check(false,'remote dictionary URL rejected');}catch(InvalidArgumentException $e){check(true,'remote dictionary URL rejected');}
}
$optimization=image_optimization_settings([]);
check($optimization===['enabled'=>true,'quality'=>85,'max_side'=>'2400','png'=>true],'image optimization defaults');
check(image_fit_dimensions(4000,3000,2400)===[2400,1800]&&image_fit_dimensions(600,400,2400)===[600,400],'resize without enlargement');
$pixelData="\x00\xff\x00\x00\x80";
$rgbaPng="\x89PNG\r\n\x1a\n".image_png_chunk('IHDR',pack('NNCCCCC',1,1,8,6,0,0,0)).image_png_chunk('IDAT',gzcompress($pixelData,0)).image_png_chunk('IEND','');
$pngResult=image_png_optimize($rgbaPng);
check(!$pngResult['simple']&&!$pngResult['animated']&&strlen($pngResult['raw'])<=strlen($rgbaPng),'transparent PNG is preserved');
$pngOutput=image_optimized_raster(['raw'=>$rgbaPng,'mime'=>'image/png','width'=>1,'height'=>1,'path'=>''],$optimization,true);
check($pngOutput['mime']==='image/png'&&$pngOutput['width']===1&&$pngOutput['height']===1,'transparent PNG not converted by GD');
$riffChunk='VP8X'.pack('V',10)."\x02".str_repeat("\0",9);
$riff='RIFF'.pack('V',strlen($riffChunk)+4).'WEBP'.$riffChunk;
check(image_webp_flags($riff)['animated'],'WebP animation flag');
if(image_optimizer_available()){
    $im=imagecreatetruecolor(32,24);imagefill($im,0,0,imagecolorallocate($im,120,70,20));
    ob_start();imagejpeg($im,null,95);$jpeg=ob_get_clean();
    $temp=tempnam(sys_get_temp_dir(),'cms-jpeg-');file_put_contents($temp,$jpeg);
    try{
        if(function_exists('exif_read_data')){
            // TIFF IFD0 with orientation 6 (90 degrees clockwise).
            $tiff='II'.pack('vV',42,8).pack('v',1).pack('vvVv',0x112,3,1,6)."\0\0".pack('V',0);
            $app="Exif\0\0".$tiff;
            $rotated=substr($jpeg,0,2)."\xff\xe1".pack('n',strlen($app)+2).$app.substr($jpeg,2);
            file_put_contents($temp,$rotated);
            check(image_jpeg_orientation($temp)===6,'read EXIF orientation');
            $out=image_optimized_raster(['raw'=>$rotated,'mime'=>'image/jpeg','width'=>32,'height'=>24,'path'=>$temp],$optimization,true);
            check($out['mime']==='image/webp'&&$out['width']===24&&$out['height']===32,'JPEG converted and oriented');
        }
        $preserved=image_optimized_raster(['raw'=>$jpeg,'mime'=>'image/jpeg','width'=>32,'height'=>24,'path'=>$temp],array_replace($optimization,['enabled'=>false]),true);
        check($preserved['raw']===$jpeg&&$preserved['mime']==='image/jpeg','original upload unchanged');
    }finally{@unlink($temp);}
}else{echo "SKIP: GD WebP integration tests require PHP GD.\n";}
if(class_exists('DOMDocument')){
    $gallery='<div class="rich-gallery rich-gallery-horizontal evil"><figure><img src="'.$testImage.'" alt="Фото"><figcaption>Подпись</figcaption></figure></div>';
    $clean=rich_clean($gallery);
    check(str_contains($clean,'class="rich-gallery rich-gallery-horizontal"')&&!str_contains($clean,'evil')&&str_contains($clean,'Подпись'),'gallery markup and caption retained');
    check(rich_clean($clean)===$clean,'gallery roundtrip');
    check(rich_clean('<span class="rich-gallery rich-gallery-vertical">X</span>')==='<span>X</span>','gallery classes restricted to div');
}
check(remote_image_url('HTTPS://Example.COM:443/photo.jpg?a=1#fragment')==='https://example.com/photo.jpg?a=1','remote URL canonicalization');
foreach(['file:///etc/passwd','http://localhost/x','http://127.0.0.1/x','http://2130706433/x','http://0x7f000001/x','http://[::1]/x','https://user:pass@example.com/x','http://example.com:8080/x','http://example.com\\@127.0.0.1/x','http://host.local/x'] as $bad){
    try{remote_image_url($bad);check(false,'reject unsafe remote URL');}catch(InvalidArgumentException $e){check(true,'reject unsafe remote URL');}
}
foreach(['0.0.0.0','10.0.0.1','100.64.0.1','127.0.0.1','169.254.169.254','172.16.0.1','192.168.0.1','192.0.0.9','198.18.0.1','224.0.0.1','240.0.0.1','::1'] as $ip){check(!remote_image_public_ipv4($ip),'nonpublic IP rejected');}
check(remote_image_public_ipv4('8.8.8.8'),'public IPv4 accepted');
check(remote_image_redirect('https://example.com/a/photo.jpg','../next.png')==='https://example.com/a/../next.png','relative redirect');
try{remote_image_redirect('https://example.com/photo.jpg','//127.0.0.1/x');check(false,'redirect to IP rejected');}catch(InvalidArgumentException $e){check(true,'redirect to IP rejected');}
if(class_exists('DOMDocument')){
    $source='<figure><img src="'.$testImage.'" alt="Фото" data-source-url="https://example.com/photo.png"></figure>';
    check(str_contains(rich_clean($source),'data-source-url="https://example.com/photo.png"'),'source provenance retained');
    check(!str_contains(rich_clean($source,true),'data-source-url'),'source provenance not exposed publicly');
}
echo "All unit checks passed.\n";

check(managed_filter_ids(['2','2','0','-1','5',[]])===[2,5],'catalog filter IDs');
check(managed_filter_statuses(['review','draft','bogus','review'])===['draft','review'],'catalog filter statuses');
[$catalogSql,$catalogParams]=managed_catalog_query(['role'=>'administrator'],[2,3],[5,6],['review','published']);
check(str_contains($catalogSql,'t.id IN (?,?)')&&str_contains($catalogSql,'m.status IN (?,?)')&&str_contains($catalogSql,'mtf.term_id IN (?,?)')&&$catalogParams===[2,3,'review','published',5,6],'catalog combined filter SQL');

check(material_catalog_return_path('type%5B0%5D=3&status%5B0%5D=review&size=250&page=2')==='admin/materials.php?type%5B0%5D=3&status%5B0%5D=review&size=250&page=2','catalog return preserves filters');
check(material_catalog_return_path('https://evil.example/?page=1&size=bad')==='admin/materials.php?size=100&page=1','catalog return cannot redirect externally');

check(material_slug_base('Ролан Барт')==='rolan-bart','Russian title slug');
check(material_slug_base('Смерть автора')==='smert-avtora','soft sign slug');
check(material_slug_base('Барт')==='bart','short Russian slug');
check(material_slug_base('admin')==='material-admin','reserved path avoided');
check(material_slug_base('!!!')==='material','empty slug fallback');
check(material_slug_candidate('bart',2)==='bart-2','duplicate suffix');
check(valid_alias(material_slug_base(str_repeat('Я',255))),'bounded long slug');

check(array_keys(page_type_labels())===array_keys(array_diff_key(site_target_kinds(),['external'=>true])),'one registry for navigation');
check(array_keys(block_scopes())===array_merge(['all'],array_keys(page_registry())),'one registry for block visibility');
check(page_system_path('section',7)==='catalog.php?type=7'&&page_system_path('catalog')==='catalog.php','catalog routes');
check(page_system_path('search')==='search.php'&&page_system_path('search',3)===null&&!isset(page_type_labels(true)['home']),'static page identities');
check(page_path_parts('catalog.php?letter=A&type=7&page=2')===['catalog.php?type=7','letter=A&page=2'],'catalog identity versus filters');
check(page_path_parts('search.php?q=foo&type=2')===['search.php','q=foo&type=2'],'search parameters');
check(page_path_parts('material.php?id=7&related_page=2')===['material.php?id=7','related_page=2'],'legacy material identity');
$catalogTypes=[['machine_name'=>'article','label'=>'Статья'],['machine_name'=>'book','label'=>'Книга']];
$catalogSettings=['catalog_config'=>json_encode(['home'=>'alphabetical','scope'=>'selected','types'=>['book'],'labels'=>['book'=>'Книги']])];
check(page_catalog_profile($catalogSettings,$catalogTypes)==='alphabetical','explicit catalog home');
check(page_catalog_default_types($catalogSettings,$catalogTypes)===['book'],'configurable catalog types');
check(page_catalog_title($catalogTypes[1],$catalogSettings,$catalogTypes)==='Книги','configurable section title');
check(page_catalog_normalize([], $catalogTypes)===['home'=>'latest','scope'=>'all','types'=>[],'labels'=>[]],'neutral clean defaults');
try{page_catalog_normalize(['scope'=>'selected','types'=>[]],$catalogTypes,true);check(false,'empty selected catalog');}catch(InvalidArgumentException $e){check(true,'empty selected catalog rejected');}
check(page_catalog_profile(['catalog_profile'=>'general'],[])==='general','explicit profile');
check(block_matches(array_replace(block_defaults(),['page_scope'=>'section','page_key'=>'7']),page_target_context('section',7)),'section specific block');
require_once CMS_ROOT.'/modules/blocks/layout.php';
require_once CMS_ROOT.'/modules/site/profile.php';
if(is_file(CMS_ROOT.'/site/config/presentations.json')){
    $profile=site_profile_read();$profileIds=[];$profileLibrary=[];
    foreach($profile['blocks'] as $key=>$spec){
        $id=count($profileLibrary)+1;$profileIds[$key]=$id;
        $profileLibrary[]=['id'=>$id,'kind'=>$spec['kind'],'label'=>$spec['label']??$key,'enabled'=>1];
        check(isset(block_registry()[$spec['kind']]),'profile uses registered block kind');
    }
    foreach($profile['layouts'] as $spec){
        $layout=layout_normalize($spec['scope'],'blocks',site_profile_placements($spec,$profileIds),$profileLibrary);
        layout_validate_active($spec['scope'],$layout,$profileLibrary);
        check(true,'profile layout mandatory sources');
    }
}



require_once CMS_ROOT.'/modules/site/region-update.php';
$regionExample=['mode'=>'blocks','items'=>[
    ['block_id'=>41,'region'=>'footer','weight'=>10,'enabled'=>true,'show_title'=>false],
    ['block_id'=>42,'region'=>'content','weight'=>10,'enabled'=>true,'show_title'=>false],
]];
$regionBlocks=[['id'=>41,'kind'=>'text','label'=>'Test','body'=>'Original','enabled'=>1]];
$regionSpecs=[['definition'=>['kind'=>'text','label'=>'Test','body'=>'Original'],'weight'=>10,'show_title'=>false]];
check(region_update_matches($regionExample,'footer',$regionSpecs,$regionBlocks),'exact region update matches');
$regionBlocks[0]['body']='Edited';
check(!region_update_matches($regionExample,'footer',$regionSpecs,$regionBlocks),'region update preserves edited content');
$regionBlocks[0]['body']='Original';
$regionExample['items'][0]['weight']=15;
check(!region_update_matches($regionExample,'footer',$regionSpecs,$regionBlocks),'region update preserves edited order');
