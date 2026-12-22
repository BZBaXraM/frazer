<?php
define('MODX_API_MODE',true);
require dirname(__DIR__,2).'/index.php';
require_once MODX_CORE_PATH.'components/flazerforms/forms.class.php';
$service=new FlazerForms($modx);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode($service->submit($_POST),JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
@session_write_close();
