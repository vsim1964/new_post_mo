<?php
declare(strict_types=1);
function postmo_composed_map_tree(array $terms): void
{
    $children=[];$seen=[];
    foreach($terms as $term){$children[(int)($term['parent_id']??0)][]=$term;}
    $branch=function(array $term,int $depth=0) use (&$branch,&$seen,$children): void {
        $id=(int)$term['id'];if($depth>80||isset($seen[$id])){return;}$seen[$id]=true;
        $hasChildren=!empty($children[$id]);
        ?><li class="<?= $hasChildren?'postmo-map-folder':'postmo-map-leaf' ?>">
        <a href="<?= e(url('term.php?id='.$id)) ?>"><?php if($hasChildren): ?><svg class="postmo-map-folder-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h7l2 2h9v12H3z"/><path d="M3 10h18"/></svg><?php endif; ?><span><?= e($term['label']) ?></span></a>
        <?php if($hasChildren): ?><ul class="postmo-map-children"><?php foreach($children[$id] as $child){$branch($child,$depth+1);} ?></ul><?php endif; ?>
        </li><?php
    };
    ?><ul class="postmo-map-tree"><?php foreach($children[0]??[] as $term){$branch($term);} ?></ul><?php
}
