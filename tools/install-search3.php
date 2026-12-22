<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$audit=$root.'/upgrade-lab/modx3/audit/';$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=flazer_upgrade_modx3;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$prefix='gnvZDUzv5OSt_';$sql=[];
if($p->query('SELECT DATABASE()')->fetchColumn()!=='flazer_upgrade_modx3')throw new RuntimeException('Wrong database');
$snapshot=[];foreach(['site_plugins','site_plugin_events','system_settings','menus'] as $table)$snapshot[$table]=$p->query('SELECT * FROM '.$prefix.$table)->fetchAll();
if(is_file($audit.'before-search3-elements.json'))throw new RuntimeException('Search3 was already installed; refusing to overwrite the checkpoint');
foreach($p->query("SHOW TABLES LIKE '%mse%'")->fetchAll(PDO::FETCH_COLUMN) as $table)$snapshot['legacy_index'][$table]=$p->query('SELECT * FROM `'.$table.'`')->fetchAll();
file_put_contents($audit.'before-search3-elements.json',json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
function search3Change($q){global $p,$sql;$p->exec($q);$sql[]=$q.';';}
$plugin= <<<'PHP'
require_once MODX_CORE_PATH.'components/flazersearch/index.class.php';
$index=new FlazerSearchIndex($modx);$event=$modx->event->name;
try {
    if(in_array($event,['OnSaveLocalizatorLanguage','OnRemoveLocalizatorLanguage'],true)){$index->synchronize();return;}
    $record=$object??$localizatorContent??null;
    if(in_array($event,['OnSaveLocalization','OnRemoveLocalization'],true)){
        if($record&&$id=(int)$record->get('resource_id'))$index->resource($id);
        return;
    }
    if(isset($resource)&&is_object($resource)){
        $index->resource((int)$resource->get('id'));
        foreach((array)($children??[]) as $child){if(is_scalar($child)&&ctype_digit((string)$child))$index->resource((int)$child);}
        $index->purgeMissing();return;
    }
    $ids=$ids??$resources??[];
    if(is_string($ids))$ids=explode(',',$ids);
    foreach((array)$ids as $id){if(is_scalar($id)&&ctype_digit((string)$id))$index->resource((int)$id);}
    $index->purgeMissing();
} catch(Throwable $error) {
    $modx->log(modX::LOG_LEVEL_ERROR,'[FlazerSearch3] Incremental indexing failed: '.$event.' '.get_class($error));
}
PHP;
$pluginId=(int)$p->query("SELECT id FROM {$prefix}site_plugins WHERE name='FlazerSearchIndex'")->fetchColumn();if(!$pluginId)throw new RuntimeException('Expected the existing search integration');
search3Change("UPDATE {$prefix}site_plugins SET plugincode=".$p->quote($plugin).",disabled=0 WHERE id=$pluginId");
search3Change("DELETE FROM {$prefix}site_plugin_events WHERE pluginid=$pluginId");
foreach(['OnDocFormSave','OnSaveLocalization','OnRemoveLocalization','OnDocPublished','OnDocUnPublished','OnResourceDelete','OnResourceUndelete','OnEmptyTrash','OnSaveLocalizatorLanguage','OnRemoveLocalizatorLanguage'] as $event){
 if(!$p->query('SELECT name FROM '.$prefix.'system_eventnames WHERE name='.$p->quote($event))->fetchColumn())search3Change('INSERT INTO '.$prefix.'system_eventnames (name,service,groupname) VALUES ('.$p->quote($event).',6,\'FlazerSearch3\')');
 search3Change('INSERT INTO '.$prefix.'site_plugin_events (pluginid,event,priority) VALUES ('.$pluginId.','.$p->quote($event).',10000)');
}
search3Change("UPDATE {$prefix}site_plugins SET disabled=1 WHERE LOWER(name) IN ('msearch2','msearchelocalizator')");
// Keep the legacy menu row as an archive, outside the visible manager menu tree.
search3Change("UPDATE {$prefix}menus SET parent='flazer_search3_legacy_archive' WHERE namespace='msearch2'");
search3Change("INSERT INTO {$prefix}system_settings (`key`,value,xtype,namespace,area) VALUES ('flazer_search_engine','snowball4-v1','textfield','core','site') ON DUPLICATE KEY UPDATE value=VALUES(value)");
file_put_contents($audit.'search3-migration.sql',implode("\n",$sql)."\n");
require $root.'/upgrade-lab/modx3/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');require MODX_CORE_PATH.'components/flazersearch/index.class.php';$index=new FlazerSearchIndex($m);$stats=$index->rebuild();$m->cacheManager->refresh();file_put_contents($audit.'search3-index-stats.json',json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
