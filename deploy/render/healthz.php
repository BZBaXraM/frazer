<?php
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
try {
    new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_NAME'),
        getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
    echo "ok\n";
} catch (Throwable $e) {
    http_response_code(503);
    echo "database unavailable\n";
}
