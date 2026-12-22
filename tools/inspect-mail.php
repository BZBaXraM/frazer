<?php
require __DIR__.'/../local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$rows=$p->query("SELECT `key`,value FROM {$table_prefix}system_settings WHERE `key` REGEXP '^(mail_|smtp_|emailsender|set_email_mgr|site_name|flazer_forms_)' ")->fetchAll();
$out=[];foreach($rows as $r){$secret=preg_match('/pass|secret|token/i',$r['key']);$out[$r['key']]=$secret?['configured'=>strlen($r['value'])>0]:$r['value'];}echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
