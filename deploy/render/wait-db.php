<?php
// Ждёт, пока база поднимется и закончит импорт дампа (при первом деплое — до нескольких минут).
$dsn = 'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4';
$deadline = time() + 600;
$last = '';
while (time() < $deadline) {
    try {
        $db = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        // Во время импорта сервер не слушает сеть, поэтому соединение = импорт закончен. Проверяем, что он не оборвался.
        $db->query('SELECT 1 FROM gnvzduzv5ost_workspaces LIMIT 1');
        echo "Database is ready.\n";
        exit(0);
    } catch (PDOException $e) {
        if ($e->getMessage() !== $last) {
            $last = $e->getMessage();
            fwrite(STDERR, "Waiting for database: $last\n");
        }
        sleep(3);
    }
}
fwrite(STDERR, "Database is not ready after 10 minutes. See DEPLOY_RENDER.md, «Если что-то пошло не так».\n");
exit(1);
