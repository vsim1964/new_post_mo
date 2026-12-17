<?php
declare(strict_types=1);

function render_taxonomy_fields(array $groups,array $selected): void
{
    if(!$groups){return;}
    ?><h2 class="field-heading">Таксономия</h2>
    <?php foreach($groups as $group): ?>
    <fieldset class="taxonomy-group"><legend><?= e($group['label']) ?></legend>
    <?php if(!$group['terms']): ?><p class="muted">В словаре пока нет терминов.</p><?php endif; ?>
    <?php foreach($group['terms'] as $term): ?>
    <label class="checkbox-label"><input type="checkbox" name="terms[]" value="<?= e($term['id']) ?>" <?= in_array((int)$term['id'],$selected,true)?'checked':'' ?>> <?= e(str_repeat('— ',min(20,$term['depth'])).$term['label']) ?></label>
    <?php endforeach; ?></fieldset><?php endforeach;
}

function render_material_terms(array $terms): void
{
    if(!$terms){return;}
    $groups=[];
    foreach($terms as $term){$groups[$term['vocabulary_id']][]=$term;}
    ?><section class="taxonomy-links material-classification"><h2>Классификация</h2><?php foreach($groups as $group): ?>
    <p class="material-link-line"><strong><?= e(rtrim($group[0]['vocabulary_label'],": \t\r\n")) ?>:</strong> <?php
    foreach($group as $i=>$term){if($i){echo ', ';}?><a href="<?= e(url('term.php?id='.$term['id'])) ?>"><?= e($term['label']) ?></a><?php } ?></p>
    <?php endforeach; ?></section><?php
}

function render_taxonomy_map_block(): void
{
    $vocabs=vocabularies();
    ?><div data-taxonomy-map><a href="<?= e(url('taxonomy.php')) ?>" data-taxonomy-map-open aria-haspopup="dialog">Карта сайта</a>
    <dialog class="taxonomy-map-dialog" aria-label="Карта сайта"><div class="taxonomy-map-heading"><h2>Карта сайта</h2><form method="dialog"><button aria-label="Закрыть">×</button></form></div><div class="taxonomy-map-columns">
    <?php foreach($vocabs as $v): ?><section><h3><a href="<?= e(url('vocabulary.php?id='.$v['id'])) ?>"><?= e($v['label']) ?></a></h3>
    <?php $children=[];$seen=[];foreach(vocabulary_terms((int)$v['id']) as $t){$children[(int)($t['parent_id']??0)][]=$t;}
    $branch=static function(int $parent,int $depth=0) use(&$branch,&$seen,$children): void{
        if($depth>30||empty($children[$parent])){return;}
        echo '<ul>';
        foreach($children[$parent] as $t){
            $id=(int)$t['id'];if(isset($seen[$id])){continue;}$seen[$id]=true;
            echo '<li><a href="'.e(url('term.php?id='.$id)).'">'.e($t['label']).'</a>';
            $branch($id,$depth+1);echo '</li>';
        }
        echo '</ul>';
    };$branch(0); ?></section><?php endforeach; ?>
    </div></dialog></div><?php
}
