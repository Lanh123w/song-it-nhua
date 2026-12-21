<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_PORT'), getenv('DB_NAME'));
    $pdo = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_SSL_CA => getenv('DB_CA') ?: '/etc/ssl/certs/ca-certificates.crt',
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+07:00'",
    ]);
} catch (PDOException $e) {
    error_log('TiDB connection error '.$e->getCode());
    http_response_code(503);
    exit('Tạm thời chưa kết nối được cơ sở dữ liệu.');
}
