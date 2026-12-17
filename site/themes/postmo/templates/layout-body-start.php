<?php
declare(strict_types=1);
if(($context['scope']??'')!=='material'||($context['layout_mode']??'')!=='blocks'){
    require CMS_ROOT.'/themes/base/templates/layout-body-start.php';return;
}
// Use the original article shell. The leading alphabet block belongs to the
// navigation strip; everything else in the page-header region remains in order.
$articleHeader=$regionParts['page_header']??[];
$headerHtml=$regions['page_header']??'';
if($articleHeader&&$articleHeader[0]['kind']==='alphabet'){
    $alphabet=array_shift($articleHeader);
    echo '<div class="postmo-alphabet-bar"><div class="wrap postmo-composed-alphabet">'.$alphabet['html'].'</div></div>';
    $headerHtml=implode('',array_column($articleHeader,'html'));
}
$hasLeft=!empty($regions['left']);$hasRight=!empty($regions['right']);
?>
<main id="layout-main" class="wrap postmo-material-main" tabindex="-1">
<article class="panel article material-article postmo-composed-article">
<?php if(trim($headerHtml)!==''): ?><header class="material-region-header" data-region="page_header"><?= $headerHtml ?></header><?php endif; ?>
<div class="material-layout<?= $hasRight?' has-material-sidebar':'' ?><?= $hasLeft?' has-material-left':'' ?>">
<?php if($hasLeft): ?><aside class="material-region-left" data-region="left" aria-label="Левая колонка"><?= $regions['left'] ?></aside><?php endif; ?>
<div class="material-region-body" data-region="content"><?= $regions['content']??'' ?>
