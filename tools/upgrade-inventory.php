<?php
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$out=[];
foreach(['transport_packages','transport_providers','namespaces','extension_packages'] as $table)$out[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
file_put_contents($root.'/upgrade-lab/audit/inventory-before.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
foreach($out['transport_packages'] as $r)echo $r['signature'].' installed='.$r['installed'].' provider='.$r['provider'].PHP_EOL;
foreach($out['transport_providers'] as $r)echo 'Provider '.$r['id'].' '.$r['name'].' '.$r['service_url'].PHP_EOL;
