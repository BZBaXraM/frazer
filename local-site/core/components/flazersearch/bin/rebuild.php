<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$site=isset($argv[1])?rtrim($argv[1],'/\\'):dirname(__DIR__,4);
$audit=isset($argv[2])?rtrim($argv[2],'/\\'):dirname($site).'/audit';
if(!is_file($site.'/config.core.php'))throw new RuntimeException('Site config.core.php not found');
if(!is_dir($audit)&&!mkdir($audit,0770,true))throw new RuntimeException('Private report directory is not writable');
require $site.'/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$modx=new modX();$modx->initialize('mgr');
$version=$modx->getVersionData();$setting=$modx->getObject(\MODX\Revolution\modSystemSetting::class,'flazer_search_engine');
if((int)$version['version']<3||!$setting||$setting->value!=='snowball4-v1')throw new RuntimeException('Install FlazerSearch3 on MODX 3 first');
require MODX_CORE_PATH.'components/flazersearch/index.class.php';$index=new FlazerSearchIndex($modx);$stats=$index->rebuild();
file_put_contents($audit.'/search3-index-stats.json',json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));$modx->cacheManager->refresh();echo json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
