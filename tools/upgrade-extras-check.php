<?php
$root=dirname(__DIR__);require $root.'/upgrade-lab/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');
$target=$argv[1]??'2.8.9';$out=[];$names=['pdotools','localizator','msearch2','migx','formit','ajaxform','phpthumbon','mixedimage','ace','tinymcerte','controlerrorlog','translitor'];
foreach($names as $name){$provider=$m->getObject('transport.modTransportProvider',in_array($name,['pdotools','migx','formit','tinymcerte'])?1:2);
 $installed=$m->getObject('transport.modTransportPackage',['package_name:LIKE'=>$name]);
 $params=['package'=>$name,'constraint'=>'*','revolution_version'=>'Revolution-'.$target.'-pl','supports'=>'Revolution-'.$target.'-pl','php_version'=>'8.4.28'];
 if((int)$provider->id===2&&$installed)$params['signature']=$installed->signature;
 $response=$provider->request(isset($params['signature'])?'package/update':'package/versions','GET',$params);
 $rows=[];if($response&&!$response->isError()){foreach($response->toXml() as $row){$r=json_decode(json_encode($row),true);if(strpos($r['signature']??'',$name.'-')===0)$rows[]=$r;}}
 $out[$name]=$rows;echo $name.': '.implode(', ',array_map(function($r){return $r['signature']??($r['version']??'?');},array_slice($rows,0,4))).PHP_EOL;
 file_put_contents($root.'/upgrade-lab/audit/extras-'.$target.'.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}
