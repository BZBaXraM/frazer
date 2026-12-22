<?php
require __DIR__.'/../local-site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');
foreach($m->getCollection('modSystemSetting',['key:LIKE'=>'mse2_%']) as $r)echo $r->key.'='.$r->value.PHP_EOL;
echo 'default language='.$m->getOption('localizator_default_language').PHP_EOL;
foreach($m->getCollection('modPlugin',['disabled'=>0]) as $r)if(preg_match('/mse2OnBeforeSearchIndex|mse2OnGetWorkFields/',$r->plugincode))echo 'PLUGIN '.$r->id.' '.$r->name.PHP_EOL.$r->plugincode.PHP_EOL;
echo 'Index tables'.PHP_EOL;foreach($m->query('SHOW TABLES LIKE "%mse2%"')->fetchAll(PDO::FETCH_COLUMN) as $t)echo $t.' '.$m->query('SELECT COUNT(*) FROM `'.$t.'`')->fetchColumn().PHP_EOL;
