<?php
$p=new PDO('mysql:host=127.0.0.1;port=3307;dbname=cd46448_devberry;charset=utf8mb4','root','');
$p->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
$out=[]; foreach(['site_content','site_templates','site_htmlsnippets','site_snippets','site_tmplvars','site_tmplvar_templates','site_tmplvar_contentvalues','localizator_content','localizator_tmplvar_contentvalues','lexicon_entries','localizator_languages'] as $table) $out[$table]=$p->query('SELECT * FROM gnvZDUzv5OSt_'.$table)->fetchAll();
file_put_contents($argv[1] ?? __DIR__.'/../audit/source.json',json_encode($out,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
foreach(['site_templates'=>['templates','templatename','content'],'site_htmlsnippets'=>['chunks','name','snippet']] as $table=>$spec) { @mkdir(__DIR__.'/../modx-elements/'.$spec[0],0777,true); foreach($out[$table] as $row) file_put_contents(__DIR__.'/../modx-elements/'.$spec[0].'/'.$row['id'].'-'.preg_replace('/[^a-zA-Z0-9_.-]/','_',$row[$spec[1]]).'.tpl',$row[$spec[2]]); }
echo "Exported\n";
