<?php
$root=dirname(__DIR__);$d=json_decode(file_get_contents($root.'/audit/after.json'),true);$results=[];
foreach($d['site_content'] as $page){
 if($page['published']!=='1'||in_array($page['id'],['3','4']))continue;
 $url='http://127.0.0.1:8080/en/'.($page['id']==='1'?'':$page['uri']);
 $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>4]);
 $html=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
 preg_match('~<title>(.*?)</title>~s',$html,$title);
 $visible=html_entity_decode(strip_tags(preg_replace('~<(script|style)\b[^>]*>.*?</\1>~si','',$html)),ENT_QUOTES,'UTF-8');
 $missing=[];preg_match_all('~<img\b[^>]*src=["\x27]([^"\x27]+)~i',$html,$imgs);
 foreach($imgs[1] as $img){if(preg_match('~^(https?:|data:)~',$img))continue;$path=preg_replace('~^/(en|ru|tr|az)/~','/',$img);if(!is_file($root.'/local-site/'.ltrim($path,'/')))$missing[]=$img;}
 $results[]=['id'=>$page['id'],'url'=>$url,'http'=>$code,'title'=>html_entity_decode($title[1]??''),'h1_count'=>preg_match_all('~<h1\b~i',$html),'cyrillic_visible'=>!!preg_match('/[А-Яа-яЁё]/u',$visible),'runtime_error'=>!!preg_match('~Fatal error:|Warning:|Parse error:~',$visible),'missing_images'=>array_values(array_unique($missing)),'error'=>$error];
 if($page['id']==='7')file_put_contents($root.'/audit/en-company.html',$html);
}
file_put_contents($root.'/audit/http-checks.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
foreach($results as $r)echo $r['id'].' '.$r['http'].' h1='.$r['h1_count'].' cyrillic='.(int)$r['cyrillic_visible'].' missing='.count($r['missing_images']).' '.$r['title'].PHP_EOL;
