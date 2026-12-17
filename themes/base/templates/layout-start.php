<?php
declare(strict_types=1);
?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($state['site_name']) ?></title>
<?php render_site_favicon($state['logo']); ?>
<link rel="stylesheet" href="<?= e(url('assets/css/main.css?v='.CMS_VERSION)) ?>">
<link rel="stylesheet" href="<?= e(url('themes/base/style.css?v='.CMS_VERSION)) ?>">
<link rel="stylesheet" href="<?= e(url(theme_stylesheet_versioned_path($state['key']))) ?>">
<link rel="stylesheet" href="<?= e(url('theme-css.php')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/rich-editor.css?v='.CMS_VERSION)) ?>">
<?php render_extension_assets(); ?>
<script src="<?= e(url('assets/js/taxonomy-map.js?v='.CMS_VERSION)) ?>" defer></script>
</head><body class="public-theme theme-<?= e($state['key']) ?> composed-page" data-page-scope="<?= e($context['scope']??'') ?>">
<?php if(page_presentation_is_preview()): $preview=$GLOBALS['cms_presentation_preview']; ?><div class="wrap notice" role="status">Предпросмотр черновика. Публичная версия не изменена. <a href="<?= e(url(page_presentation_url($preview['scope'],$preview['level'],$preview['id']))) ?>">Вернуться к представлению</a></div><?php endif; ?>
<a class="layout-skip" href="#layout-main">Перейти к содержанию</a>
<?php if(!empty($regions['header'])||!empty($regions['navigation'])): ?><header class="composed-header-shell">
<?php render_page_region($regions,'header','wrap composed-header'); ?>
<?php render_page_region($regions,'navigation','wrap composed-navigation'); ?>
</header><?php endif; ?>
<?php if(!empty($regions['page_header'])): ?><div class="composed-page-header-shell"><?php render_page_region($regions,'page_header','wrap region-page-header'); ?></div><?php endif; ?>
<?php if($columns): ?><div class="wrap site-layout<?= e($columns) ?>"><?php if(!empty($regions['left'])): ?><aside class="region-left" data-region="left" aria-label="Левая колонка"><?= $regions['left'] ?></aside><?php endif; ?><main id="layout-main" class="site-main" tabindex="-1"><?php else: ?><main id="layout-main" class="wrap" tabindex="-1"><?php endif; ?>
<?php render_page_region($regions,'content','region-content'); ?>
