<?php
// Uses one disposable, hidden local resource; cleans up only that fixture in finally.
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';
$m=new modX();$m->initialize('mgr');$m->getService('localizator');require MODX_CORE_PATH.'components/flazersearch/search.class.php';
$marker='qasearch'.bin2hex(random_bytes(4));$resource=$m->newObject('modResource');$id=0;$checks=[];
function updateCheck($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks[]=['case'=>$label,'passed'=>true];}
try{
 $resource->fromArray(['pagetitle'=>$marker,'alias'=>$marker,'template'=>3,'published'=>1,'searchable'=>1,'hidemenu'=>1,'context_key'=>'web']);
 if(!$resource->save())throw new RuntimeException('Cannot create local fixture');$id=(int)$resource->id;$en=null;
 foreach(['en','ru','az','tr'] as $lang){$translation=$m->newObject('localizatorContent');$translation->fromArray(['resource_id'=>$id,'key'=>$lang,'pagetitle'=>$marker.$lang,'content'=>'<p>'.$marker.$lang.'body</p>','active'=>1]);$translation->set('serviceList',json_encode([['MIGX_id'=>'1','title'=>$marker.$lang.'tv','desc'=>'<p>Index fixture</p>']]));if(!$translation->save())throw new RuntimeException('Cannot create translation');if($lang==='en')$en=$translation;}
 $m->invokeEvent('OnDocFormSave',['resource'=>$resource,'mode'=>'new']);
 foreach(['en','ru','az','tr'] as $lang){$service=new FlazerSearch($m);updateCheck(in_array($id,array_column($service->find($marker.$lang,$lang),'id'),true),'Resource-save event indexed '.$lang);}
 $properties=$en->toArray();$properties['content']='<p>'.$marker.'updated</p>';$properties['serviceList']=json_encode([['MIGX_id'=>'1','title'=>$marker.'blockupdated','desc'=>'<p>Updated fixture</p>']]);
 $response=$m->runProcessor('mgr/content/update',$properties,['processors_path'=>MODX_CORE_PATH.'components/localizator/processors/']);
 updateCheck(!$response->isError(),'Localizator update processor accepted');
 $service=new FlazerSearch($m);
 updateCheck(in_array($id,array_column($service->find($marker.'updated','en'),'id'),true),'Translation-save event indexed changed body');
 updateCheck(in_array($id,array_column($service->find($marker.'blockupdated','en'),'id'),true),'Translation-save event indexed changed TV');
 updateCheck(!in_array($id,array_column($service->find($marker.'enbody','en'),'id'),true),'Old translated body removed from index');
 $properties['active']=0;$response=$m->runProcessor('mgr/content/update',$properties,['processors_path'=>MODX_CORE_PATH.'components/localizator/processors/']);
 updateCheck(!$response->isError(),'Translation deactivation accepted');$service=new FlazerSearch($m);
 updateCheck(!in_array($id,array_column($service->find($marker.'updated','en'),'id'),true),'Inactive translation removed from results');
 $resource->set('published',0);$resource->save();$m->invokeEvent('OnDocFormSave',['resource'=>$resource,'mode'=>'upd']);$service=new FlazerSearch($m);
 updateCheck(!in_array($id,array_column($service->find($marker.'ru','ru'),'id'),true),'Unpublished fixture removed from results');
} finally {
 if($id){$m->removeCollection('mseWord',['resource'=>$id]);$m->removeCollection('mseIntro',['resource'=>$id]);$m->removeCollection('locTemplateVarResource',['contentid'=>$id]);$m->removeCollection('localizatorContent',['resource_id'=>$id]);$resource->remove();}
 $m->removeCollection('mseQuery',['query:LIKE'=>$marker.'%']);
}
file_put_contents($root.'/audit/search-update-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo count($checks)." incremental index checks passed; fixture removed\n";
