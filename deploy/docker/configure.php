<?php
if(PHP_SAPI!=='cli')exit(1);
$db=getenv('DB_NAME');if($db!=='flazer_release3')throw new RuntimeException('Docker acceptance database only');
$origin=rtrim(getenv('SITE_ORIGIN')?:'http://127.0.0.1:8084','/');$staging=getenv('FLAZER_STAGE')==='staging';
// Публичный адрес разрешён только тестовому стенду Render (deploy/render/entrypoint.sh).
if(!preg_match($staging?'~^https://[a-z0-9.-]+$~D':'~^http://(127\.0\.0\.1|localhost)(:[0-9]+)?$~D',$origin))throw new RuntimeException($staging?'SITE_ORIGIN must be https://host':'Loopback acceptance origin required');
$siteBase=rtrim(getenv('FLAZER_BASE_PATH')?:'/var/www/html/','/').'/';$audit=rtrim(getenv('FLAZER_AUDIT_PATH')?:'/var/lib/flazer/audit','/');if(!is_dir($audit)&&!mkdir($audit,0770,true))throw new RuntimeException('Cannot create private audit directory');
$p=new PDO('mysql:host='.getenv('DB_HOST').';port='.(getenv('DB_PORT')?:'3306').';dbname='.$db.';charset=utf8mb4',getenv('DB_USER'),getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$prefix='gnvzduzv5ost_';
$marker=$p->query("SELECT value FROM {$prefix}system_settings WHERE `key`='flazer_rc_bootstrapped'")->fetchColumn();
$configured=rtrim((string)$p->query("SELECT value FROM {$prefix}system_settings WHERE `key`='flazer_seo_base_url'")->fetchColumn(),'/');
if(!$marker||($staging&&$configured!==$origin)){
 $old='C:/Users/ASUS/Documents/ChatGPT/flazer/local-site/';
 foreach(['system_settings'=>['value'],'context_setting'=>['value'],'workspaces'=>['path'],'namespaces'=>['path','assets_path']] as $table=>$columns)foreach($columns as $column){$q=$p->prepare("UPDATE {$prefix}{$table} SET `$column`=REPLACE(`$column`,?,?)");$q->execute([$old,$siteBase]);}
 $q=$p->prepare("UPDATE {$prefix}localizator3_languages SET http_host=? WHERE `key`=?");foreach(['az','en','ru','tr'] as $lang)$q->execute([substr($origin,strpos($origin,'://')+3).'/'.($lang==='az'?'':$lang.'/'),$lang]);
 $q=$p->prepare("INSERT INTO {$prefix}system_settings (`key`,value,xtype,namespace,area) VALUES (?,?,'textfield','core','site') ON DUPLICATE KEY UPDATE value=VALUES(value)");
 foreach(['flazer_seo_base_url'=>$origin.'/','flazer_seo_indexing_enabled'=>'0','server_protocol'=>$staging?'https':'http','mail_use_smtp'=>'1','mail_smtp_hosts'=>'127.0.0.1','mail_smtp_port'=>'1025','mail_smtp_auth'=>'0','mail_smtp_prefix'=>'','mail_smtp_autotls'=>'0'] as $key=>$value)$q->execute([$key,$value]);
 $p->exec("TRUNCATE TABLE {$prefix}session");
 require $siteBase.'config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();
 require MODX_CORE_PATH.'components/flazersearch/index.class.php';$stats=(new FlazerSearchIndex($m))->rebuild();file_put_contents($audit.'/initial-index.json',json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 $q->execute(['flazer_rc_bootstrapped','rc1']);$m->cacheManager->refresh();
 echo "Docker clone configured and index rebuilt.\n";
}

