<?php
declare(strict_types=1);

function postmo_default_intro(): string
{
    return <<<'TEXT'
Мы поставили перед собой, на первый взгляд, простую, но на деле почти безумную задачу — объяснить постмодернизм доступно. Без учёного тумана, без хищных кавычек, без псевдонаучной поэзии. Нам захотелось расшифровать его язык, сделать его если не прозрачным, то хотя бы узнаваемым, почти домашним. И по мере того, как мы создавали эту энциклопедию, замечали странное: герои и понятия, которых мы описывали, будто подмигивали нам и втягивали в свою игру. Мы начали писать о постмодернизме — и оказались внутри него.

Такова его природа. В постмодернизме автор — фигура подозрительная. Он не творец, а медиатор. Или даже призрак. Куда важнее — соавтор: тот, кто читает, интерпретирует, переписывает. Так что добро пожаловать в энциклопедию, где автор давно «умер» (как завещал Ролан Барт), но зато во множестве воскресли соавторы. Среди них — мы. А теперь, возможно, и вы..

Постмодернизм не требует разрешения на вход. Он уже у вас на полке, в экране, в языке. Эта книга — не последняя инстанция, а приглашение к разговору.

Автор умер! Да здравствует соавтор!
TEXT;
}
function postmo_letters(): array{return page_catalog_letters();}
function postmo_sections(): array{return page_catalog_sections(site_settings(),content_types());}
function postmo_encyclopedia_types(): array{return page_catalog_default_types(site_settings(),content_types());}
function postmo_catalog_url(string $letter='',int $type=0,int $page=1): string{return page_catalog_url($letter,$type,$page);}
function postmo_featured_article(int $type,bool $popular): ?array
{
    $where=["m.status='published'"];$args=[];
    if($type){$where[]='mt.type_id=?';$args[]=$type;}
    else{$cfg=page_catalog_config(site_settings(),content_types());$names=$cfg['types'];if($cfg['scope']==='selected'){if(!$names){return null;}$where[]='ct.machine_name IN ('.implode(',',array_fill(0,count($names),'?')).')';$args=$names;}}
    if($popular){$where[]='COALESCE(v.view_count,0)>0';}
    $order=$popular?'v.view_count DESC,m.created_at DESC,m.id DESC':'m.created_at DESC,m.id DESC';
    $q=database()->prepare('SELECT m.id,m.title,m.image_name FROM cms_materials m JOIN cms_material_type_map mt ON mt.material_id=m.id JOIN cms_content_types ct ON ct.id=mt.type_id LEFT JOIN cms_material_views v ON v.material_id=m.id WHERE '.implode(' AND ',$where).' ORDER BY '.$order.' LIMIT 1');
    $q->execute($args);return $q->fetch()?:null;
}
function postmo_featured_block(string $title,?array $row): void
{
    ?><section class="site-block postmo-featured"><h2 class="block-title"><?= e($title) ?></h2>
    <?php if($row): ?><a class="postmo-featured-link" href="<?= e(url('material.php?id='.$row['id'])) ?>">
    <?php if(!empty($row['image_name'])): ?><img class="postmo-featured-image" src="<?= e(url('image.php?id='.$row['id'])) ?>" alt="" loading="lazy">
    <?php else: ?><div class="postmo-featured-placeholder" aria-hidden="true"></div><?php endif; ?>
    <span class="postmo-featured-title"><?= e($row['title']) ?></span></a>
    <?php else: ?><div class="postmo-featured-placeholder" aria-hidden="true"></div><?php endif; ?></section><?php
}
function postmo_glossary_block(): string
{
    try{
        $q=database()->prepare("SELECT m.id FROM cms_material_keys k JOIN cms_materials m ON m.id=k.material_id WHERE k.machine_name=? AND m.status='published'");
        $q->execute(['postmo_glossary']);$id=$q->fetchColumn();
        if(!$id){return '';}
        return '<section class="site-block postmo-glossary"><a href="'.e(url('material.php?id='.$id)).'">Словник</a></section>';
    }catch(Throwable $error){error_log('Postmo glossary: '.get_class($error));return '';}
}
function postmo_search_block(): string
{
    ob_start(); ?>
    <section class="site-block postmo-search"><form method="get" action="<?= e(base_path().'search.php') ?>" role="search">
    <input name="q" type="search" maxlength="200" required aria-label="Поиск по сайту" placeholder="Поиск по сайту…"><button type="submit" aria-label="Найти"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg></button>
    </form></section>
    <?php return (string)ob_get_clean();
}
function postmo_home_sidebar(array $settings,int $type=0): string
{
    ob_start();
    if(!empty($settings['postmo_cover'])): ?>
    <section class="site-block postmo-cover"><img src="<?= e(url('logo.php?slot=postmo_cover')) ?>" alt="Обложка сайта"></section>
    <?php endif; ?>
    <?php
    $latest=null;$popular=null;
    try{$latest=postmo_featured_article($type,false);$popular=postmo_featured_article($type,true);}
    catch(Throwable $error){error_log('Postmo featured: '.get_class($error));}
    postmo_featured_block('Новая статья',$latest);
    postmo_featured_block('Популярная статья',$popular);
    return (string)ob_get_clean();
}

// Each top-level branch stays together in the multi-column map.
function postmo_render_map_tree(array $terms): void
{
    $children=[];$seen=[];
    foreach($terms as $term){$children[(int)($term['parent_id']??0)][]=$term;}
    $branch=function(array $term,int $depth=0) use (&$branch,&$seen,$children): void {
        $id=(int)$term['id'];if(isset($seen[$id])){return;}$seen[$id]=true;
        $hasChildren=!empty($children[$id]);
        ?><li class="<?= $hasChildren?'postmo-map-folder':'postmo-map-leaf' ?>">
        <a href="<?= e(url('term.php?id='.$id)) ?>"><?php if($hasChildren): ?><svg class="postmo-map-folder-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h7l2 2h9v12H3z"/><path d="M3 10h18"/></svg><?php endif; ?><span><?= e($term['label']) ?></span></a>
        <?php if($hasChildren): ?><ul class="postmo-map-children"><?php foreach($children[$id] as $child){$branch($child,$depth+1);} ?></ul><?php endif; ?>
        </li><?php
    };
    ?><ul class="postmo-map-tree"><?php foreach($children[0]??[] as $term){$branch($term);} ?></ul><?php
}
