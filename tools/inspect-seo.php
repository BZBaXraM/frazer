<?php
require __DIR__.'/../local-site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');
foreach($m->getCollection('modResource') as $r)echo json_encode(['id'=>$r->id,'title'=>$r->pagetitle,'alias'=>$r->alias,'uri'=>$r->uri,'uri_override'=>$r->uri_override,'parent'=>$r->parent,'published'=>$r->published,'class'=>$r->class_key,'content'=>in_array((int)$r->id,[3,4,5])?$r->content:''],JSON_UNESCAPED_UNICODE).PHP_EOL;
foreach($m->getCollection('modSystemSetting',['key:IN'=>['site_url','site_start','error_page','friendly_urls','friendly_alias_urls','use_alias_path','server_protocol','site_status','base_url','http_host','localizator_default_language','friendly_urls_strict']]) as $r)echo $r->key.'='.$r->value.PHP_EOL;
foreach($m->getCollection('modSnippet',['name:IN'=>['hreflang','sitemapLocales','getLanguages']]) as $r)echo 'SNIPPET '.$r->name.PHP_EOL.$r->snippet.PHP_EOL;
foreach($m->getCollection('modPlugin',['disabled'=>0]) as $r)if(preg_match('/Redirect|404|PageNotFound|HandleRequest/',$r->plugincode))echo 'PLUGIN '.$r->name.PHP_EOL.$r->plugincode.PHP_EOL;
