<?php
require __DIR__.'/config/database.php';
$q=$pdo->prepare('SELECT mime,content FROM web_images WHERE filename=?');
$q->execute([basename(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH))]);
$image=$q->fetch();
if (!$image) {http_response_code(404);exit;}
header('Content-Type: '.$image['mime']);
header('Cache-Control: public, max-age=31536000, immutable');
echo $image['content'];
