<?php
declare(strict_types=1);
require_once __DIR__.'/../helpers.php';
$isCatalog=!empty($context['catalog_listing']);
$letter='';$typeFilter=0;$navTypes=[];
$isMaterial=($context['scope']??'')==='material'||!empty($context['material_page']);
// On an article, reuse its existing information column instead of introducing a third column.
if($isMaterial){$regions['material_search']=postmo_search_block();}
else{$regions['right']=$regions['right']??'';}
try{
    $navTypes=content_types();
    if($isCatalog){$letter=$context['catalog_letter']??'';$typeFilter=(int)($context['catalog_type_id']??0);$regions['right']=postmo_home_sidebar(site_settings(),$typeFilter).($regions['right']??'');}
}catch(Throwable $error){error_log('Postmo layout: '.get_class($error));}
$glossary=postmo_glossary_block();
if(!$isMaterial){$regions['right']=postmo_search_block().($regions['right']??'').$glossary;}
else{$regions['material_glossary']=$glossary;}
$columns=region_columns($regions);
$GLOBALS['cms_page_layout']['regions']=$regions;
?><!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($state['site_name']) ?></title>
<?php render_site_favicon($state['logo']); ?>
<link rel="stylesheet" href="<?= e(url('assets/css/main.css?v='.CMS_VERSION)) ?>">
<link rel="stylesheet" href="<?= e(url('themes/base/style.css?v='.CMS_VERSION)) ?>">
<link rel="stylesheet" href="<?= e(url(theme_stylesheet_versioned_path($state['key']))) ?>">
<link rel="stylesheet" href="<?= e(url('theme-css.php')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/rich-editor.css?v='.CMS_VERSION)) ?>">
<?php render_extension_assets(); ?>
<script src="<?= e(url('assets/js/taxonomy-map.js?v='.substr(hash_file('sha256',CMS_ROOT.'/assets/js/taxonomy-map.js'),0,16))) ?>" defer></script>
</head><body class="public-theme theme-postmo<?= $isCatalog?' postmo-home':'' ?>">
<a class="postmo-skip" href="#postmo-content">Перейти к содержанию</a>
<header class="topbar postmo-header"><div class="wrap postmo-header-inner">
<div class="postmo-masthead">
<a class="brand postmo-brand" href="<?= e(url()) ?>" aria-label="<?= e($state['site_name']) ?>">
<?php if($state['logo']!==''): ?><img class="site-logo" src="<?= e(url('logo.php')) ?>" alt=""><?php endif; ?>
<span class="postmo-brand-text"><span class="postmo-wordmark"><?= e($state['site_name']) ?></span><span class="postmo-brand-caption">Энциклопедия постмодерна</span></span></a>
<div class="postmo-utilities">
<a class="postmo-map-trigger" data-map-open href="<?= e(url('taxonomy.php')) ?>" aria-haspopup="dialog" aria-controls="postmo-site-map">Карта сайта</a>
<a class="postmo-login" href="<?= e(url('admin/')) ?>">Вход</a>
</div></div>
<div class="postmo-nav">
<?php if(!empty($regions['navigation'])): ?><?= $regions['navigation'] ?>
<?php else: ?><nav aria-label="Основное меню"><?php
$labels=postmo_sections();
$byName=array_column($navTypes,null,'machine_name');foreach($labels as $key=>$label):if(!isset($byName[$key])){continue;} ?><a href="<?= e(postmo_catalog_url('',(int)$byName[$key]['id'])) ?>"<?= $typeFilter===(int)$byName[$key]['id']?' aria-current="page"':'' ?>><?= e($label) ?></a><?php endforeach; ?>
<span class="postmo-nav-pending" aria-disabled="true" title="Раздел готовится">Книги Владимира Симиненко</span></nav><?php endif; ?>
</div></div></header>
<?php require __DIR__.'/site-map.php'; ?>
<?php render_page_region($regions,'header','wrap region-header'); ?>
<div class="postmo-alphabet-bar"><nav class="wrap postmo-alphabet" aria-label="Алфавитный указатель">
<a class="postmo-alphabet-all" href="<?= e(postmo_catalog_url('',$typeFilter)) ?>"<?= $isCatalog&&$letter===''?' aria-current="page"':'' ?>>Все</a>
<?php foreach(postmo_letters() as $item): ?><a href="<?= e(postmo_catalog_url($item,$typeFilter)) ?>"<?= $isCatalog&&$letter===$item?' aria-current="page"':'' ?>><?= e($item==='latin'?'A–Z':($item==='other'?'#':$item)) ?></a><?php endforeach; ?>
</nav></div>
<?php render_page_region($regions,'page_header','wrap region-page-header'); ?>
<?php if($columns): ?><div class="wrap site-layout<?= e($columns) ?>"><?php if(!empty($regions['left'])): ?><aside class="region-left" data-region="left" aria-label="Левая колонка"><?= $regions['left'] ?></aside><?php endif; ?><main id="postmo-content" class="site-main" tabindex="-1"><?php else: ?><main id="postmo-content" class="wrap" tabindex="-1"><?php endif; ?>
<?php render_page_region($regions,'content','region-content'); ?>
