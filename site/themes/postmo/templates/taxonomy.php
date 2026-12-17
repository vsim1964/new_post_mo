<?php
declare(strict_types=1);
?><section class="panel catalog-results"><h1 class="catalog-heading">Рубрики</h1>
<?php if(!$rows): ?><p>Словарей пока нет.</p><?php else: render_index_list($rows,'vocabulary'); endif; ?></section>
