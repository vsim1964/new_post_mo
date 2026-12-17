<?php
declare(strict_types=1);
// A standalone test of the public theme shell, no installation or database required.
const CMS_ROOT=__DIR__.'/../../../..';
function render_page_region(array $regions,string $region,string $class): void{
    if(!empty($regions[$region])){echo '<div class="'.$class.'" data-region="'.$region.'">'.$regions[$region].'</div>';}
}
function verify_article_shell(bool $pass,string $message): void{
    if(!$pass){throw new RuntimeException($message);}
}
foreach([false,true] as $sidebar){
    $context=['scope'=>'material','layout_mode'=>'blocks'];
    $regionParts=['page_header'=>[['kind'=>'alphabet','html'=>'<nav id="alphabet">ABC</nav>'],['kind'=>'material_title','html'=>'<h1 id="title">Title</h1>']]];
    $regions=['page_header'=>implode('',array_column($regionParts['page_header'],'html')),'content'=>'<p id="text">Text</p>','after_content'=>'<p id="terms">Terms</p>','page_bottom'=>'<p id="bottom">Bottom</p>'];
    if($sidebar){$regions['right']='<p id="fields">Fields</p>';}
    $afterContent=static function():void{echo '<div id="actions">Actions</div>';};
    $afterPage=static function():void{echo '<div id="page-actions">Page actions</div>';};
    ob_start();
    require CMS_ROOT.'/site/themes/postmo/templates/layout-body-start.php';
    require CMS_ROOT.'/site/themes/postmo/templates/layout-body-end.php';
    $html=(string)ob_get_clean();
    $a=strpos($html,'<article ');$b=strpos($html,'</article>');
    verify_article_shell($a!==false&&$b!==false&&$a<$b,'article shell');
    $inside=substr($html,$a,$b-$a);
    foreach(['title','text','terms'] as $id){verify_article_shell(str_contains($inside,'id="'.$id.'"'),'region inside article: '.$id);}
    verify_article_shell(str_contains($inside,'id="fields"')===$sidebar,'optional right column');
    verify_article_shell(!str_contains($inside,'id="actions"')&&strpos($html,'id="actions"')>$b,'actions outside article');
    verify_article_shell(strpos($html,'id="alphabet"')<$a&&substr_count($html,'id="alphabet"')===1,'alphabet outside article');
    verify_article_shell(substr_count($html,'id="title"')===1,'one title');
    verify_article_shell(substr_count($html,'id="page-actions"')===1&&strpos($html,'id="page-actions"')>strpos($html,'id="bottom"'),'after-page callback after page bottom');
}
echo "PASS: original article shell with and without sidebar\n";
