<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$audit=$root.'/upgrade-lab/modx3/audit/';require $root.'/upgrade-lab/modx3/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('web');require MODX_CORE_PATH.'components/flazersearch/index.class.php';$engine=new FlazerSearchEngine($m);$index=new FlazerSearchIndex($m);$checks=[];
function search3Check($ok,$name,$detail=''){global $checks;$checks[]=['case'=>$name,'passed'=>(bool)$ok,'detail'=>$ok?'':$detail];if(!$ok)throw new RuntimeException($name.' '.$detail);}
function normalizeSearch3Rows($rows){$out=[];foreach($rows as $row){unset($row['updated_at']);foreach($row as &$value)if($value!==null)$value=(string)$value;unset($value);ksort($row);$out[]=json_encode($row,JSON_UNESCAPED_UNICODE);}sort($out);return $out;}
try{
 $before=json_decode(file_get_contents($audit.'before-search3-elements.json'),true);foreach($before['legacy_index'] as $table=>$rows){$now=$engine->execute('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);search3Check(normalizeSearch3Rows($rows)===normalizeSearch3Rows($now),'Legacy table unchanged '.$table);}
 search3Check($m->getCount(\MODX\Revolution\modPlugin::class,['name'=>'mSearch2','disabled'=>0])===0,'Legacy plugin disabled');
 $plugin=$m->getObject(\MODX\Revolution\modPlugin::class,['name'=>'FlazerSearchIndex']);search3Check($plugin&&!$plugin->disabled&&strpos($plugin->plugincode,'components/msearch2/')===false,'Native search event handler active');
 $documents=$engine->execute('SELECT * FROM `'.$engine->documents.'`')->fetchAll(PDO::FETCH_ASSOC);$terms=$engine->execute('SELECT * FROM `'.$engine->terms.'`')->fetchAll(PDO::FETCH_ASSOC);search3Check(count($documents)===88,'88 indexed language variants');
 $service=new FlazerSearch($m);foreach($documents as $doc){$r=$m->getObject(\MODX\Revolution\modResource::class,(int)$doc['resource']);$live=$r?$service->document($r,$doc['language']):null;search3Check($live&&$live['title']===$doc['title']&&$live['text']===$doc['body'],'Index/live content '.$doc['language'].' #'.$doc['resource']);search3Check($live&&$doc['content_hash']===hash('sha256',FlazerSearchEngine::VERSION.json_encode($live,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)),'Content profile checksum '.$doc['language'].' #'.$doc['resource']);}
 foreach(['az','en','ru','tr'] as $lang)search3Check(count(array_filter($documents,static fn($r)=>$r['language']===$lang))===22,'22 resources '.$lang);
 search3Check((int)$engine->execute('SELECT COUNT(*) FROM `'.$engine->terms.'` t LEFT JOIN `'.$engine->documents.'` d ON d.resource=t.resource AND d.language=t.language WHERE d.resource IS NULL')->fetchColumn()===0,'No orphan terms');
 search3Check(!class_exists('mSearch2',false)&&!class_exists('phpMorphy',false),'No legacy engine or dictionary runtime loaded');
 $stats=$index->rebuild();$afterDocs=$engine->execute('SELECT * FROM `'.$engine->documents.'`')->fetchAll(PDO::FETCH_ASSOC);$afterTerms=$engine->execute('SELECT * FROM `'.$engine->terms.'`')->fetchAll(PDO::FETCH_ASSOC);
 search3Check(normalizeSearch3Rows($documents)===normalizeSearch3Rows($afterDocs),'Rebuild preserves document set and contents');search3Check(normalizeSearch3Rows($terms)===normalizeSearch3Rows($afterTerms),'Rebuild preserves token index');
 search3Check((int)$engine->execute('SELECT COUNT(*) FROM `'.$engine->documents.$stats['previous_suffix'].'`')->fetchColumn()===88,'Previous index generation preserved');
 file_put_contents($audit.'search3-index-stats.json',json_encode($stats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}finally{file_put_contents($audit.'search3-integrity-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));}
echo count($checks)." search integrity checks passed\n";
