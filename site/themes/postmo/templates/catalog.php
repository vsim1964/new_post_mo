<?php
declare(strict_types=1);
require_once __DIR__.'/../helpers.php';
$intro=$settings['postmo_intro']??postmo_default_intro();
// Intro and motto belong only to the unfiltered first page of the encyclopedia.
$showIntro=($context['scope']??'')==='home';
if($showIntro&&trim($intro)!==''): ?>
<section class="panel postmo-intro" aria-labelledby="postmo-intro-title">
<p class="postmo-kicker">О проекте</p>
<h1 id="postmo-intro-title">Энциклопедия постмодерна</h1>
<?php foreach(preg_split('/\R[ \t]*\R/u',trim($intro))?:[] as $part): $part=trim($part);if($part===''){continue;} ?>
<p<?= $part==='Автор умер! Да здравствует соавтор!'?' class="postmo-motto"':'' ?>><?= nl2br(e($part),false) ?></p><?php endforeach; ?></section>
<?php endif;
?>
<section class="panel postmo-catalog" aria-labelledby="postmo-catalog-title">
<div class="postmo-catalog-header">
<p class="postmo-kicker">Навигация по энциклопедии</p>
<?php $heading=$showIntro&&trim($intro)!==''?'h2':'h1'; ?>
<<?= $heading ?> id="postmo-catalog-title" class="postmo-catalog-heading"><?= e($sectionTitle) ?><?= $letter!==''?' · '.e($letter==='latin'?'A–Z':($letter==='other'?'#':$letter)):'' ?></<?= $heading ?>>
</div>
<?php if(!$items): ?><p class="muted">Нет опубликованных материалов.</p><?php else: ?><ul><?php foreach(array_slice($items,0,100) as $item): ?><li><a href="<?= e(url('material.php?id='.$item['id'])) ?>"><?= e($item['title']) ?><?php if(!$typeFilter&&!empty($item['type_label'])): ?><span class="postmo-catalog-type"><?= e($item['type_label']) ?></span><?php endif; ?></a></li><?php endforeach; ?></ul><?php endif; ?>
<div class="pagination"><?php if($page>1): ?><a href="<?= e(postmo_catalog_url($letter,$typeFilter,$page-1)) ?>">Назад</a><?php endif; ?><?php if(count($items)>100&&$page<100000): ?><a href="<?= e(postmo_catalog_url($letter,$typeFilter,$page+1)) ?>">Далее</a><?php endif; ?></div>
</section>
