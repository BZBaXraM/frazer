<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);$site=isset($argv[1])?rtrim($argv[1],'/\\'):$root.'/local-site';
if(!is_file($site.'/config.core.php'))throw new RuntimeException('Site config.core.php not found');
if(!is_dir($root.'/audit')&&!mkdir($root.'/audit',0770,true))throw new RuntimeException('Cannot create private audit directory');
require $site.'/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';
$modx=new modX();$modx->initialize('mgr');$modx->getService('localizator');
if(!$modx->getCount('modPlugin',['name'=>'FlazerSearchIndex','disabled'=>0])||!$modx->getOption('mse2_index_all'))throw new RuntimeException('Apply the search migration and enable FlazerSearchIndex / mse2_index_all before rebuilding');
require_once MODX_CORE_PATH.'components/msearch2/model/msearch2/msearch2.class.php';$engine=new mSearch2($modx);
$snapshot=[];foreach(['mseWord','mseIntro'] as $class)$snapshot[$class]=$modx->query('SELECT * FROM '.$modx->getTableName($class))->fetchAll(PDO::FETCH_ASSOC);
if(file_put_contents($root.'/audit/search-index-before-'.date('Ymd-His').'.json',json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT))===false)throw new RuntimeException('Cannot back up existing index');
foreach($modx->getCollection('modResource') as $resource){
 $result=$modx->runProcessor('mgr/index/update',['id'=>$resource->id],['processors_path'=>MODX_CORE_PATH.'components/msearch2/processors/']);
 if($result->isError())throw new RuntimeException('Index failed: '.$resource->id.' '.$result->getMessage());
}
$stats=$modx->query('SELECT field,COUNT(*) AS words,COUNT(DISTINCT resource) AS resources FROM '.$modx->getTableName('mseWord').' GROUP BY field')->fetchAll(PDO::FETCH_ASSOC);
file_put_contents($root.'/audit/search-index-stats.json',json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
