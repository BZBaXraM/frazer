<?php
// One-time migration restricted to the already isolated MODX 3 database.
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$report=$root.'/upgrade-lab/modx3/audit/localizator3-migration.json';if(is_file($report))throw new RuntimeException('Migration already applied; refusing to overwrite subsequent edits');
$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=flazer_upgrade_modx3;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='flazer_upgrade_modx3')throw new RuntimeException('Wrong database');$prefix='gnvZDUzv5OSt_';$langs="('az','en','ru','tr')";$stats=[];$sql=[];
function loc3Change($q){global $p,$sql;$p->exec($q);$sql[]=$q.';';}
function loc3Setting($key,$value){global $p,$prefix;loc3Change('INSERT INTO '.$prefix.'system_settings (`key`,value,xtype,namespace,area) VALUES ('.$p->quote($key).','.$p->quote($value).',\'textfield\',\'core\',\'site\') ON DUPLICATE KEY UPDATE value=VALUES(value)');}
$p->beginTransaction();
try{
 foreach(['languages','content','tmplvar_contentvalues'] as $suffix){$from=$prefix.'localizator_'.$suffix;$to=$prefix.'localizator3_'.$suffix;if((int)$p->query('SELECT COUNT(*) FROM '.$to)->fetchColumn()!==0)throw new RuntimeException('Target is not empty: '.$to);
  $sourceFields=$p->query('SHOW COLUMNS FROM '.$from)->fetchAll(PDO::FETCH_COLUMN);$targetFields=$p->query('SHOW COLUMNS FROM '.$to)->fetchAll(PDO::FETCH_COLUMN);$fields=array_values(array_intersect($sourceFields,$targetFields));$missing=array_diff($sourceFields,$fields);if($missing)throw new RuntimeException('Unmapped columns: '.implode(',',$missing));$columns='`'.implode('`,`',$fields).'`';
  loc3Change('INSERT INTO '.$to.' ('.$columns.') SELECT '.$columns.' FROM '.$from.' WHERE `key` IN '.$langs);
  $stats[$suffix]=$p->query('SELECT `key`,COUNT(*) AS records FROM '.$to.' GROUP BY `key` ORDER BY `key`')->fetchAll();
 }
 loc3Change('UPDATE '.$prefix.'localizator3_languages SET `rank`=CASE `key` WHEN \'az\' THEN 0 WHEN \'en\' THEN 1 WHEN \'ru\' THEN 2 WHEN \'tr\' THEN 3 END');
 // Preserve flags and enable any TV that already has a translated value.
 loc3Change('UPDATE '.$prefix.'site_tmplvars SET localizator3_enabled=localizator_enabled');
 loc3Change('UPDATE '.$prefix.'site_tmplvars tv JOIN (SELECT DISTINCT tmplvarid FROM '.$prefix.'localizator3_tmplvar_contentvalues) t ON t.tmplvarid=tv.id SET tv.localizator3_enabled=1');
 // The new plugin loads its own site lexicon namespace.
 $lex=$p->query('SELECT * FROM '.$prefix.'lexicon_entries WHERE namespace=\'localizator\' AND topic=\'site\' AND language IN '.$langs)->fetchAll();
 foreach($lex as $row){$where='name='.$p->quote($row['name']).' AND language='.$p->quote($row['language']).' AND namespace=\'localizator3\' AND topic=\'site\'';if($p->query('SELECT COUNT(*) FROM '.$prefix.'lexicon_entries WHERE '.$where)->fetchColumn())throw new RuntimeException('Target lexicon entry already exists: '.$row['name']);
  loc3Change('INSERT INTO '.$prefix.'lexicon_entries (name,language,namespace,topic,value) VALUES ('.$p->quote($row['name']).','.$p->quote($row['language']).',\'localizator3\',\'site\','.$p->quote($row['value']).')');
 }
 $stats['lexicon_entries']=count($lex);
 foreach(['localizator3_default_language'=>'az','localizator3_auto_detect_language'=>'0','localizator3_request_language_param'=>'','localizator3_default_from_resource'=>'0','localizator3_404_if_no_localization'=>'0','localizator3_default_translator'=>'SimpleCopy','pdotools_fetch_class'=>'ModxPro\\PdoTools\\FetchLocalizator','pdoFetch.class'=>'ModxPro\\PdoTools\\FetchLocalizator'] as $key=>$value)loc3Setting($key,$value);
 loc3Change('UPDATE '.$prefix.'site_plugins SET disabled=1 WHERE name IN (\'localizator\',\'msearchelocalizator\',\'firstprihod\')');
 loc3Change('UPDATE '.$prefix.'site_plugins SET disabled=0 WHERE name=\'localizator3\'');
 foreach(['site_templates'=>'content','site_htmlsnippets'=>'snippet'] as $table=>$field)foreach($p->query('SELECT id,'.$field.' FROM '.$prefix.$table)->fetchAll() as $row){$new=str_replace('localizator_content','localizator3_content',$row[$field]);$new=preg_replace("/'(!?)Localizator'/i","'$1getLocalizedResources'",$new);if($new!==$row[$field])loc3Change('UPDATE '.$prefix.$table.' SET '.$field.'='.$p->quote($new).' WHERE id='.(int)$row['id']);}
 // Retain legacy snippet names as forwarding/adapted wrappers, never load the old service.
 loc3Change('UPDATE '.$prefix.'site_snippets SET snippet='.$p->quote('return $modx->runSnippet(\'getLocalizedResources\',$scriptProperties);').' WHERE name=\'Localizator\'');
 foreach(['getLocales','get_location'] as $name){$code=$p->query('SELECT snippet FROM '.$prefix.'site_snippets WHERE name='.$p->quote($name))->fetchColumn();$code=str_replace("\$modx->getService('localizator')","\$modx->getService('localizator3','localizator',MODX_CORE_PATH.'components/localizator3/model/localizator3/')",$code);$code=str_replace("'localizatorLanguage'","\\localizator3\\localizatorLanguage::class",$code);loc3Change('UPDATE '.$prefix.'site_snippets SET snippet='.$p->quote($code).' WHERE name='.$p->quote($name));}
 $p->commit();
}catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
file_put_contents($root.'/upgrade-lab/modx3/audit/localizator3-migration.sql',"-- Isolated MODX 3 database only. Deploy adapted files before refreshing the cache.\n".implode("\n",$sql)."\n");
file_put_contents($report,json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
