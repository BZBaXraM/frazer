<?php
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$snapshot=[];foreach(['site_templates','site_htmlsnippets','site_snippets','system_settings'] as $table)$snapshot[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
$backup=$root.'/audit/before-forms-'.date('Ymd-His').'.json';if(file_put_contents($backup,json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE))===false)throw new RuntimeException('Cannot save backup');
$sql=[];function change($query){global $p,$sql;$p->exec($query);$sql[]=$query.';';}
function saveElement($table,$name,$code,$column){global $p,$table_prefix;$id=$p->query('SELECT id FROM `'.$table_prefix.$table.'` WHERE name='.$p->quote($name))->fetchColumn();
 if($id)change('UPDATE `'.$table_prefix.$table.'` SET `'.$column.'`='.$p->quote($code).' WHERE id='.(int)$id);
 else change('INSERT INTO `'.$table_prefix.$table.'` (`name`,`'.$column.'`) VALUES ('.$p->quote($name).','.$p->quote($code).')');
}
$render=<<<'PHP'
require_once MODX_CORE_PATH.'components/flazerforms/forms.class.php';
$service=new FlazerForms($modx);
if(($mode??'')==='markup')return $service->markup($scriptProperties);
return $service->render($kind??'enquiry');
PHP;
$submit=<<<'PHP'
require_once MODX_CORE_PATH.'components/flazerforms/forms.class.php';
$service=new FlazerForms($modx);
return $service->process($scriptProperties);
PHP;
$chunk=<<<'TPL'
{'!FlazerForm' | snippet : ['mode'=>'markup','formKind'=>$formKind,'formLanguage'=>$formLanguage,'boundResourceId'=>$boundResourceId,'boundProductId'=>$boundProductId,'formToken'=>$formToken]}
TPL;
saveElement('site_snippets','FlazerForm',$render,'snippet');saveElement('site_snippets','FlazerSubmit',$submit,'snippet');saveElement('site_htmlsnippets','flazerForm.tpl',$chunk,'snippet');
$template=$p->query('SELECT content FROM `'.$table_prefix.'site_templates` WHERE id=1')->fetchColumn();
if(strpos($template,"'!FlazerForm'")===false){
 $template=preg_replace("~\{'!AjaxForm'\|snippet:\s*\[.*?\]\}~s","{'!FlazerForm' | snippet : ['kind'=>'callback']}",$template,-1,$count);
 if($count!==1)throw new RuntimeException('Expected one callback form');
 $template=preg_replace("~\s*<p class=\"cmi-p\">\{'loc_34' \| lexicon\}</p>~",'',$template);
 $template=preg_replace('~\s*<script>\s*\$\(document\)\.ready\(function\(\)\{\s*\$\("#date"\)\.inputmask.*?</script>~s','',$template);
 change('UPDATE `'.$table_prefix.'site_templates` SET content='.$p->quote($template).' WHERE id=1');
}
$block=$p->query('SELECT id,snippet FROM `'.$table_prefix.'site_htmlsnippets` WHERE name=\'b.form.tpl\'')->fetch();
if(strpos($block['snippet'],"'!FlazerForm'")===false){
 $code=preg_replace("~\{'!AjaxForm'\|snippet:\s*\[.*?\]\}~s","{'!FlazerForm' | snippet : ['kind'=>'enquiry']}",$block['snippet'],-1,$count);
 if($count!==1)throw new RuntimeException('Expected one enquiry form');
 change('UPDATE `'.$table_prefix.'site_htmlsnippets` SET snippet='.$p->quote($code).' WHERE id='.(int)$block['id']);
}
// Both forms share this explicit recipient. SMTP credentials stay in the existing MODX settings.
$exists=$p->query('SELECT `key` FROM `'.$table_prefix.'system_settings` WHERE `key`=\'flazer_forms_to\'')->fetchColumn();
if($exists)change('UPDATE `'.$table_prefix.'system_settings` SET value=\'sales@flazer.az\' WHERE `key`=\'flazer_forms_to\'');
else change('INSERT INTO `'.$table_prefix.'system_settings` (`key`,value,xtype,namespace,area) VALUES (\'flazer_forms_to\',\'sales@flazer.az\',\'textfield\',\'core\',\'mail\')');
file_put_contents($root.'/migrations/forms.sql','-- Enquiry forms. Requires core/components/flazerforms and assets/apps/forms-action.php, js/forms.js, css/forms.css. Backup '.basename($backup)."\n".implode("\n",$sql)."\n");
require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();echo "Forms installed. Backup $backup\n";
