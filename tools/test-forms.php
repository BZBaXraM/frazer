<?php
// Integration tests use the real AjaxForm route and PHPMailer, but a loopback-only SMTP receiver.
$root=dirname(__DIR__);$local=require $root.'/local-site/core/config/forms.local.php';
if(($local['capture']??false)!==true||$local['host']!=='127.0.0.1'||$local['port']!==1025)throw new RuntimeException('Local capture must be enabled before testing');
$capture=$root.'/local-runtime/mail-capture';@mkdir($capture,0777,true);file_put_contents($capture.'/mode.txt','accept');
$allMessages=require $root.'/local-site/core/components/flazerforms/messages.php';$results=[];$run='qa-'.date('YmdHis');
function countMail(){global $capture;return count(glob($capture.'/*.eml'));}
function requestForm($url,$cookie,$data=null){
 $curl=curl_init($url);curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>3,CURLOPT_TIMEOUT=>20,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie]);
 if($data!==null)curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data),CURLOPT_HTTPHEADER=>['X-Requested-With: XMLHttpRequest']]);
 $body=curl_exec($curl);$code=curl_getinfo($curl,CURLINFO_HTTP_CODE);$error=curl_error($curl);curl_close($curl);if($error||$code!==200)throw new RuntimeException('HTTP '.$code.' '.$error.' '.$body);return $body;
}
function extractForms($html){$dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);$xpath=new DOMXPath($dom);$forms=[];
 foreach($xpath->query('//form[contains(concat(" ",normalize-space(@class)," ")," flazer-form ")]') as $form){$data=[];
  foreach($xpath->query('.//input[@type="hidden"]',$form) as $input)$data[$input->getAttribute('name')]=$input->getAttribute('value');
  foreach($xpath->query('.//input[@type="checkbox"]',$form) as $input){if($input->getAttribute('name')==='consent'&&$input->hasAttribute('checked'))throw new RuntimeException('Consent must start unchecked');if($input->hasAttribute('checked'))$data[$input->getAttribute('name')]=$input->getAttribute('value');}
  $kind=strpos($form->getAttribute('class'),'flazer-callback')!==false?'callback':'enquiry';$forms[$kind]=['url'=>'http://127.0.0.1:8080'.$form->getAttribute('action'),'data'=>$data];
 }return $forms;
}
function submitCase($label,$form,$cookie,$fields,$success,$errors=[],$mailDelta=0,$expectedMessage=null){global $results;
 $before=countMail();$response=json_decode(requestForm($form['url'],$cookie,array_merge($form['data'],$fields)),true,512,JSON_THROW_ON_ERROR);
 if(($response['success']??null)!==$success)throw new RuntimeException($label.' unexpected response '.json_encode($response,JSON_UNESCAPED_UNICODE));
 foreach($errors as $field)if(empty($response['data'][$field]))throw new RuntimeException($label.' missing field error '.$field);
 if($expectedMessage!==null&&$response['message']!==$expectedMessage)throw new RuntimeException($label.' wrong message '.$response['message']);
 if(countMail()-$before!==$mailDelta)throw new RuntimeException($label.' unexpected email count');
 $results[]=['case'=>$label,'success'=>$success,'field_errors'=>array_keys((array)$response['data']),'mail_count_delta'=>$mailDelta,'message'=>$response['message'],'passed'=>true];
 return $response;
}
try {
foreach(['en','ru','az','tr'] as $lang){
 $s=$allMessages[$lang];$cookie=$root.'/local-runtime/'.$run.'-'.$lang.'.cookies';$prefix=$lang==='az'?'az/':$lang.'/';
 $forms=extractForms(requestForm('http://127.0.0.1:8080/'.$prefix,$cookie));if(count($forms)!==2)throw new RuntimeException('Expected two forms '.$lang);
 $productForms=extractForms(requestForm('http://127.0.0.1:8080/'.$prefix.'pizza-qutusu-fefco-426',$cookie));$product=$productForms['callback'];
 if($product['data']['product_id']!=='23')throw new RuntimeException('Product not bound');
 $valid=['name'=>'QA '.$lang,'phone'=>'+994 (50) 123-45-67','email'=>'qa@example.test','message'=>$run.' '.$lang.' <script>alert("test")</script>','consent'=>'1'];
 foreach(['enquiry','callback'] as $kind){$f=$forms[$kind];
  submitCase($lang.' '.$kind.' empty',$f,$cookie,[],false,['name','phone','consent'],0,$s['invalid']);
  submitCase($lang.' '.$kind.' malformed',$f,$cookie,array_merge($valid,['name'=>'X','phone'=>'invalid','email'=>'bad@']),false,['name','phone','email'],0,$s['invalid']);
  submitCase($lang.' '.$kind.' no consent',$f,$cookie,array_merge($valid,['consent'=>'']),false,['consent'],0,$s['invalid']);
  submitCase($lang.' '.$kind.' array input',$f,$cookie,array_merge($valid,['name'=>['invalid']]),false,['name'],0,$s['invalid']);
  submitCase($lang.' '.$kind.' csrf',$f,$cookie,array_merge($valid,['form_token'=>'invalid']),false,[],0,$s['expired']);
  submitCase($lang.' '.$kind.' expired action',$f,$cookie,array_merge($valid,['af_action'=>str_repeat('0',32)]),false,[],0,$s['expired']);
  submitCase($lang.' '.$kind.' long message',$f,$cookie,array_merge($valid,['message'=>str_repeat('x',3001)]),false,['message'],0,$s['invalid']);
  submitCase($lang.' '.$kind.' honeypot',$f,$cookie,array_merge($valid,['company_website'=>'https://example.test']),false,['company_website'],0,$s['invalid']);
  file_put_contents($capture.'/mode.txt','reject');
  submitCase($lang.' '.$kind.' SMTP failure',$f,$cookie,array_merge($valid,['message'=>'failure '.$run]),false,[],0,$s['failure']);
  file_put_contents($capture.'/mode.txt','accept');
 }
 $callback=$forms['callback'];
 submitCase($lang.' callback missing schedule',$callback,$cookie,array_merge($valid,['now'=>'','date'=>'','time'=>'']),false,['date','time'],0,$s['invalid']);
 submitCase($lang.' callback past schedule',$callback,$cookie,array_merge($valid,['now'=>'','date'=>'2020-01-01','time'=>'09:00']),false,['date','time'],0,$s['invalid']);
 submitCase($lang.' callback impossible schedule',$callback,$cookie,array_merge($valid,['now'=>'','date'=>'2030-02-31','time'=>'25:99']),false,['date','time'],0,$s['invalid']);
 submitCase($lang.' forged product',$product,$cookie,array_merge($valid,['product_id'=>'18']),false,['product_id'],0,$s['invalid']);
 submitCase($lang.' enquiry success',$forms['enquiry'],$cookie,$valid,true,[],1,$s['success']);
 submitCase($lang.' enquiry duplicate',$forms['enquiry'],$cookie,$valid,true,[],0,$s['success']);
 $future=(new DateTimeImmutable('+2 days',new DateTimeZone('Asia/Baku')))->format('Y-m-d');
 submitCase($lang.' scheduled callback',$callback,$cookie,array_merge($valid,['now'=>'','date'=>$future,'time'=>'14:30']),true,[],1,$s['success']);
 submitCase($lang.' product callback success',$product,$cookie,$valid,true,[],1,$s['success']);
 submitCase($lang.' product callback duplicate',$product,$cookie,$valid,true,[],0,$s['success']);
 $files=glob($capture.'/*.eml');usort($files,function($a,$b){return filemtime($b)<=>filemtime($a);});
 $eml=file_get_contents($files[0]);
 // The most recently received product request must contain trusted metadata and escaped user content.
 $found=false;foreach($files as $file){$text=file_get_contents($file);if(strpos($text,$run.' '.$lang)!==false&&strpos($text,'Product ID: 23')!==false){
  if(strpos($text,'sales@flazer.az')===false||strpos($text,'pizza-qutusu-fefco-426')===false||strpos($text,'&lt;script&gt;')===false||strpos($text,'<script>alert')!==false&&strpos($text,'Content-Type: text/plain')===false)throw new RuntimeException('Invalid email content');$found=true;break;}}
 if(!$found)throw new RuntimeException('Product email missing '.$lang);
 echo $lang." integration cases passed\n";
}
file_put_contents($root.'/audit/forms-tests.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo count($results)." integration cases passed. Emails stayed on local SMTP.\n";
} finally {file_put_contents($capture.'/mode.txt','accept');}
