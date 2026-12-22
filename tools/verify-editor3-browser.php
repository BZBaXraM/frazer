<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';$s=json_decode(file_get_contents($lab.'/audit/editor3-browser-fixture.json'),true,512,JSON_THROW_ON_ERROR);
require $lab.'/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->getService('localizator3','localizator',MODX_CORE_PATH.'components/localizator3/model/localizator3/');$checks=[];
foreach(['az','en','ru','tr'] as $lang){
 $r=$m->getObject(\localizator3\localizatorContent::class,['resource_id'=>$s['resources']['service'],'key'=>$lang]);
 $tv=$m->getObject(\localizator3\locTemplateVarResource::class,['contentid'=>$s['resources']['service'],'key'=>$lang,'tmplvarid'=>11]);$items=$tv?json_decode($tv->value,true):[];
 foreach(['content'=>$r&&str_contains($r->content,'Editor lifecycle '.strtoupper($lang).' saved text'),'MIGX'=>count($items)===1&&$items[0]['title']==='Editor lifecycle '.strtoupper($lang).' MIGX block'&&str_contains($items[0]['desc'],'Editor lifecycle '.strtoupper($lang).' MIGX body')] as $kind=>$ok){$checks[]=['language'=>$lang,'case'=>$kind,'passed'=>$ok];if(!$ok)throw new RuntimeException("$lang $kind did not persist");}
}
file_put_contents($lab.'/audit/editor3-browser-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo count($checks)." editor browser persistence checks passed.\n";
