<?php
declare(strict_types=1);
?>
<p><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a></p><section class="panel catalog-results"><h1 class="catalog-heading"><?= e($row['label']) ?></h1><p><?= e($row['description']) ?></p>
<?php if(!$terms): ?><p>Терминов пока нет.</p><?php else: ?><?php render_index_list($terms,'term'); ?><?php endif; ?></section>
