<?php
declare(strict_types=1);
// The engine supplies taxonomy data; this template owns presentation only.
require_once __DIR__.'/taxonomy-map-tree.php';
$mapVocabularies=$vocabs;$mapError=false;
$order=json_decode((string)file_get_contents(__DIR__.'/../map-order.json'),true);
$preferred=is_array($order)?array_flip($order):[];
usort($mapVocabularies,static fn($a,$b)=>($preferred[$a['machine_name']]??99)<=>($preferred[$b['machine_name']]??99));
?>
<div data-taxonomy-map>
<a class="postmo-map-trigger" data-taxonomy-map-open href="<?= e(url('taxonomy.php')) ?>" aria-haspopup="dialog" aria-controls="<?= e($mapId) ?>">Карта сайта</a>
<dialog id="<?= e($mapId) ?>" class="postmo-map" aria-labelledby="<?= e($mapId) ?>-title">
    <header class="postmo-map-header">
        <div><h2 id="<?= e($mapId) ?>-title">Карта сайта</h2><p>Словари и термины энциклопедии</p></div>
        <button type="button" class="postmo-map-close" data-map-close aria-label="Закрыть карту сайта" autofocus>×</button>
    </header>
    <?php if($mapError): ?><p class="postmo-map-empty">Не удалось загрузить карту. <a href="<?= e(url('taxonomy.php')) ?>">Открыть словари</a></p>
    <?php elseif(!$mapVocabularies): ?><p class="postmo-map-empty">Словари пока не созданы.</p>
    <?php else: ?>
    <div class="postmo-map-switch" role="group" aria-label="Словари">
        <?php foreach($mapVocabularies as $i=>$v): ?><button type="button" data-map-select="<?= e($v['id']) ?>" aria-pressed="<?= $i===0?'true':'false' ?>" aria-controls="<?= e($mapId) ?>-vocab-<?= e($v['id']) ?>"><?= e($v['label']) ?> <span><?= e(count($v['terms'])) ?></span></button><?php endforeach; ?>
    </div>
    <div class="postmo-map-scroll" data-map-scroll>
    <?php foreach($mapVocabularies as $i=>$v): ?>
        <section id="<?= e($mapId) ?>-vocab-<?= e($v['id']) ?>" data-map-panel="<?= e($v['id']) ?>" class="postmo-map-panel"<?= $i===0?'':' hidden' ?>>
            <h3><a href="<?= e(url('vocabulary.php?id='.$v['id'])) ?>"><?= e($v['label']) ?></a></h3>
            <?php if(trim($v['description'])!==''): ?><p class="postmo-map-description"><?= e($v['description']) ?></p><?php endif; ?>
            <?php if(!$v['terms']): ?><p class="muted">Терминов пока нет.</p><?php else: ?>
            <?php postmo_composed_map_tree($v['terms']); ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</dialog>
</div>
