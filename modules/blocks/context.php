<?php
declare(strict_types=1);

// The context is supplied by a successful public controller, never read from request parameters here.
function context_material_fields(array $fields): array
{
    $info=[];$links=[];$subtitle='';
    foreach($fields as $field){
        if(($field['machine_name']??'')==='subtitle'&&in_array($field['field_type'],['text','textarea'],true)){$subtitle=$field['field_value'];continue;}
        if($field['field_type']==='entity_reference'||($field['machine_name']??'')==='see_also'){$links[]=$field;}
        else{$info[]=$field;}
    }
    return ['info'=>$info,'links'=>$links,'subtitle'=>$subtitle];
}
function render_context_block(array $block,array $context): void
{
    $kind=$block['kind'];
    if(block_context_kind($kind)===null||!block_context_available($kind,$context)){return;}
    $source=$context['source'];$row=$source['row'];$id=(int)$row['id'];
    switch($kind){
        case 'material_title':
            $tag=($context['layout_mode']??'')==='blocks'?'h1':'h2';echo '<'.$tag.' class="context-object-title">'.e($row['title']).'</'.$tag.'>';break;
        case 'material_subtitle':
            $parts=context_material_fields($source['fields']??[]);
            if(trim($parts['subtitle'])!==''){echo '<p class="material-subtitle">'.e($parts['subtitle']).'</p>';}break;
        case 'material_text':
            render_article_body($row);break;
        case 'material_image':
            if(!empty($row['image_name'])){echo '<img class="article-image" src="'.e(url('image.php?id='.$id)).'" alt="'.e($row['title']).'">';}break;
        case 'material_sidebar_image':
            if(material_sidebar_image($id)!==null){echo '<img class="article-image" src="'.e(url('image.php?id='.$id.'&slot=sidebar')).'" alt="'.e($row['title']).'">';}break;
        case 'material_fields':
            $parts=context_material_fields($source['fields']??[]);
            render_public_fields($parts['info'],($GLOBALS['cms_render_theme']??'')==='postmo');break;
        case 'material_terms':
            render_material_terms($source['terms']??[]);break;
        case 'material_outgoing':
            $parts=context_material_fields($source['fields']??[]);
            if($parts['links']){if(empty($block['show_title'])){echo '<h2>Связи и дополнительные материалы</h2>';}render_material_link_fields($parts['links']);}break;
        case 'material_incoming':
            render_reverse_references($source['related']??[],$id,(int)($source['related_page']??1));break;
        case 'material_metadata':
            $type=$source['type']??[];
            $display=type_metadata_options(site_settings(),(int)($type['id']??0));
            $parts=[];
            if($display['show_type']&&!empty($type['label'])){$parts[]=e($type['label']);}
            if($display['show_date']&&!empty($row['material_date'])){$parts[]='<time datetime="'.e($row['material_date']).'">'.e($row['material_date']).'</time>';}
            if($parts){echo '<p class="muted">'.implode(' · ',$parts).'</p>';}break;
        case 'vocabulary_title':
        case 'term_title':
            $tag=($context['layout_mode']??'')==='blocks'?'h1':'h2';echo '<'.$tag.' class="context-object-title">'.e($row['label']).'</'.$tag.'>';break;
        case 'vocabulary_description':
        case 'term_description':
            if(trim((string)($row['description']??''))!==''){echo '<div class="article-body">'.e($row['description']).'</div>';}break;
        case 'vocabulary_terms':
            $terms=$source['terms']??[];
            if(!$terms){if(($context['layout_mode']??'')==='blocks'){echo '<p>Терминов пока нет.</p>';}break;}
            ?><ul class="taxonomy-tree"><?php foreach($terms as $term): ?><li><?= e(str_repeat('— ',min(20,max(0,(int)$term['depth'])))) ?><a href="<?= e(url('term.php?id='.$term['id'])) ?>"><?= e($term['label']) ?></a></li><?php endforeach; ?></ul><?php break;
        case 'term_children':
            $children=$source['children']??[];
            if(!$children){break;}
            ?><div class="term-row"><?php foreach($children as $child): ?><a class="term-chip" href="<?= e(url('term.php?id='.$child['id'])) ?>"><?= e($child['label']) ?></a><?php endforeach; ?></div><?php break;
        case 'term_path':
            $parent=$source['parent']??null;
            ?><nav aria-label="Навигационная цепочка"><a href="<?= e(url('taxonomy.php')) ?>">Рубрики</a> / <a href="<?= e(url('vocabulary.php?id='.$row['vocabulary_id'])) ?>"><?= e($row['vocabulary_label']) ?></a><?php if($parent): ?> / <a href="<?= e(url('term.php?id='.$parent['id'])) ?>"><?= e($parent['label']) ?></a><?php endif; ?> / <span aria-current="page"><?= e($row['label']) ?></span></nav><?php break;
        case 'term_materials':
            $rows=$source['materials']??[];$page=(int)($source['page']??1);
            if(!$rows&&$page===1){if(($context['layout_mode']??'')==='blocks'){echo '<p>Опубликованных материалов пока нет.</p>';}break;}
            if($rows): ?><ul class="context-material-list"><?php foreach(array_slice($rows,0,20) as $item): ?><li><a href="<?= e(url('material.php?id='.$item['id'])) ?>"><?= e($item['title']) ?></a></li><?php endforeach; ?></ul><?php endif;
            if($page>1||count($rows)>20): ?><div class="pagination"><?php if($page>1): ?><a href="<?= e(url('term.php?id='.$id.'&page='.($page-1))) ?>">Назад</a><?php endif; ?><?php if(count($rows)>20&&$page<100000): ?><a href="<?= e(url('term.php?id='.$id.'&page='.($page+1))) ?>">Далее</a><?php endif; ?></div><?php endif;
            break;
    }
}
