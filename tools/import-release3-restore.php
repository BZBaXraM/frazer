<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$release=realpath($root.'/upgrade-lab/releases/modx3-rc2');if(!$release||!is_file($release.'/manifest.json'))throw new RuntimeException('Completed candidate required');
$p=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);if($p->query("SHOW DATABASES LIKE 'flazer_release3'")->fetchColumn())throw new RuntimeException('Restore database already exists; refusing overwrite');
$p->exec('CREATE DATABASE flazer_release3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$p->exec('USE flazer_release3');$p->exec(file_get_contents($release.'/database.sql'));echo "Candidate SQL imported into new isolated flazer_release3 database.\n";

