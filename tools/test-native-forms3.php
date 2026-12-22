<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';$capture=$root.'/local-runtime/mail-capture';
$local=require $lab.'/site/core/config/forms.local.php';
if(($local['capture']??false)!==true||$local['host']!=='127.0.0.1'||$local['port']!==1025)throw new RuntimeException('Loopback capture required');
require $lab.'/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';
$m=new modX();$m->initialize('web');require MODX_CORE_PATH.'components/flazerforms/forms.class.php';
$service=new FlazerForms($m);$checks=[];$marker='qa-nativeforms3-'.bin2hex(random_bytes(5));
$savedSession=$_SESSION??[];$savedMethod=$_SERVER['REQUEST_METHOD']??null;$savedResource=$m->resource;$savedCulture=$m->getOption('cultureKey');
function forms3Check($ok,$name){global $checks;$checks[]=['case'=>$name,'passed'=>(bool)$ok];if(!$ok)throw new RuntimeException($name);}
function forms3Fields($html){$d=new DOMDocument();@$d->loadHTML('<?xml encoding="UTF-8">'.$html);$x=new DOMXPath($d);$fields=[];foreach($x->query('//input[@type="hidden"]') as $n)$fields[$n->getAttribute('name')]=$n->getAttribute('value');return $fields;}
try{
 file_put_contents($capture.'/mode.txt','accept');$_SESSION=[];$_SERVER['REQUEST_METHOD']='POST';
 foreach(['en','ru','az','tr'] as $lang){
  $m->setOption('cultureKey',$lang);$s=$service->strings($lang);
  foreach(['enquiry','callback'] as $kind){
   $m->resource=$m->getObject(\MODX\Revolution\modResource::class,23);
   $html=$service->render($kind);$hidden=forms3Fields($html);
   forms3Check(($hidden['product_id']??null)==='23'&&($hidden['form_language']??null)===$lang,$lang.' '.$kind.' native product binding');
   forms3Check(!str_contains($html,'af_action')&&!str_contains($html,'ajax_form'),$lang.' '.$kind.' no legacy form attributes');
   $fields=array_merge($hidden,['name'=>'QA native '.$lang,'phone'=>'+994501234567','email'=>'qa@example.test','consent'=>'1','now'=>'1','message'=>$marker.' '.$lang.' '.$kind]);
   $action=$hidden['form_action'];$entry=$_SESSION['flazer_forms_actions'][$action];
   $_SESSION['flazer_forms_actions'][$action]['issuedAt']=time()-FlazerForms::ACTION_TTL;
   $response=$service->submit($fields);forms3Check(!$response['success']&&$response['message']===$s['expired'],$lang.' '.$kind.' actual TTL expiration');
   $_SESSION['flazer_forms_actions'][$action]=$entry;
   $_SERVER['REQUEST_METHOD']='GET';$response=$service->submit($fields);forms3Check(!$response['success'],$lang.' '.$kind.' GET cannot submit');$_SERVER['REQUEST_METHOD']='POST';
   $current=$_SESSION;$_SESSION=[];$response=$service->submit($fields);forms3Check(!$response['success'],$lang.' '.$kind.' another session cannot submit');$_SESSION=$current;
   $response=$service->submit(array_merge($fields,['name'=>"Bad\xC3\x28"]));forms3Check(!$response['success']&&isset($response['data']['name']),$lang.' '.$kind.' malformed UTF-8 rejected');
   $before=glob($capture.'/*.eml');$response=$service->submit($fields);$new=array_values(array_diff(glob($capture.'/*.eml'),$before));
   forms3Check($response['success']&&$response['message']===$s['success']&&count($new)===1,$lang.' '.$kind.' native product send');
   $mail=file_get_contents($new[0]);$translation=$m->getObject(\localizator3\localizatorContent::class,['resource_id'=>23,'key'=>$lang]);
   $path=$lang==='az'?'/':'/'.$lang.'/';$productUrl='http://127.0.0.1:8082'.$path.'pizza-qutusu-fefco-426';
   forms3Check(str_contains($mail,'To: sales@flazer.az')&&str_contains($mail,'Reply-To: QA native '.$lang.' <qa@example.test>')&&str_contains($mail,$s['kind'].': '.$s[$kind==='callback'?'callbackKind':'enquiry'])&&str_contains($mail,$s['product'].': '.$translation->pagetitle)&&str_contains($mail,'Product ID: 23')&&str_contains($mail,'Product URL: '.$productUrl)&&str_contains($mail,$s['language'].': '.$lang),$lang.' '.$kind.' mail has trusted kind/title/id/url/language/recipient');
   $response=$service->submit($fields);forms3Check($response['success']&&count(glob($capture.'/*.eml'))===count($before)+1,$lang.' '.$kind.' duplicate not resent');
  }
 }
 $m->setOption('cultureKey','en');$m->resource=$m->getObject(\MODX\Revolution\modResource::class,23);
 $old=forms3Fields($service->render('enquiry'));$same=forms3Fields($service->render('enquiry'));
 forms3Check($old===$same,'Reload preserves another tab action');
 // Fill the real registry with distinct QA render keys without writing resource data to the database.
 $_SESSION['flazer_forms_actions']['expired-fixture']=['issuedAt'=>time()-FlazerForms::ACTION_TTL,'props'=>[]];
 for($i=0;$i<FlazerForms::MAX_ACTIONS+2;$i++){$m->resource->set('id',100000+$i);$register=new ReflectionMethod($service,'registerAction');$register->invoke($service,['formKind'=>'enquiry','formLanguage'=>'en','boundResourceId'=>100000+$i,'boundProductId'=>0,'formToken'=>$_SESSION['flazer_forms_token']]);}
 forms3Check(count($_SESSION['flazer_forms_actions'])===FlazerForms::MAX_ACTIONS&&!isset($_SESSION['flazer_forms_actions']['expired-fixture']),'Expired registrations pruned and registry bounded');
 forms3Check(!class_exists('AjaxForm',false),'AjaxForm class never loaded');
 $legacy=array_filter(get_included_files(),static fn($f)=>str_contains(strtolower(str_replace('\\','/',$f)),'/components/ajaxform/'));
 forms3Check(!$legacy&&!class_exists('Sterc\\FormIt',false),'No AjaxForm files or FormIt engine loaded (installed FormIt bootstrap remains)');
 file_put_contents($lab.'/audit/native-forms3-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
 echo count($checks)." native forms checks passed; emails stayed on local SMTP.\n";
}finally{
 $_SESSION=$savedSession;$m->resource=$savedResource;$m->setOption('cultureKey',$savedCulture);
 if($savedMethod===null)unset($_SERVER['REQUEST_METHOD']);else $_SERVER['REQUEST_METHOD']=$savedMethod;
 file_put_contents($capture.'/mode.txt','accept');
}
