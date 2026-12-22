<?php
$root=dirname(__DIR__);require $root.'/local-site/config.core.php';require MODX_CORE_PATH.'config/config.inc.php';
$p=new PDO($database_dsn,$database_user,$database_password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$snapshot=[];foreach(['site_templates','site_htmlsnippets','lexicon_entries'] as $table)$snapshot[$table]=$p->query('SELECT * FROM `'.$table_prefix.$table.'`')->fetchAll();
$backup=$root.'/audit/before-mobile-'.date('Ymd-His').'.json';file_put_contents($backup,json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$sql=[];function mobileChange($s){global $p,$sql;$p->exec($s);$sql[]=$s.';';}
$labels=[
 'loc_menu'=>['en'=>'Open menu','ru'=>'Открыть меню','az'=>'Menyunu aç','tr'=>'Menüyü aç'],
 'loc_menu_close'=>['en'=>'Close menu','ru'=>'Закрыть меню','az'=>'Menyunu bağla','tr'=>'Menüyü kapat'],
 'loc_language'=>['en'=>'Choose language','ru'=>'Выбрать язык','az'=>'Dil seçin','tr'=>'Dil seçin'],
 'loc_navigation'=>['en'=>'Site navigation','ru'=>'Навигация по сайту','az'=>'Sayt naviqasiyası','tr'=>'Site gezintisi']
];
foreach($labels as $name=>$languages)foreach($languages as $lang=>$value){
 $where='name='.$p->quote($name).' AND language='.$p->quote($lang).' AND namespace=\'localizator\' AND topic=\'site\'';
 $id=$p->query('SELECT id FROM `'.$table_prefix.'lexicon_entries` WHERE '.$where)->fetchColumn();
 if($id)mobileChange('UPDATE `'.$table_prefix.'lexicon_entries` SET value='.$p->quote($value).' WHERE id='.(int)$id);
 else mobileChange('INSERT INTO `'.$table_prefix.'lexicon_entries` (name,language,namespace,topic,value) VALUES ('.$p->quote($name).','.$p->quote($lang).',\'localizator\',\'site\','.$p->quote($value).')');
}
$header=$p->query('SELECT id,snippet FROM `'.$table_prefix.'site_htmlsnippets` WHERE name=\'_header.tpl\'')->fetch();$code=$header['snippet'];
if(strpos($code,'id="site-menu"')===false){
 $code=preg_replace('~<div class="scrolled-menu">(.*?)</div>~s',"<button type=\"button\" class=\"scrolled-menu\" aria-controls=\"site-menu\" aria-expanded=\"false\" aria-label=\"{'loc_menu' | lexicon}\">$1</button>",$code);
 $code=preg_replace('~<div class="sidebar-toogler">.*?</div>\s*~s','',$code);
 $code=str_replace('<header class="header">',"<header class=\"header\" id=\"site-menu\" tabindex=\"-1\" aria-label=\"{'loc_navigation' | lexicon}\">",$code);
 $code=preg_replace('~<div class="header-close">(.*?)</div>~s',"<button type=\"button\" class=\"header-close\" aria-label=\"{'loc_menu_close' | lexicon}\">$1</button>",$code);
 $code=preg_replace('~<span class="header-lng__span">(.*?)</span>~s',"<button type=\"button\" class=\"header-lng__span\" aria-controls=\"site-languages\" aria-expanded=\"false\" aria-label=\"{'loc_language' | lexicon}\">$1</button>",$code);
 $code=str_replace('<ul class="header-lng__ul">','<ul class="header-lng__ul" id="site-languages">',$code);
}
mobileChange('UPDATE `'.$table_prefix.'site_htmlsnippets` SET snippet='.$p->quote($code).' WHERE id='.(int)$header['id']);
$head=$p->query('SELECT id,snippet FROM `'.$table_prefix.'site_htmlsnippets` WHERE name=\'_head.tpl\'')->fetch();
if(strpos($head['snippet'],'css/responsive.css')===false)$head['snippet'].="\n<link rel=\"stylesheet\" href=\"assets/apps/css/responsive.css?v=20261215\">\n";
mobileChange('UPDATE `'.$table_prefix.'site_htmlsnippets` SET snippet='.$p->quote($head['snippet']).' WHERE id='.(int)$head['id']);
$template=$p->query('SELECT content FROM `'.$table_prefix.'site_templates` WHERE id=1')->fetchColumn();
$template=str_replace('aria-labelledby="exampleModalLabel"','aria-labelledby="callback-title"',$template);
$template=str_replace("src='assets/apps/js/scripts.js'","src='assets/apps/js/scripts.js?v=20261215-mobile'",$template);
mobileChange('UPDATE `'.$table_prefix.'site_templates` SET content='.$p->quote($template).' WHERE id=1');
file_put_contents($root.'/migrations/mobile.sql',"-- Mobile UI migration; apply after forms.sql. Requires responsive.css, scripts.js, forms.css, forms.js, flazerforms/view.php.\n".implode("\n",$sql)."\n");
require MODX_CORE_PATH.'model/modx/modx.class.php';$m=new modX();$m->initialize('mgr');$m->cacheManager->refresh();echo "Mobile changes applied. Backup $backup\n";
