<?php
// Apply only to the explicitly configured local copy. Original backup is untouched.
$root=dirname(__DIR__);
require $root.'/local-site/config.core.php';
require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$data=json_decode(file_get_contents($root.'/migrations/english-reference.json'),true);
$tables=['localizator_content','localizator_tmplvar_contentvalues','lexicon_entries','site_templates','site_plugins'];
$snapshot=[];foreach($tables as $table)$snapshot[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
$backup=$root.'/audit/before-english-'.date('Ymd-His').'.json';
file_put_contents($backup,json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
$sql=[];
function runSql($s){global $p,$sql;$p->exec($s);$sql[]=$s.';';}
function upsert($table,$where,$values){global $p,$table_prefix;
 $filter=[];foreach($where as $k=>$v)$filter[]='`'.$k.'`='.$p->quote($v);
 $table='`'.$table_prefix.$table.'`';
 $id=$p->query('SELECT id FROM '.$table.' WHERE '.implode(' AND ',$filter).' LIMIT 1')->fetchColumn();
 $set=[];foreach($values as $k=>$v)$set[]='`'.$k.'`='.$p->quote($v);
 if($id)runSql('UPDATE '.$table.' SET '.implode(',',$set).' WHERE id='.(int)$id);
 else { $values=array_merge($where,$values);runSql('INSERT INTO '.$table.' (`'.implode('`,`',array_keys($values)).'`) VALUES ('.implode(',',array_map([$p,'quote'],array_values($values))).')'); }
}
// Case-only variants are safe to normalize. Named-language duplicates stay in the audit.
runSql("UPDATE `{$table_prefix}localizator_content` SET `key`='en' WHERE BINARY `key`='EN'");
foreach($data['pages'] as $id=>$values)upsert('localizator_content',['resource_id'=>(string)$id,'key'=>'en'],array_merge(['active'=>'1'],$values));
foreach($data['tvs'] as $tv)upsert('localizator_tmplvar_contentvalues',['contentid'=>$tv['contentid'],'tmplvarid'=>$tv['tmplvarid'],'key'=>'en'],['value'=>$tv['value']]);
foreach($data['lexicon'] as $name=>$value)upsert('lexicon_entries',['name'=>$name,'language'=>'en','namespace'=>'localizator','topic'=>'site'],['value'=>$value]);
foreach(glob($root.'/modx-elements/templates/*.tpl') as $file){$id=(int)basename($file);runSql('UPDATE `'.$table_prefix.'site_templates` SET content='.$p->quote(file_get_contents($file)).' WHERE id='.$id);}
// Respect an explicit language URL before performing first-visit geolocation.
$plugin=$p->query("SELECT id,plugincode FROM `{$table_prefix}site_plugins` WHERE name='firstprihod'")->fetch();
if($plugin && strpos($plugin['plugincode'],'Explicit language selection')===false){
 $needle="\t\t\t\$localizator = \$modx->getService('localizator');";
 $guard="// Explicit language selection takes priority over geolocation.\n            if (preg_match('~^/(en|ru|tr|az)(?:/|$)~i', parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH), \$selected)) {\n                \$_SESSION['country'] = strtolower(\$selected[1]);\n                break;\n            }\n";
 if(strpos($plugin['plugincode'],$needle)===false)throw new RuntimeException('Geolocation plugin changed; manual review required');
 runSql('UPDATE `'.$table_prefix.'site_plugins` SET plugincode='.$p->quote(str_replace($needle,$guard.$needle,$plugin['plugincode'])).' WHERE id='.(int)$plugin['id']);
}
file_put_contents($root.'/migrations/english-reference.sql',"-- Local English reference changes. Prefix: {$table_prefix}. Backup: ".basename($backup)."\n".implode("\n",$sql)."\n");
require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();
echo "Applied. Backup: $backup\n";
