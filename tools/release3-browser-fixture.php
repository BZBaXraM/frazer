<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';$stateFile=$lab.'/audit/release3-browser-fixture.json';
require $lab.'/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');
if($m->getOption('dbname',$m->config,$m->getOption('dbase'))!=='flazer_upgrade_modx3')throw new RuntimeException('Lab only');
$m->getService('localizator3','localizator',MODX_CORE_PATH.'components/localizator3/model/localizator3/');
if(($argv[1]??'')==='cleanup'){
 $state=json_decode(file_get_contents($stateFile),true,512,JSON_THROW_ON_ERROR);
 foreach($state['resources'] as $id){$r=$m->getObject(\MODX\Revolution\modResource::class,$id);if($r&&str_starts_with($r->pagetitle,$state['username'])){$m->removeCollection(\localizator3\locTemplateVarResource::class,['contentid'=>$id]);$m->removeCollection(\localizator3\localizatorContent::class,['resource_id'=>$id]);$m->removeCollection(\MODX\Revolution\modTemplateVarResource::class,['contentid'=>$id]);$r->remove();}}
 $u=$m->getObject(\MODX\Revolution\modUser::class,$state['user']);if($u&&$u->username===$state['username'])$u->remove();
 foreach([$state['username'],str_replace('_','-',$state['username'])] as $prefix)foreach(glob(MODX_ASSETS_PATH.'uploads/product/'.$prefix.'*') as $file)if(is_file($file))unlink($file);
 $state['cleaned']=true;unset($state['password']);file_put_contents($stateFile,json_encode($state,JSON_PRETTY_PRINT));$m->cacheManager->refresh();echo "Release browser fixture cleaned.\n";exit;
}
if(is_file($stateFile))throw new RuntimeException('Fixture already exists');
$name='qa_upgrade_release3_'.bin2hex(random_bytes(4));$password=bin2hex(random_bytes(18));
$u=$m->newObject(\MODX\Revolution\modUser::class);$u->fromArray(['username'=>$name,'password'=>$password,'active'=>1,'sudo'=>1]);$profile=$m->newObject(\MODX\Revolution\modUserProfile::class);$profile->fromArray(['fullname'=>'Disposable release QA','email'=>'qa@example.invalid']);$u->addOne($profile);$u->save();$u->joinGroup('Administrator',2);
$ids=[];foreach(['product'=>4,'service'=>3] as $kind=>$template){$r=$m->newObject(\MODX\Revolution\modResource::class);$r->fromArray(['pagetitle'=>$name.' '.$kind,'alias'=>$name.'-'.$kind,'template'=>$template,'context_key'=>'web','published'=>0,'searchable'=>0,'hidemenu'=>1]);$r->save();$ids[$kind]=(int)$r->id;
 foreach(['az','en','ru','tr'] as $lang){$row=$m->newObject(\localizator3\localizatorContent::class);$row->fromArray(['resource_id'=>$r->id,'key'=>$lang,'active'=>1,'pagetitle'=>$name.' '.$kind.' '.$lang,'content'=>'<p>Release editor QA '.$lang.'</p>']);$row->save();}
 if($kind==='product')$r->setTVValue('productPrewiev','assets/uploads/prod1.png');
}
$image=$lab.'/audit/'.$name.'.png';$gd=imagecreatetruecolor(320,160);imagefill($gd,0,0,imagecolorallocate($gd,30,160,80));imagefilledrectangle($gd,90,20,230,140,imagecolorallocate($gd,240,80,20));imagepng($gd,$image);
$state=['user'=>(int)$u->id,'username'=>$name,'password'=>$password,'resources'=>$ids,'image'=>$image,'cleaned'=>false];file_put_contents($stateFile,json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));$m->cacheManager->refresh();echo json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
