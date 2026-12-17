<?php
declare(strict_types=1);
$articleRegions=$GLOBALS['cms_page_layout']['regions']??[];
$sidebarImage=material_sidebar_image((int)$row['id']);
$parts=context_material_fields($fields);$info=$parts['info'];$links=$parts['links'];$subtitle=$parts['subtitle'];
$hasSidebar=$sidebarImage!==null||$info||!empty($articleRegions['material_sidebar'])||!empty($articleRegions['material_search'])||!empty($articleRegions['material_glossary']);
?><?php if(($GLOBALS['cms_render_theme']??'')!=='postmo'): ?><p><a href="<?= e(url()) ?>">Все материалы</a></p><?php endif; ?>
<article class="panel article material-article">
<header class="material-region-header"><h1><?= e($row['title']) ?></h1>
<?php if(trim($subtitle)!==''): ?><p class="material-subtitle"><?= e($subtitle) ?></p><?php endif; ?>
<?php if(($GLOBALS['cms_render_theme']??'')==='postmo'&&($type['machine_name']??'')==='author_article'): ?><p class="postmo-author-byline">Владимир Симиненко</p><?php endif; ?>
<?php $display=type_metadata_options(site_settings(),(int)($type['id']??0)); $showType=$display['show_type']&&!empty($type['label']); ?>
<?php if($showType||$display['show_date']): ?><p class="muted"><?php if($showType): ?><?= e($type['label']) ?><?php endif; ?><?php if($showType&&$display['show_date']): ?> · <?php endif; ?><?php if($display['show_date']): ?><time datetime="<?= e($row['material_date']) ?>"><?= e($row['material_date']) ?></time><?php endif; ?></p><?php endif; ?>
<?= $articleRegions['material_header']??'' ?>
</header>
<div class="material-layout<?= $hasSidebar?' has-material-sidebar':'' ?>">
<div class="material-region-body">
<?php if($row['image_name']): ?><img class="article-image" src="<?= e(url('image.php?id='.$row['id'])) ?>" alt=""><?php endif; ?>
<?php render_article_body($row); ?>
<?= $articleRegions['material_body']??'' ?>
</div>
<?php if($hasSidebar): ?><aside class="material-region-sidebar" aria-label="Поиск и сведения о материале">
<?= $articleRegions['material_search']??'' ?>
<?php if($sidebarImage!==null): ?><div class="material-sidebar-image"><img class="article-image" src="<?= e(url('image.php?id='.$row['id'].'&slot=sidebar')) ?>" alt="<?= e($row['title']) ?>"></div><?php endif; ?>
<?php render_public_fields($info,($GLOBALS['cms_render_theme']??'')==='postmo'); ?>
<?= $articleRegions['material_sidebar']??'' ?>
<?= $articleRegions['material_glossary']??'' ?>
</aside><?php endif; ?>
</div>
<?php render_material_terms($terms); ?>
<?php if($links||$related||$relatedPage>1||!empty($articleRegions['material_related'])): ?>
<div class="material-region-related">
<?php if($links): ?><section class="material-outgoing"><h2>Связи и дополнительные материалы</h2><?php render_material_link_fields($links); ?></section><?php endif; ?>
<?php render_reverse_references($related,(int)$row['id'],$relatedPage); ?>
<?= $articleRegions['material_related']??'' ?>
</div><?php endif; ?>
</article>
