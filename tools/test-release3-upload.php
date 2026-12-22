<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';$state=json_decode(file_get_contents($lab.'/audit/release3-browser-fixture.json'),true,512,JSON_THROW_ON_ERROR);if($state['cleaned'])throw new RuntimeException('Fixture was cleaned');
$cookie=$lab.'/sessions/release3-upload.cookies';$checks=[];
function uploadCheck($ok,$case){global $checks;$checks[]=['case'=>$case,'passed'=>(bool)$ok];if(!$ok)throw new RuntimeException($case);}
$c=curl_init('http://127.0.0.1:8082/manager/');curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_TIMEOUT=>30,CURLOPT_HTTPHEADER=>['Accept-Language: ru-RU,ru;q=0.9']]);
try{
 $html=curl_exec($c);$d=new DOMDocument();@$d->loadHTML($html);$x=new DOMXPath($d);$fields=[];foreach($x->query('//form[@id="modx-login-form"]//input[@type="hidden"]') as $n)$fields[$n->getAttribute('name')]=$n->getAttribute('value');
 curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(array_merge($fields,['username'=>$state['username'],'password'=>$state['password'],'login'=>1,'login_context'=>'mgr','returnUrl'=>'/manager/'])),CURLOPT_FOLLOWLOCATION=>true]);$html=curl_exec($c);uploadCheck(curl_getinfo($c,CURLINFO_HTTP_CODE)===200&&!str_contains($html,'id="modx-login-form"'),'Real manager HTTP login');
 $d=new DOMDocument();@$d->loadHTML($html);$x=new DOMXPath($d);$auth='';foreach($x->query('//script[@src]') as $n){$src=$n->getAttribute('src');if(str_contains($src,'modx.config.js.php')){parse_str(parse_url($src,PHP_URL_QUERY),$query);$auth=$query['HTTP_MODAUTH']??'';}}
 uploadCheck($auth!=='','Session-bound MODX 3 connector token extracted');
 require $lab.'/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');if($m->getOption('dbname',$m->config,$m->getOption('dbase'))!=='flazer_upgrade_modx3')throw new RuntimeException('Lab only');
 curl_setopt_array($c,[CURLOPT_URL=>'http://127.0.0.1:8082/assets/components/mixedimage/connector.php',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>['action'=>'file/upload','HTTP_MODAUTH'=>$auth,'tv_id'=>10,'res_id'=>$state['resources']['product'],'res_alias'=>$state['username'].'-product','formdata'=>json_encode(['context_key'=>'web','id'=>$state['resources']['product']]),'file'=>new CURLFile($state['image'],'image/png',basename($state['image']))]]);
 $raw=curl_exec($c);$result=json_decode($raw,true);if(!($result['success']??false))echo 'Upload response: '.substr($raw,0,2000).PHP_EOL;
 uploadCheck(curl_getinfo($c,CURLINFO_HTTP_CODE)===200&&($result['success']??false)===true,'Authenticated mixedImage multipart upload');
 $path=$result['message'];$file=MODX_BASE_PATH.ltrim(parse_url($path,PHP_URL_PATH),'/');$size=is_file($file)?getimagesize($file):false;if(!$size||$size[0]!==320||$size[1]!==160)echo json_encode(['path'=>$path,'size'=>$size]).PHP_EOL;uploadCheck($size&&$size[0]===320&&$size[1]===160&&hash_file('sha256',$file)===hash_file('sha256',$state['image']),'Uploaded PNG integrity');
 $state['uploaded']=$path;file_put_contents($lab.'/audit/release3-browser-fixture.json',json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
 file_put_contents($lab.'/audit/release3-upload-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo count($checks)." upload checks passed. Path: ".$path.PHP_EOL;
}finally{unset($c);if(is_file($cookie))unlink($cookie);}

