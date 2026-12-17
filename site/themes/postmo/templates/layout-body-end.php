<?php
declare(strict_types=1);
if(($context['scope']??'')!=='material'||($context['layout_mode']??'')!=='blocks'){
    require CMS_ROOT.'/themes/base/templates/layout-body-end.php';return;
}
?></div>
<?php if(!empty($regions['right'])): ?><aside class="material-region-sidebar" data-region="right" aria-label="Поиск и сведения о материале"><?= $regions['right'] ?></aside><?php endif; ?>
</div>
<?php render_page_region($regions,'after_content','postmo-material-after'); ?>
</article>
<?php if($afterContent!==null){$afterContent();} ?>
</main>
<?php render_page_region($regions,'page_bottom','wrap region-page-bottom'); ?>
<?php if(($afterPage??null)!==null){$afterPage();} ?>
