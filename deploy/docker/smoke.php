<?php
if(PHP_SAPI!=='cli')exit(1);
$origin=rtrim($argv[1]??'http://127.0.0.1','/');if(!preg_match('~^http://(127\.0\.0\.1|localhost)(:[0-9]+)?$~D',$origin))throw new RuntimeException('Local acceptance origin only');
$audit=$argv[2]??'/var/lib/flazer/audit';$mail=$argv[3]??'/var/lib/flazer/mail';if(!is_dir($mail))throw new RuntimeException('Local mail capture directory required');
$public=getenv('SITE_ORIGIN')?:(getenv('RENDER_EXTERNAL_URL')?:$origin);$host=parse_url($public,PHP_URL_HOST);$port=parse_url($public,PHP_URL_PORT);$host.=($port?':'.$port:'');
$checks=[];$c=curl_init();curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_COOKIEFILE=>'',CURLOPT_HTTPHEADER=>array_merge(['Host: '.$host],parse_url($public,PHP_URL_SCHEME)==='https'?['X-Forwarded-Proto: https']:[])]);
function smokeCheck($ok,$case){global $checks;$checks[]=['case'=>$case,'passed'=>(bool)$ok];if(!$ok)throw new RuntimeException($case);}
function smokeRequest($path,$data=null){global $c,$origin;curl_setopt($c,CURLOPT_URL,$origin.$path);if($data===null){curl_setopt($c,CURLOPT_POSTFIELDS,null);curl_setopt($c,CURLOPT_HTTPGET,true);}else curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);$body=curl_exec($c);if($body===false)throw new RuntimeException(curl_error($c));return [curl_getinfo($c,CURLINFO_HTTP_CODE),$body];}
function smokeHtml($html){$d=new DOMDocument();@$d->loadHTML('<?xml encoding="UTF-8">'.$html);return new DOMXPath($d);}
$run='docker-qa-'.bin2hex(random_bytes(5));$mailStart=count(glob($mail.'/*.eml'));
try{
 foreach(['az','en','ru','tr'] as $lang){$prefix=$lang==='az'?'/':'/'.$lang.'/';[$status,$html]=smokeRequest($prefix);$x=smokeHtml($html);smokeCheck($status===200&&$x->evaluate('string(//html/@lang)')===$lang,$lang.' home and language');
  $forms=$x->query('//form[contains(concat(" ",@class," ")," flazer-form ")]');smokeCheck($forms->length===2,$lang.' two native forms');
  foreach($forms as $form){$data=[];foreach($x->query('.//input[@type="hidden"]',$form) as $input)$data[$input->getAttribute('name')]=$input->getAttribute('value');$kind=str_contains($form->getAttribute('class'),'flazer-callback')?'callback':'enquiry';$action=$form->getAttribute('action');smokeCheck($action==='/assets/apps/forms-action.php'&&($data['product_id']??null)==='0',$lang.' '.$kind.' trusted endpoint/source');
   [$code,$body]=smokeRequest($action,$data);$r=json_decode($body,true);smokeCheck($code===200&&($r['success']??null)===false&&isset($r['data']['name'],$r['data']['phone'],$r['data']['consent']),$lang.' '.$kind.' validation');
   $valid=array_merge($data,['name'=>'Docker QA '.$lang,'phone'=>'+994501234567','email'=>'qa@example.test','message'=>$run.' '.$kind,'consent'=>'1','now'=>'1']);$before=count(glob($mail.'/*.eml'));[$code,$body]=smokeRequest($action,$valid);$r=json_decode($body,true);smokeCheck($code===200&&($r['success']??false)===true&&count(glob($mail.'/*.eml'))===$before+1,$lang.' '.$kind.' captured email');
  }
  [$status,$html]=smokeRequest($prefix.'pizza-qutusu-fefco-426');$x=smokeHtml($html);smokeCheck($status===200&&$x->evaluate('string(//input[@name="product_id"]/@value)')==='23',$lang.' product binding');
  [$status,$html]=smokeRequest($prefix.'search?query=426');smokeCheck($status===200&&str_contains($html,$prefix.'pizza-qutusu-fefco-426'),$lang.' rebuilt search index');
  [$status,$html]=smokeRequest($prefix.'search?query=missing987654321');smokeCheck($status===200&&str_contains($html,'missing987654321')&&str_contains($html,'class="search-state search-empty"'),$lang.' empty search');
  [$status]=smokeRequest($prefix.'missing-release3-page');smokeCheck($status===404,$lang.' HTTP 404');
 }
 [$status,$xml]=smokeRequest('/sitemap.xml');$d=new DOMDocument();smokeCheck($status===200&&$d->loadXML($xml)&&$d->getElementsByTagName('loc')->length===88,'88 valid sitemap URLs');
 [$status,$robots]=smokeRequest('/robots.txt');smokeCheck($status===200&&str_contains($robots,'Disallow: /'),'Acceptance indexing closed');
 [$status]=smokeRequest('/assets/components/ajaxform/action.php');smokeCheck($status===410,'Old AjaxForm endpoint retired');
 smokeCheck(count(glob($mail.'/*.eml'))===$mailStart+8,'Eight emails captured locally');
 if(!is_dir($audit))mkdir($audit,0770,true);file_put_contents($audit.'/smoke.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));echo count($checks)." acceptance checks passed.\n";
}finally{unset($c);}
