<?php
declare(strict_types=1);
?>
<h1>Поиск по сайту</h1><form class="panel" method="get" action="<?= e(base_path().'search.php') ?>">
<label for="q">Поисковый запрос</label><input id="q" name="q" type="search" maxlength="200" required value="<?= e($q) ?>">
<label for="type">Тип материала</label><select id="type" name="type"><option value="0">Все типы</option><?php foreach($types as $t): ?><option value="<?= e($t['id']) ?>" <?= (int)$t['id']===$type?'selected':'' ?>><?= e($t['label']) ?></option><?php endforeach; ?></select><button>Найти</button></form>
<?php if($error): ?><p class="notice error"><?= e($error) ?></p><?php elseif($q!==''&&!$rows): ?><p>Материалы не найдены.</p><?php elseif($rows): ?>
<section class="panel catalog-results"><h2 class="catalog-heading">Результаты поиска</h2><?php render_index_list(array_slice($rows,0,20)); ?>
<div class="pagination"><?php if($page>1): ?><a href="<?= e(url('search.php?'.http_build_query(['q'=>$q,'type'=>$type,'page'=>$page-1]))) ?>">Назад</a><?php endif; ?><?php if(count($rows)>20&&$page<100000): ?><a href="<?= e(url('search.php?'.http_build_query(['q'=>$q,'type'=>$type,'page'=>$page+1]))) ?>">Далее</a><?php endif; ?></div></section><?php endif; ?>
