<?php
$root=dirname(__DIR__).'/upgrade-lab/releases/modx3-rc2/public_html';$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if(preg_match('~^/(core|setup|audit|tools|_qa)(/|$)|(^|/)\.|^/(config\.core|info)\.php$~',$path)||preg_match('~^/assets/uploads/.*\.(php[0-9]?|phtml|phar)$~i',$path)){http_response_code(403);exit;}
if($path!=='/'&&is_file($root.$path))return false;
if(str_starts_with($path,'/manager')){require $root.'/manager/index.php';return;}
$_REQUEST['q']=$_GET['q']=ltrim($path,'/');require $root.'/index.php';

