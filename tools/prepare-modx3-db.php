<?php
$root=dirname(__DIR__);$p=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($p->query("SHOW DATABASES LIKE 'flazer_upgrade_modx3'")->fetchColumn())throw new RuntimeException('MODX 3 DB already exists');
$p->exec('CREATE DATABASE flazer_upgrade_modx3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$p->exec('USE flazer_upgrade_modx3');$p->exec(file_get_contents($root.'/upgrade-lab/modx3/audit/before-modx3.sql'));
$prefix='gnvZDUzv5OSt_';$p->exec("UPDATE {$prefix}localizator_languages SET http_host=REPLACE(http_host,'127.0.0.1:8081','127.0.0.1:8082')");$p->exec("UPDATE {$prefix}system_settings SET value='http://127.0.0.1:8082/' WHERE `key`='flazer_seo_base_url'");
$old=str_replace('\\','/',$root).'/upgrade-lab/site/';$new=str_replace('\\','/',$root).'/upgrade-lab/modx3/site/';
foreach(['system_settings'=>['value'],'context_setting'=>['value'],'workspaces'=>['path'],'namespaces'=>['path','assets_path']] as $table=>$columns)foreach($columns as $column)$p->exec('UPDATE `'.$prefix.$table.'` SET `'.$column.'`=REPLACE(`'.$column.'`,'.$p->quote($old).','.$p->quote($new).')');
$p->exec('TRUNCATE TABLE '.$prefix.'session');echo "Separate MODX 3 database ready.\n";
