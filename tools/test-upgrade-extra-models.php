<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);require $root.'/upgrade-lab/modx3/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$out=[];
function extraCheck($ok,$name,$detail=''){global $out;$out[]=['case'=>$name,'passed'=>(bool)$ok,'detail'=>$detail];echo ($ok?'PASS ':'FAIL ').$name.PHP_EOL;}
try{
 $service=$m->services->get('formit');extraCheck($service instanceof \Sterc\FormIt,'FormIt 5 service');
 $row=$m->newObject('Sterc\\FormIt\\Model\\FormItForm');$saved=false;
 try{if($row){$row->fromArray(['form'=>'qa_upgrade_fixture','context_key'=>'web','values'=>'{}','ip'=>'127.0.0.1','date'=>time(),'encrypted'=>0]);$saved=$row->save();}extraCheck($saved,'FormIt saved-form model write');}
 finally{if($saved)$row->remove();}
 $url=$m->runSnippet('phpthumbon',['input'=>'assets/uploads/prod1.png','options'=>'w=73&h=47&zc=1&f=png']);$path=parse_url($url,PHP_URL_PATH);$file=MODX_BASE_PATH.ltrim($path??'','/');$size=is_file($file)?getimagesize($file):false;extraCheck($size&&$size[0]===73&&$size[1]===47,'phpThumbOn generates a new 73x47 thumbnail',$url);
}catch(Throwable $e){extraCheck(false,'Extra runtime exception',get_class($e).': '.$e->getMessage());}
file_put_contents($root.'/upgrade-lab/modx3/audit/extra-model-tests.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));exit(count(array_filter($out,function($r){return !$r['passed'];}))?1:0);
