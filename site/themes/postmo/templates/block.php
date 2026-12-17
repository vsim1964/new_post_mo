<?php
declare(strict_types=1);
// Compatibility with already published compositions. Only suppress the old
// redundant caption; any custom caption with different text remains visible.
if(($block['region']??'')==='header'&&$block['kind']==='text'&&$block['label']==='Подпись сайта'){
    $siteName=trim(theme_public_state()['site_name']);
    if(trim($block['body'])===$siteName){return;}
}
// Editorial styling of the configured introduction. All text comes from the
// existing block; do not recreate it from a query or a hard-coded article.
if(($context['scope']??'')==='home'&&($block['region']??'')==='content'&&$block['kind']==='text'&&$block['label']==='О проекте'){
    $paragraphs=preg_split('/\R[ \t]*\R/u',trim($block['body']))?:[];
    ?>
    <section class="site-block panel postmo-intro postmo-composed-intro" data-block-kind="text" data-block-id="<?= (int)$block['id'] ?>" data-placement-id="<?= (int)($block['placement_id']??0) ?>">
    <?php if($block['show_title']): ?><p class="postmo-kicker"><?= e($block['label']) ?></p><?php endif; ?>
    <h2 class="postmo-intro-title"><?= e(theme_public_state()['site_name']) ?></h2>
    <?php foreach($paragraphs as $part): $part=trim($part);if($part===''){continue;} ?>
    <p<?= $part==='Автор умер! Да здравствует соавтор!'?' class="postmo-motto"':'' ?>><?= nl2br(e($part),false) ?></p>
    <?php endforeach; ?></section><?php
    return;
}
require CMS_ROOT.'/themes/base/templates/block.php';
