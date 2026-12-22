<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);require $root.'/upgrade-lab/modx3/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';
$m=new modX();$m->initialize('mgr');
if($m->getOption('dbname',$m->config,$m->getOption('dbase'))!=='flazer_upgrade_modx3')throw new RuntimeException('Lab only');
$out=['php'=>PHP_VERSION,'gd'=>gd_info(),'tvs'=>[],'plugins'=>[],'namespaces'=>[]];
foreach($m->getCollection(\MODX\Revolution\modTemplateVar::class) as $tv)$out['tvs'][]=['id'=>$tv->id,'name'=>$tv->name,'type'=>$tv->type,'source'=>$tv->source,'input_properties'=>$tv->input_properties];
foreach($m->getCollection(\MODX\Revolution\modPlugin::class) as $r)$out['plugins'][]=['id'=>$r->id,'name'=>$r->name,'disabled'=>$r->disabled];
foreach($m->getCollection(\MODX\Revolution\modNamespace::class) as $r)$out['namespaces'][]=['name'=>$r->name,'path'=>$r->path];
file_put_contents($root.'/upgrade-lab/modx3/audit/release3-inventory.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
