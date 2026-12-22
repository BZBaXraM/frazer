<?php
$root=dirname(__DIR__);$d=json_decode(file_get_contents($root.'/audit/after-localization.json'),true);$results=[];
$payload=json_decode(file_get_contents($root.'/migrations/localizations.json'),true);
foreach(['en','ru','az','tr'] as $lang){
 $cookie=$root.'/local-runtime/check-'.$lang.'-'.date('YmdHis').'.cookies';
 $get=function($url)use($cookie){$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>4,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie]);$html=curl_exec($ch);$info=curl_getinfo($ch);$error=curl_error($ch);curl_close($ch);return [$html,$info,$error];};
 // Select AZ explicitly before testing its canonical URLs at the site root.
 if($lang==='az')$get('http://127.0.0.1:8080/az/');
 foreach($d['site_content'] as $page){
  if($page['published']!=='1'||in_array($page['id'],['3','4']))continue;
  $base='http://127.0.0.1:8080/'.($lang==='az'?'':$lang.'/');$url=$base.($page['id']==='1'?'':$page['uri']);
  [$html,$info,$error]=$get($url);
  preg_match('~<html\b[^>]*lang=["\x27]([^"\x27]+)~i',$html,$htmlLang);preg_match('~<title>(.*?)</title>~s',$html,$title);
  $translation=current(array_filter($d['localizator_content'],function($r)use($lang,$page){return $r['resource_id']===$page['id']&&$r['key']===$lang;}));
  $visible=html_entity_decode(strip_tags(preg_replace('~<(script|style)\b[^>]*>.*?</\1>~si','',$html)),ENT_QUOTES,'UTF-8');
  $missing=[];preg_match_all('~<img\b[^>]*src=["\x27]([^"\x27]+)~i',$html,$imgs);
  foreach($imgs[1] as $img){if(preg_match('~^(https?:|data:)~',$img))continue;$path=preg_replace('~^/(en|ru|tr|az)/~','/',$img);if(!is_file($root.'/local-site/'.ltrim($path,'/')))$missing[]=$img;}
  $cyrillic=!!preg_match('/[А-Яа-яЁё]/u',$visible);
  $runtime=!!preg_match('~Fatal error:|Warning:|Parse error:~',$visible);
  $closeLabel=$lang==='en'?'Close':$payload['languages'][$lang]['lexicon']['loc_close'];
  $closeOK=strpos($html,'aria-label="'.$closeLabel.'"')!==false;
  $languageOK=($htmlLang[1]??'')===$lang;
  $titleOK=html_entity_decode($title[1]??'',ENT_QUOTES,'UTF-8')==='Flazer.az - '.$translation['seotitle'];
  $h1=preg_match_all('~<h1\b~i',$html);
  $expectedHttp=$page['id']==='5'?404:200;
  $results[]=['language'=>$lang,'id'=>$page['id'],'url'=>$url,'effective_url'=>$info['url'],'http'=>$info['http_code'],'expected_http'=>$expectedHttp,'language_ok'=>$languageOK,'title_ok'=>$titleOK,'close_label_ok'=>$closeOK,'h1_count'=>$h1,'foreign_cyrillic'=>$lang!=='ru'&&$cyrillic,'runtime_error'=>$runtime,'missing_images'=>array_values(array_unique($missing)),'error'=>$error,'pass'=>$info['http_code']===$expectedHttp&&$languageOK&&$titleOK&&$closeOK&&$h1===1&&!$runtime&&!$error&&!$missing&&($lang==='ru'||!$cyrillic)];
  if(in_array($page['id'],['1','7','12','17']))file_put_contents($root.'/audit/'.$lang.'-localized-'.$page['id'].'.html',$html);
 }
 echo $lang.': '.count(array_filter($results,function($r)use($lang){return $r['language']===$lang&&$r['pass'];}))."/25 pages passed\n";
}
file_put_contents($root.'/audit/localization-http-checks.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$failed=array_values(array_filter($results,function($r){return !$r['pass'];}));if($failed){echo json_encode($failed,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;exit(1);}
