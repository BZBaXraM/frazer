<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$site=isset($argv[3])?$root.'/upgrade-lab/modx3/site':$root.'/upgrade-lab/site';require $site.'/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');
if(!in_array($m->getOption('dbname',$m->config,$m->getOption('dbase')),['flazer_upgrade_lab','flazer_upgrade_modx3'],true))throw new RuntimeException('Not the lab database');
$signature=$argv[1]??'';$providerId=(int)($argv[2]??1);if(!preg_match('/^[a-z0-9]+-[0-9][a-z0-9.\-]+$/',$signature))throw new RuntimeException('Invalid signature');
$version=$m->getVersionData();$class=(int)$version['version']>=3?'MODX\\Revolution\\Transport\\modTransportProvider':'transport.modTransportProvider';
$provider=$m->getObject($class,$providerId);$package=$provider->transfer($signature);if(!$package)throw new RuntimeException('Package download failed: '.$signature);
if(!$package->install())throw new RuntimeException('Package installation failed: '.$signature);$m->cacheManager->refresh();echo "Installed $signature\n";
