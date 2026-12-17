<?php
declare(strict_types=1);
// Standalone rendering check, without a database.
function e(string|int|null $v): string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function url(string $v=''): string{return '/'.$v;}
$mapId='map-test';
$vocabs=[['id'=>1,'machine_name'=>'postmo_tags','label'=>'Метки','description'=>'','terms'=>[['id'=>11,'parent_id'=>0,'label'=>'Parent'],['id'=>12,'parent_id'=>11,'label'=>'Child']]],['id'=>2,'machine_name'=>'postmo_rubrics','label'=>'Рубрики','description'=>'Description','terms'=>[]]];
ob_start();
require __DIR__.'/../templates/taxonomy-map.php';
$html=(string)ob_get_clean();
foreach(['data-map-select="2" aria-pressed="true"','data-map-panel="1" class="postmo-map-panel" hidden','postmo-map-folder','postmo-map-children','term.php?id=12','aria-controls="map-test"'] as $expected){
    if(!str_contains($html,$expected)){throw new RuntimeException('Missing '.$expected);}
}
echo "PASS: taxonomy map rendering\n";
