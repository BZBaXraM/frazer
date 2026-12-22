<?php
// Applies the reviewed payload to local-site only. Keeps previous rows in a snapshot.
$root=dirname(__DIR__);
require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$payload=json_decode(file_get_contents($root.'/migrations/localizations.json'),true,512,JSON_THROW_ON_ERROR);
$tables=['localizator_content','localizator_tmplvar_contentvalues','lexicon_entries','site_templates'];$snapshot=[];
foreach($tables as $table)$snapshot[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
$backup=$root.'/audit/before-localization-'.date('Ymd-His').'.json';
if(file_put_contents($backup,json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE))===false)throw new RuntimeException('Cannot save backup');
$sql=[];
function executeChange($query){global $p,$sql;$p->exec($query);$sql[]=$query.';';}
function saveTranslation($name,$where,$values){global $p,$table_prefix;
 $conditions=[];foreach($where as $k=>$v)$conditions[]='`'.$k.'`='.$p->quote($v);
 $table='`'.$table_prefix.$name.'`';
 $ids=$p->query('SELECT id FROM '.$table.' WHERE '.implode(' AND ',$conditions))->fetchAll(PDO::FETCH_COLUMN);
 if(count($ids)>1)throw new RuntimeException('Ambiguous translation: '.$name.' '.json_encode($where));
 if($ids){$values=array_merge($values,['key'=>$where['key']??null]);if($name==='lexicon_entries')unset($values['key']);$set=[];foreach($values as $k=>$v)$set[]='`'.$k.'`='.$p->quote($v);executeChange('UPDATE '.$table.' SET '.implode(',',$set).' WHERE id='.(int)$ids[0]);}
 else {$values=array_merge($where,$values);executeChange('INSERT INTO '.$table.' (`'.implode('`,`',array_keys($values)).'`) VALUES ('.implode(',',array_map([$p,'quote'],array_values($values))).')');}
}
// Validate duplicate canonical rows for all target languages before applying any change.
foreach($payload['languages'] as $lang=>$data){
 if(!in_array($lang,['ru','az','tr'],true))throw new RuntimeException('Unexpected language');
 foreach(['localizator_content'=>['resource_id'],'localizator_tmplvar_contentvalues'=>['contentid','tmplvarid']] as $table=>$group){
  $cols=implode(',',array_map(function($s){return '`'.$s.'`';},$group));
  if($p->query('SELECT '.$cols.' FROM `'.$table_prefix.$table.'` WHERE LOWER(`key`)='.$p->quote($lang).' GROUP BY '.$cols.' HAVING COUNT(*)>1')->fetch())throw new RuntimeException('Duplicate '.$table.' '.$lang);
 }
}
foreach($payload['languages'] as $lang=>$data){
 foreach($data['pages'] as $id=>$values)saveTranslation('localizator_content',['resource_id'=>(string)$id,'key'=>$lang],$values);
 foreach($data['tvs'] as $tv)saveTranslation('localizator_tmplvar_contentvalues',['contentid'=>$tv['contentid'],'tmplvarid'=>$tv['tmplvarid'],'key'=>$lang],['value'=>$tv['value']]);
 foreach($data['lexicon'] as $name=>$value)saveTranslation('lexicon_entries',['name'=>$name,'language'=>$lang,'namespace'=>'localizator','topic'=>'site'],['value'=>$value]);
}
// One shared interface label was hard-coded in English; move it into the lexicon.
saveTranslation('lexicon_entries',['name'=>'loc_close','language'=>'en','namespace'=>'localizator','topic'=>'site'],['value'=>'Close']);
$template=$p->query('SELECT content FROM `'.$table_prefix.'site_templates` WHERE id=1')->fetchColumn();
$localizedLabel="aria-label=\"{'loc_close' | lexicon}\"";
if(strpos($template,'aria-label="Close"')!==false){
 $template=str_replace('aria-label="Close"',$localizedLabel,$template);
 executeChange('UPDATE `'.$table_prefix.'site_templates` SET content='.$p->quote($template).' WHERE id=1');
} elseif(strpos($template,$localizedLabel)===false)throw new RuntimeException('Modal close label template changed; review required');
file_put_contents($root.'/migrations/localizations.sql','-- RU/AZ/TR localization. Source: English reference. Prefix '.$table_prefix.'. Backup '.basename($backup)."\n".implode("\n",$sql)."\n");
require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();
echo "Applied RU/AZ/TR. Backup: $backup\n";
