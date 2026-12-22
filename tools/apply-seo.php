<?php
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$snapshot=[];foreach(['site_content','site_htmlsnippets','site_snippets','site_plugins','site_plugin_events','system_settings'] as $table)$snapshot[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
file_put_contents($root.'/audit/before-seo-'.date('Ymd-His').'.json',json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$sql=[];function seoChange($q){global $p,$sql;$p->exec($q);$sql[]=$q.';';}
function seoElement($table,$name,$field,$value){global $p,$table_prefix;$id=$p->query('SELECT id FROM `'.$table_prefix.$table.'` WHERE name='.$p->quote($name))->fetchColumn();
 if($id)seoChange('UPDATE `'.$table_prefix.$table.'` SET `'.$field.'`='.$p->quote($value).' WHERE id='.(int)$id);
 else seoChange('INSERT INTO `'.$table_prefix.$table.'` (name,`'.$field.'`) VALUES ('.$p->quote($name).','.$p->quote($value).')');
 return $id?:$p->lastInsertId();
}
$bootstrap="require_once MODX_CORE_PATH.'components/flazerseo/seo.class.php';\n\$seo=new FlazerSeo(\$modx);\n";
foreach(['FlazerSeoHead'=>'head()','FlazerSitemap'=>'sitemap()','FlazerRobots'=>'robots()','hreflang'=>'alternates($modx->resource)','sitemapLocales'=>'sitemapEntries()','getLanguages'=>"menu(\$tpl??'langList.tpl')"] as $name=>$call)seoElement('site_snippets',$name,'snippet',$bootstrap.'return $seo->'.$call.';');
$pluginId=seoElement('site_plugins','FlazerSeo','plugincode',$bootstrap."if(\$modx->event->name==='OnHandleRequest')\$seo->route();else \$seo->headers();");
foreach(['OnHandleRequest'=>-10000,'OnLoadWebDocument'=>9999,'OnWebPagePrerender'=>9999] as $event=>$priority)seoChange('INSERT INTO `'.$table_prefix.'site_plugin_events` (pluginid,event,priority) VALUES ('.(int)$pluginId.','.$p->quote($event).','.$priority.') ON DUPLICATE KEY UPDATE priority='.$priority);
seoChange('UPDATE `'.$table_prefix.'site_plugins` SET disabled=1 WHERE name=\'firstprihod\'');
foreach(['flazer_seo_base_url'=>'http://127.0.0.1:8080/','flazer_seo_indexing_enabled'=>'0'] as $key=>$value)seoChange('INSERT INTO `'.$table_prefix.'system_settings` (`key`,value,xtype,namespace,area) VALUES ('.$p->quote($key).','.$p->quote($value).',\'textfield\',\'core\',\'site\') ON DUPLICATE KEY UPDATE value=VALUES(value)');
$mapFile=MODX_CORE_PATH.'components/flazerseo/redirects.json';$map=is_file($mapFile)?json_decode(file_get_contents($mapFile),true):[];
$changes=[11=>['novosti/','Новости'],14=>['dogovory-na-postavku','Договоры на поставку'],15=>['zavershenie-stroitelstva-zavoda',null],30=>['qapaqli-qutu-fefco-471',null],31=>['qapaqli-qutu-fefco-427',null]];
foreach($changes as $id=>[$uri,$title]){$old=$p->query('SELECT uri FROM `'.$table_prefix.'site_content` WHERE id='.$id)->fetchColumn();if($old!==$uri)$map[trim($old,'/')]=$id;
 seoChange('UPDATE `'.$table_prefix.'site_content` SET alias='.$p->quote(trim($uri,'/')).',uri='.$p->quote($uri).($title!==null?',pagetitle='.$p->quote($title).',menutitle='.$p->quote($title):'').' WHERE id='.$id);
}
file_put_contents($mapFile,json_encode($map,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n");
foreach([3=>'FlazerRobots',4=>'FlazerSitemap'] as $id=>$name)seoChange('UPDATE `'.$table_prefix.'site_content` SET content='.$p->quote('[[!'.$name.']]').' WHERE id='.$id);
$head=$p->query('SELECT id,snippet FROM `'.$table_prefix.'site_htmlsnippets` WHERE name=\'_head.tpl\'')->fetch();$code=$head['snippet'];
$code=str_replace("{'!hreflang' | snippet : []}","{'!FlazerSeoHead' | snippet}",$code);
// Fenom escape modifier protects translated metadata containing quotes or markup.
$code=str_replace('{$_modx->resource.seotitle ?: $_modx->resource.pagetitle}','{($_modx->resource.seotitle ?: $_modx->resource.pagetitle) | escape}',$code);
$code=str_replace('{$_modx->resource.description}','{$_modx->resource.description | escape}',$code);
seoChange('UPDATE `'.$table_prefix.'site_htmlsnippets` SET snippet='.$p->quote($code).' WHERE id='.(int)$head['id']);
file_put_contents($root.'/migrations/seo.sql',"-- Apply after search.sql. Deploy flazerseo including redirects.json. Local settings must be changed on hosting.\n".implode("\n",$sql)."\n");
require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();echo "SEO installed; local indexing remains closed.\n";
