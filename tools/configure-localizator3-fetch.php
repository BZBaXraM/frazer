<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=flazer_upgrade_modx3;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$sql='UPDATE gnvZDUzv5OSt_system_settings SET value='.$p->quote('ModxPro\\PdoTools\\FetchLocalizator').' WHERE `key` IN (\'pdoFetch.class\',\'pdotools_fetch_class\')';$p->exec($sql);file_put_contents($root.'/upgrade-lab/modx3/audit/localizator3-migration.sql',"\n-- Both modern and legacy fetch settings must name the actual autoloaded class.\n".$sql.";\n",FILE_APPEND);
require $root.'/upgrade-lab/modx3/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();echo "Native namespaced fetch class configured.\n";
