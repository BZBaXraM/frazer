<?php
if(PHP_SAPI!=='cli')exit(1);$root=dirname(__DIR__);foreach(['flazer_upgrade_lab'=>'upgrade-lab/audit','flazer_upgrade_modx3'=>'upgrade-lab/modx3/audit'] as $db=>$report){
 $p=new PDO('mysql:host=127.0.0.1;port=3307;dbname='.$db.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$table='gnvZDUzv5OSt_site_htmlsnippets';$old=$p->query("SELECT snippet FROM $table WHERE name='_header.tpl'")->fetchColumn();file_put_contents($root.'/'.$report.'/header-before-compatibility.tpl',$old);
 $new=str_replace('class="imglang {$active}" src="assets/apps/img/flags/flag_{$_modx->config.cultureKey}.png"','class="imglang" src="assets/apps/img/flags/flag_{$_modx->config.cultureKey}.png"',$old);$s=$p->prepare("UPDATE $table SET snippet=? WHERE name='_header.tpl'");$s->execute([$new]);echo "$db: current language flag no longer references an undefined variable.\n";
}
