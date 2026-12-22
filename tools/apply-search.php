<?php
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$snapshot=[];foreach(['site_templates','site_htmlsnippets','site_snippets','site_plugins','site_plugin_events','system_eventnames','system_settings'] as $table)$snapshot[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
file_put_contents($root.'/audit/before-search-'.date('Ymd-His').'.json',json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$sql=[];function searchChange($q){global $p,$sql;$p->exec($q);$sql[]=$q.';';}
function searchElement($table,$name,$field,$value){global $p,$table_prefix;$id=$p->query('SELECT id FROM `'.$table_prefix.$table.'` WHERE name='.$p->quote($name))->fetchColumn();
 if($id)searchChange('UPDATE `'.$table_prefix.$table.'` SET `'.$field.'`='.$p->quote($value).' WHERE id='.(int)$id);
 else searchChange('INSERT INTO `'.$table_prefix.$table.'` (name,`'.$field.'`) VALUES ('.$p->quote($name).','.$p->quote($value).')');
 return $id?:$p->lastInsertId();
}
$render=<<<'PHP'
require_once MODX_CORE_PATH.'components/flazersearch/search.class.php';
$search=new FlazerSearch($modx);return $search->render();
PHP;
$form=<<<'PHP'
require_once MODX_CORE_PATH.'components/flazersearch/search.class.php';
$search=new FlazerSearch($modx);return $search->form(!empty($header));
PHP;
$plugin=<<<'PHP'
require_once MODX_CORE_PATH.'components/flazersearch/search.class.php';
$search=new FlazerSearch($modx);
if($modx->event->name==='mse2OnBeforeSearchIndex'){
    $search->prepareIndex($resource,$mSearch2);return;
}
// Localizator persists its translated TVs before firing these events.
$record=$object??$localizatorContent??null;
if($record&&$id=(int)$record->get('resource_id')){
    $response=$modx->runProcessor('mgr/index/update',['id'=>$id],['processors_path'=>MODX_CORE_PATH.'components/msearch2/processors/']);
    if($response->isError())$modx->log(modX::LOG_LEVEL_ERROR,'[FlazerSearch] Translation reindex failed: '.$id);
}
PHP;
searchElement('site_snippets','FlazerSearch','snippet',$render);searchElement('site_snippets','FlazerSearchForm','snippet',$form);
$pluginId=searchElement('site_plugins','FlazerSearchIndex','plugincode',$plugin);
foreach(['mse2OnBeforeSearchIndex','OnSaveLocalization','OnRemoveLocalization'] as $event){
 if(!$p->query('SELECT name FROM `'.$table_prefix.'system_eventnames` WHERE name='.$p->quote($event))->fetchColumn())searchChange('INSERT INTO `'.$table_prefix.'system_eventnames` (name,service,groupname) VALUES ('.$p->quote($event).',6,\'FlazerSearch\')');
 searchChange('INSERT INTO `'.$table_prefix.'site_plugin_events` (pluginid,event,priority) VALUES ('.(int)$pluginId.','.$p->quote($event).',9999) ON DUPLICATE KEY UPDATE priority=9999');
}
searchChange('UPDATE `'.$table_prefix.'system_settings` SET value=\'1\' WHERE `key`=\'mse2_index_all\'');
$template=<<<'TPL'
{extends 'template:1'}
{block 'content'}
<div class="main"><div class="container"><div class="row"><div class="col-md-12">
{include '_crumbs.tpl'}
<h1 class="page-h1">{$_modx->resource.longtitle ?: $_modx->resource.pagetitle}</h1>
{'!FlazerSearch' | snippet}
</div></div></div></div>
{/block}
TPL;
searchChange('UPDATE `'.$table_prefix.'site_templates` SET content='.$p->quote($template).' WHERE id=12');
$header=$p->query('SELECT id,snippet FROM `'.$table_prefix.'site_htmlsnippets` WHERE name=\'_header.tpl\'')->fetch();
$code=preg_replace('~\[\[!mSearchForm\?.*?\]\]~s',"{'!FlazerSearchForm' | snippet : ['header'=>1]}",$header['snippet']);
searchChange('UPDATE `'.$table_prefix.'site_htmlsnippets` SET snippet='.$p->quote($code).' WHERE id='.(int)$header['id']);
$head=$p->query('SELECT id,snippet FROM `'.$table_prefix.'site_htmlsnippets` WHERE name=\'_head.tpl\'')->fetch();
if(strpos($head['snippet'],'css/search.css')===false)$head['snippet'].="\n<link rel=\"stylesheet\" href=\"assets/apps/css/search.css?v=20261215\">\n";
searchChange('UPDATE `'.$table_prefix.'site_htmlsnippets` SET snippet='.$p->quote($head['snippet']).' WHERE id='.(int)$head['id']);
file_put_contents($root.'/migrations/search.sql',"-- Apply after mobile.sql and deploy core/components/flazersearch plus assets/apps/css/search.css. Rebuild index afterwards.\n".implode("\n",$sql)."\n");
require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();echo "Search installed. Rebuild required.\n";
