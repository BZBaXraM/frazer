<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);$lab=$root.'/upgrade-lab/modx3';require $lab.'/site/config.core.php';require MODX_CORE_PATH.'model/modx/modx.class.php';
$m=new modX();$m->initialize('mgr');if($m->getOption('dbname',$m->config,$m->getOption('dbase'))!=='flazer_upgrade_modx3')throw new RuntimeException('Lab only');
$checks=[];$marker='qa_release3_'.bin2hex(random_bytes(5));$created=[];$oldCwd=getcwd();chdir(MODX_BASE_PATH);
function imageCheck($ok,$name){global $checks;$checks[]=['case'=>$name,'passed'=>(bool)$ok];if(!$ok)throw new RuntimeException($name);}
set_error_handler(static function($level,$message,$file,$line){if(error_reporting()&$level)throw new ErrorException($message,0,$level,$file,$line);return false;});
try{
 $im=imagecreatetruecolor(320,160);imagealphablending($im,false);imagesavealpha($im,true);$alpha=imagecolorallocatealpha($im,255,255,255,127);imagefill($im,0,0,$alpha);$red=imagecolorallocate($im,220,20,20);imagefilledrectangle($im,80,0,239,159,$red);
 foreach(['png','jpg'] as $ext){$input='assets/uploads/'.$marker.'.'.$ext;$created[]=MODX_BASE_PATH.$input;if($ext==='png')imagepng($im,$input);else imagejpeg($im,$input,90);
  foreach([['w=81&h=53&zc=1&f=png',81,53,'image/png'],['w=80&f=jpeg',80,40,'image/jpeg'],['w=300&h=300&zc=1',300,300,$ext==='png'?'image/png':'image/jpeg']] as [$options,$w,$h,$mime]){
   $url=$m->runSnippet('phpthumbon',['input'=>$input,'options'=>$options]);$file=MODX_BASE_PATH.ltrim(parse_url($url,PHP_URL_PATH),'/');$created[]=$file;$size=is_file($file)?getimagesize($file):false;
   if(!$size||$size[0]!==$w||$size[1]!==$h||$size['mime']!==$mime)echo json_encode(['url'=>$url,'size'=>$size]).PHP_EOL;
   imageCheck($size&&$size[0]===$w&&$size[1]===$h&&$size['mime']===$mime,$ext.' fresh '.$options);
   $hash=hash_file('sha256',$file);$mtime=filemtime($file);$again=$m->runSnippet('phpthumbon',['input'=>$input,'options'=>$options]);imageCheck($again===$url&&hash_file('sha256',$file)===$hash&&filemtime($file)===$mtime,$ext.' cache hit '.$options);
   $c=curl_init('http://127.0.0.1:8082/'.ltrim(parse_url($url,PHP_URL_PATH),'/'));curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);$body=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);unset($c);imageCheck($status===200&&hash('sha256',$body)===$hash,$ext.' thumbnail HTTP '.$options);
   if($ext==='png'&&$w===81){$thumb=imagecreatefrompng($file);$pixel=imagecolorsforindex($thumb,imagecolorat($thumb,40,26));imageCheck($pixel['red']>180&&$pixel['green']<60,'Crop contains source pixels, not fallback image');}
  }
 }
 $alias=\MODX\Revolution\modResource::filterPathSegment($m,'Проверка упаковки Əlaqə ŞEKERLEME');imageCheck($alias!==''&&!preg_match('/[\s\/\\\\]/u',$alias),'Transliteration/path filter accepts multilingual title');
 $thumb=new \MODX\Revolution\modPhpThumb($m);imageCheck($thumb instanceof \MODX\Revolution\modPhpThumb,'Native MODX 3 thumbnail class');
 file_put_contents($lab.'/audit/release3-images-tests.json',json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));echo count($checks)." fresh image checks passed.\n";
}finally{
 restore_error_handler();chdir($oldCwd);foreach(array_unique($created) as $file){$real=realpath($file);if($real&&str_starts_with(str_replace('\\','/',$real),rtrim(str_replace('\\','/',realpath(MODX_ASSETS_PATH)),'/').'/')&&str_contains(str_replace('\\','/',$file),$marker))unlink($file);}
}

