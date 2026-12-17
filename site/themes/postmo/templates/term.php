<?php
declare(strict_types=1);
?>
<p><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a> / <a href="<?= e(url('vocabulary.php?id='.$term['vocabulary_id'])) ?>"><?= e($term['vocabulary_label']) ?></a><?php if($parent): ?> / <a href="<?= e(url('term.php?id='.$parent['id'])) ?>"><?= e($parent['label']) ?></a><?php endif; ?></p>
<section class="panel"><h1><?= e($term['label']) ?></h1><p class="article-body"><?= e($term['description']) ?></p>
<?php if($children): ?><h2>Подрубрики</h2><?php render_index_list($children,'term'); ?><?php endif; ?></section>
<section class="panel catalog-results"><h2 class="catalog-heading">Материалы рубрики</h2>
<?php if(!$rows): ?><p>Опубликованных материалов пока нет.</p><?php endif; ?>
<?php if($rows){render_index_list(array_slice($rows,0,20));} ?>
<div class="pagination"><?php if($page>1): ?><a href="<?= e(url('term.php?id='.$id.'&page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if(count($rows)>20&&$page<100000): ?><a href="<?= e(url('term.php?id='.$id.'&page='.($page+1))) ?>">Далее</a><?php endif; ?></div></section>
