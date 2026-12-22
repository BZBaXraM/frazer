<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=flazer_upgrade_modx3;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$prefix='gnvZDUzv5OSt_';$out=[];
foreach(['site_content','site_templates','site_htmlsnippets','site_snippets','site_plugins','site_plugin_events','site_tmplvars','localizator3_languages','localizator3_content','localizator3_tmplvar_contentvalues','localizator_languages','localizator_content','localizator_tmplvar_contentvalues','lexicon_entries','system_settings','transport_packages','menus','flazer_search3_documents','flazer_search3_terms'] as $table)$out[$table]=$p->query('SELECT * FROM '.$prefix.$table)->fetchAll();
file_put_contents($lab.'/audit/after-native-forms3.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
foreach(['site_templates'=>['templates','templatename','content'],'site_htmlsnippets'=>['chunks','name','snippet']] as $table=>[$directory,$name,$field]){@mkdir($lab.'/modx-elements/'.$directory,0770,true);foreach($out[$table] as $row)file_put_contents($lab.'/modx-elements/'.$directory.'/'.$row['id'].'-'.preg_replace('/[^a-zA-Z0-9_.-]/','_',$row[$name]).'.tpl',$row[$field]);}
echo "MODX 3 elements exported separately; root modx-elements unchanged.\n";



