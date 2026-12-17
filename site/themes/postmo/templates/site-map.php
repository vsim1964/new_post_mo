<?php
declare(strict_types=1);
// Only taxonomy data is queried; no article titles or draft contents are loaded.
$mapVocabularies=[];$mapError=false;
try{
    $mapVocabularies=vocabularies();
    $preferred=['postmo_rubrics'=>0,'postmo_traditions'=>1,'postmo_tags'=>2,'postmo_periods'=>3,'postmo_geography'=>4];
    usort($mapVocabularies,static fn($a,$b)=>($preferred[$a['machine_name']]??99)<=>($preferred[$b['machine_name']]??99));
    foreach($mapVocabularies as &$v){$v['terms']=vocabulary_terms((int)$v['id']);}
    unset($v);
}catch(Throwable $error){$mapVocabularies=[];$mapError=true;error_log('Postmo sitemap: '.get_class($error));}
?>
<dialog id="postmo-site-map" class="postmo-map" aria-labelledby="postmo-map-title">
    <header class="postmo-map-header">
        <div><h2 id="postmo-map-title">Карта сайта</h2><p>Словари и термины энциклопедии</p></div>
        <button type="button" class="postmo-map-close" data-map-close aria-label="Закрыть карту сайта" autofocus>×</button>
    </header>
    <?php if($mapError): ?><p class="postmo-map-empty">Не удалось загрузить карту. <a href="<?= e(url('taxonomy.php')) ?>">Открыть словари</a></p>
    <?php elseif(!$mapVocabularies): ?><p class="postmo-map-empty">Словари пока не созданы.</p>
    <?php else: ?>
    <div class="postmo-map-switch" role="group" aria-label="Словари">
        <?php foreach($mapVocabularies as $i=>$v): ?><button type="button" data-map-select="<?= e($v['id']) ?>" aria-pressed="<?= $i===0?'true':'false' ?>" aria-controls="postmo-map-vocab-<?= e($v['id']) ?>"><?= e($v['label']) ?> <span><?= e(count($v['terms'])) ?></span></button><?php endforeach; ?>
    </div>
    <div class="postmo-map-scroll" data-map-scroll>
    <?php foreach($mapVocabularies as $i=>$v): ?>
        <section id="postmo-map-vocab-<?= e($v['id']) ?>" data-map-panel="<?= e($v['id']) ?>" class="postmo-map-panel"<?= $i===0?'':' hidden' ?>>
            <h3><a href="<?= e(url('vocabulary.php?id='.$v['id'])) ?>"><?= e($v['label']) ?></a></h3>
            <?php if(trim($v['description'])!==''): ?><p class="postmo-map-description"><?= e($v['description']) ?></p><?php endif; ?>
            <?php if(!$v['terms']): ?><p class="muted">Терминов пока нет.</p><?php else: ?>
            <?php postmo_render_map_tree($v['terms']); ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</dialog>
<script src="<?= e(url('site/themes/postmo/site-map.js?v='.CMS_VERSION)) ?>" defer></script>
