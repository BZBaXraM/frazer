<?php
// Retired endpoint: do not bootstrap MODX or load the legacy package.
http_response_code(410);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode(['success'=>false,'message'=>'This endpoint has been retired. Refresh the page.','data'=>new stdClass()]);
