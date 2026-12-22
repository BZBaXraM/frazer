<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';$prefix='gnvZDUzv5OSt_';
$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=flazer_upgrade_modx3;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$before=json_decode(file_get_contents($lab.'/audit/before-native-forms3.json'),true,512,JSON_THROW_ON_ERROR);$checks=[];
function nativeCheck($ok,$case){global $checks;$checks[]=['case'=>$case,'passed'=>(bool)$ok];if(!$ok)throw new RuntimeException($case);}
function nativeRows($rows){$result=[];foreach($rows as $row){foreach($row as &$value)if($value!==null)$value=(string)$value;unset($value);ksort($row);$result[]=json_encode($row,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}sort($result);return $result;}
foreach(['site_content','site_templates','site_htmlsnippets','site_plugin_events','transport_packages'] as $table)nativeCheck(nativeRows($before[$table])===nativeRows($p->query('SELECT * FROM '.$prefix.$table)->fetchAll()),$table.' unchanged from checkpoint');
$rows=$p->query('SELECT * FROM '.$prefix.'site_snippets')->fetchAll();
nativeCheck(nativeRows(array_filter($before['site_snippets'],static fn($r)=>!in_array($r['name'],['AjaxForm','FlazerForm','FlazerSubmit'],true)))===nativeRows(array_filter($rows,static fn($r)=>!in_array($r['name'],['AjaxForm','FlazerForm','FlazerSubmit'],true))),'All unrelated snippets unchanged');
$legacy=array_values(array_filter($rows,static fn($r)=>$r['name']==='AjaxForm'));
nativeCheck(count($legacy)===1&&str_contains($legacy[0]['snippet'],"return '';"),'Legacy AjaxForm snippet is inert');
$inventory=[];
foreach(['site_templates'=>['templatename','content'],'site_htmlsnippets'=>['name','snippet'],'site_snippets'=>['name','snippet'],'site_plugins'=>['name','plugincode']] as $table=>[$name,$code]){
 foreach($p->query('SELECT * FROM '.$prefix.$table) as $row){
  if(preg_match('/AjaxForm|ajax_form|af_action|FormIt/i',$row[$code]))$inventory[]=['table'=>$table,'id'=>$row['id'],'name'=>$row[$name],'disabled'=>$row['disabled']??null];
 }
}
file_put_contents($lab.'/audit/native-forms3-legacy-inventory.json',json_encode($inventory,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
foreach(['en','ru','az','tr'] as $lang){
 $prefixUrl=$lang==='az'?'':$lang.'/';
 foreach([''=>'home','pizza-qutusu-fefco-426'=>'product'] as $path=>$kind){
  $curl=curl_init('http://127.0.0.1:8082/'.$prefixUrl.$path);curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);$html=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_HTTP_CODE);unset($curl);
  nativeCheck($status===200,$lang.' '.$kind.' HTTP 200');
  nativeCheck(!preg_match('/components\/ajaxform|af_action|ajax_form|AjaxForm\.initialize|FlazerForms\.initialize\(/i',$html),$lang.' '.$kind.' no legacy assets/action/bootstrap');
  nativeCheck(substr_count($html,'src="/assets/apps/js/forms.js"')===1&&substr_count($html,'href="/assets/apps/css/forms.css"')===1,$lang.' '.$kind.' single native JS and CSS');
  nativeCheck(substr_count($html,'name="form_action"')===($kind==='home'?2:1),$lang.' '.$kind.' expected native forms');
 }
}
$beforeMail=count(glob($root.'/local-runtime/mail-capture/*.eml'));
foreach(['GET','POST'] as $method){$curl=curl_init('http://127.0.0.1:8082/assets/components/ajaxform/action.php');curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_CUSTOMREQUEST=>$method]);$body=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_HTTP_CODE);unset($curl);nativeCheck($status===410&&(json_decode($body,true)['success']??null)===false,'Legacy endpoint '.$method.' returns 410');}
nativeCheck(count(glob($root.'/local-runtime/mail-capture/*.eml'))===$beforeMail,'Legacy endpoint sends no mail');
file_put_contents($lab.'/audit/native-forms3-integrity-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
echo count($checks)." native forms integrity checks passed. Legacy references retained: ".json_encode($inventory,JSON_UNESCAPED_UNICODE)."\n";
