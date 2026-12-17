<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../modules/types/model.php';
require __DIR__.'/../modules/types/exchange.php';
function check(bool $ok,string $label): void {if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);}echo "OK: $label\n";}
$input=type_json_decode(file_get_contents(__DIR__.'/../docs/postmo-content-types.json'));
check(count($input)===5,'five types');
check(array_sum(array_map(fn($t)=>count($t['fields']),$input))===65,'65 fields');
$s=['types'=>[],'vocabs'=>[],'fields'=>[],'refs'=>[],'bindings'=>[],'settings'=>[]];
foreach($input['concept']['vocabularies'] as $i=>$v){$s['vocabs'][]=['id'=>$i+1,'machine_name'=>$v];}
$p=type_json_plan($input,$s);
check($p['counts']['types_new']===5&&$p['counts']['fields_new']===65&&$p['counts']['bindings_new']===25,'new configuration');
check($input['concept']['fields']['term_author']['multiple']===false&&$input['work']['fields']['authors']['multiple']===true,'reference cardinality');
$s['types'][]=['id'=>1,'machine_name'=>'concept','label'=>'Понятие','description'=>''];
$s['fields'][]=['id'=>1,'type_id'=>1,'machine_name'=>'definition','label'=>'Краткое определение','field_type'=>'textarea','required_flag'=>0,'public_flag'=>1,'weight'=>30,'options_json'=>'[]','help_text'=>''];
$p=type_json_plan($input,$s);
check($p['counts']['types_kept']===1&&$p['counts']['fields_kept']===1&&$p['counts']['fields_new']===64,'add only');
$s['fields'][0]['field_type']='text';
try{type_json_plan($input,$s);check(false,'incompatible field');}catch(InvalidArgumentException $e){check(true,'incompatible field rejected');}
$s['fields']=[];$s['vocabs']=[];
try{type_json_plan($input,$s);check(false,'missing vocabulary');}catch(InvalidArgumentException $e){check(true,'missing vocabulary rejected');}
foreach(['{','{"format":"wrong","version":1,"types":[]}','{"format":"arzamas-content-types","version":1,"types":{}}'] as $raw){
 try{type_json_decode($raw);check(false,'invalid document');}catch(InvalidArgumentException $e){check(true,'invalid document rejected');}
}
