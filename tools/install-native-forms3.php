<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$audit=$root.'/upgrade-lab/modx3/audit/';
$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=flazer_upgrade_modx3;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='flazer_upgrade_modx3')throw new RuntimeException('Wrong database');
$prefix='gnvZDUzv5OSt_';$snapshot=[];
if(is_file($audit.'before-native-forms3.json'))throw new RuntimeException('Checkpoint already exists');
foreach(['site_content','site_templates','site_htmlsnippets','site_snippets','site_plugins','site_plugin_events','system_settings','menus','transport_packages'] as $table)$snapshot[$table]=$p->query('SELECT * FROM '.$prefix.$table)->fetchAll();
file_put_contents($audit.'before-native-forms3.json',json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
$sql=[];
function forms3Change($query){global $p,$sql;$p->exec($query);$sql[]=$query.';';}
$render= <<<'PHP'
require_once MODX_CORE_PATH.'components/flazerforms/forms.class.php';
return (new FlazerForms($modx))->render($kind??'enquiry');
PHP;
$submit= <<<'PHP'
require_once MODX_CORE_PATH.'components/flazerforms/forms.class.php';
return json_encode((new FlazerForms($modx))->submit($_POST),JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
PHP;
$p->beginTransaction();
try{
 foreach(['FlazerForm'=>$render,'FlazerSubmit'=>$submit,'AjaxForm'=>"// Retired in this MODX 3 lab. Original code is in the pre-native-forms3 checkpoint.\nreturn ''; "] as $name=>$code){
  if(!$p->query('SELECT id FROM '.$prefix.'site_snippets WHERE name='.$p->quote($name))->fetchColumn())throw new RuntimeException('Missing snippet '.$name);
  forms3Change('UPDATE '.$prefix.'site_snippets SET snippet='.$p->quote($code).' WHERE name='.$p->quote($name));
 }
 forms3Change("UPDATE {$prefix}site_plugins SET disabled=1 WHERE LOWER(name)='ajaxform'");
 forms3Change("UPDATE {$prefix}menus SET parent='flazer_forms3_legacy_archive' WHERE namespace='ajaxform'");
 forms3Change("INSERT INTO {$prefix}system_settings (`key`,value,xtype,namespace,area) VALUES ('flazer_forms_engine','native-forms3-v1','textfield','core','site') ON DUPLICATE KEY UPDATE value=VALUES(value)");
 $p->commit();
}catch(Throwable $e){$p->rollBack();throw $e;}
file_put_contents($audit.'native-forms3-migration.sql',implode("\n",$sql)."\n");
require $root.'/upgrade-lab/modx3/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();
echo "Native forms installed in MODX 3 lab only.\n";
