<?php
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';
$m=new modX();$m->initialize('web');require MODX_CORE_PATH.'components/flazersearch/search.class.php';$service=new FlazerSearch($m);$messages=require MODX_CORE_PATH.'components/flazersearch/messages.php';$results=[];
function checkSearch($condition,$name,$detail=[]){global $results;if(!$condition)throw new RuntimeException($name.' '.json_encode($detail,JSON_UNESCAPED_UNICODE));$results[]=['case'=>$name,'passed'=>true,'details'=>$detail];}
function searchHttp($url){$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);$html=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);if($code!==200||$err)throw new RuntimeException('HTTP search failed '.$code.' '.$err);$dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);return [$html,new DOMXPath($dom)];}
$queries=[
 'en'=>[['pizza',[23]],['poultry',[26]],['426',[23]],['corrugated cardboard',[16]],['equipment',[7]]],
 'ru'=>[['пицца',[23]],['пиццы',[23]],['426',[23]],['гофрокартон',[16]],['оборудование',[7]],['оплата',[9]]],
 'az'=>[['pizza',[23]],['426',[23]],['ŞİRNİYYAT',[24,25]],['sirniyyat',[24,25]],['avadanlıq',[7]],['büzməli',[16]],['buzmeli',[16]]],
 'tr'=>[['pizza',[23]],['426',[23]],['ŞEKERLEME',[24,25]],['sekerleme',[24,25]],['İLETİŞİM',[12]],['ödeme',[9]],['odeme',[9]]]
];
foreach($queries as $lang=>$cases){
 $base='http://127.0.0.1:8080/'.($lang==='az'?'':$lang.'/').'search';$s=$messages[$lang];
 foreach($cases as [$query,$expected]){
  $found=$service->find($query,$lang);$ids=array_column($found,'id');foreach($expected as $id)checkSearch(in_array($id,$ids,true),$lang.' index '.$query.' includes '.$id,$ids);
  if(count($expected)===1)checkSearch(($ids[0]??null)===$expected[0],$lang.' ranking '.$query,$ids);
  [$html,$xpath]=searchHttp($base.'?'.http_build_query(['query'=>$query]));$nodes=$xpath->query('//ol[contains(@class,"search-results")]/li');$httpIds=[];
  foreach($nodes as $node){$id=(int)$node->getAttribute('data-resource-id');$httpIds[]=$id;$link=$xpath->query('.//h2/a',$node)->item(0);$path=parse_url($link->getAttribute('href'),PHP_URL_PATH);
   checkSearch($lang==='az'?!preg_match('~^/(en|ru|tr)/~',$path):strpos($path,'/'.$lang.'/')===0,$lang.' localized URL '.$id,['path'=>$path]);
   $translation=$m->getObject('localizatorContent',['resource_id'=>$id,'key'=>$lang]);checkSearch(trim($link->textContent)===$translation->pagetitle,$lang.' localized title '.$id);
  }
  foreach($expected as $id)checkSearch(in_array($id,$httpIds,true),$lang.' HTTP '.$query.' includes '.$id,$httpIds);
 }
 foreach(['flazerzzzxunknown','pizza zzzxunknown'] as $query){[$html,$xpath]=searchHttp($base.'?'.http_build_query(['query'=>$query]));checkSearch($xpath->query('//p[contains(@class,"search-empty")]')->length===1,$lang.' no results '.$query);checkSearch(strpos(html_entity_decode(strip_tags($html),ENT_QUOTES,'UTF-8'),sprintf($s['empty'],$query))!==false,$lang.' empty message localized');}
 [$html,$xpath]=searchHttp($base);checkSearch(strpos(html_entity_decode(strip_tags($html),ENT_QUOTES,'UTF-8'),$s['hint'])!==false,$lang.' initial hint');
 [$html,$xpath]=searchHttp($base.'?query=ab');checkSearch(strpos(html_entity_decode(strip_tags($html),ENT_QUOTES,'UTF-8'),$s['short'])!==false,$lang.' short query message');
 [$html,$xpath]=searchHttp($base.'?query%5B%5D=bad');checkSearch(strpos(html_entity_decode(strip_tags($html),ENT_QUOTES,'UTF-8'),$s['invalid'])!==false,$lang.' array query rejected');
 [$html,$xpath]=searchHttp($base.'?'.http_build_query(['query'=>str_repeat('x',121)]));checkSearch(strpos(html_entity_decode(strip_tags($html),ENT_QUOTES,'UTF-8'),$s['invalid'])!==false,$lang.' long query rejected');
 [$html,$xpath]=searchHttp($base.'?'.http_build_query(['query'=>'<img src=x onerror=alert(1)>']));checkSearch($xpath->query('//img[@onerror]')->length===0,$lang.' HTML query escaped');
 $foreign=$lang==='ru'?'poultry':'оборудование';checkSearch(count($service->find($foreign,$lang))===0,$lang.' foreign language not searched');
 foreach($service->find('FLAZER',$lang) as $row)checkSearch(!in_array($row['id'],[3,4,5,13,20],true),$lang.' no service/empty page '.$row['id']);
}
foreach(['en'=>'packaging','ru'=>'упаковка','az'=>'qablaşdırma','tr'=>'ambalaj'] as $lang=>$query){$found=$service->find($query,$lang);$base='http://127.0.0.1:8080/'.($lang==='az'?'':$lang.'/').'search';
 if(count($found)>10){[$html,$xpath]=searchHttp($base.'?'.http_build_query(['query'=>$query,'page'=>2]));$list=$xpath->query('//ol[contains(@class,"search-results")]')->item(0);checkSearch($list&&$list->getAttribute('start')==='11',$lang.' pagination second page');checkSearch($xpath->query('//nav[contains(@class,"search-pages")]//a')->length>0,$lang.' pagination links');}
}
file_put_contents($root.'/audit/search-tests.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo count($results)." search checks passed\n";
