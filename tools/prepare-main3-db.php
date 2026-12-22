<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$dump=$argv[1]??'';if(!is_file($dump))throw new RuntimeException('Dump required');
$p=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($p->query("SHOW DATABASES LIKE 'flazer_main_modx3'")->fetchColumn())throw new RuntimeException('Refusing existing database');
$p->exec('CREATE DATABASE flazer_main_modx3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$p->exec('USE flazer_main_modx3');$p->exec(file_get_contents($dump));$prefix='gnvzduzv5ost_';
$old=str_replace('\\','/',$root).'/upgrade-lab/modx3/site/';$new=str_replace('\\','/',$root).'/local-site/';
foreach(['system_settings'=>['value'],'context_setting'=>['value'],'workspaces'=>['path'],'namespaces'=>['path','assets_path']] as $table=>$columns)foreach($columns as $col){$q=$p->prepare("UPDATE {$prefix}{$table} SET `$col`=REPLACE(`$col`,?,?)");$q->execute([$old,$new]);}
$p->exec("UPDATE {$prefix}localizator3_languages SET http_host=REPLACE(http_host,'127.0.0.1:8082','127.0.0.1:8080')");
$p->exec("UPDATE {$prefix}system_settings SET value=REPLACE(value,'127.0.0.1:8082','127.0.0.1:8080')");$p->exec("TRUNCATE TABLE {$prefix}session");
echo "New main database prepared; original database preserved.\n";
