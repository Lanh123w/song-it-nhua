<?php
declare(strict_types=1);

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(404);
    exit;
}

header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require __DIR__ . '/../views/cups/phone.php';
    exit;
}

header('Content-Type: application/json; charset=utf-8');

function scannerReply(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function scannerField(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

$operation = scannerField('operation');
$owner = hash('sha256', session_id());
$desktop = SessionHelper::canOperateCounter()
    && !empty($_SESSION['csrf_token'])
    && hash_equals($_SESSION['csrf_token'], scannerField('csrf'));
session_abort();

if (!$desktop && !in_array($operation, ['pair', 'send', 'receipt'], true)) {
    scannerReply(['message' => 'Hãy đăng nhập lại tại quầy.'], 403);
}

$expired = ['message' => 'Kết nối đã hết hạn hoặc mã đã dùng. Hãy ghép nối lại.'];
try {
    if ($operation === 'open') {
        $channel = bin2hex(random_bytes(16));
        $secret = bin2hex(random_bytes(24));
        $statement = $pdo->prepare(
            'INSERT INTO cup_scanners (owner_hash, `channel`, secret_hash, expires)
             VALUES (?, ?, ?, UNIX_TIMESTAMP()+120)
             ON DUPLICATE KEY UPDATE `channel`=VALUES(`channel`), secret_hash=VALUES(secret_hash),
                expires=VALUES(expires), paired=0, scan_code=NULL, `revision`=0'
        );
        $statement->execute([$owner, $channel, hash('sha256', $secret)]);
        try {
            $pdo->exec('DELETE FROM cup_scanners WHERE expires <= UNIX_TIMESTAMP() LIMIT 100');
        } catch (PDOException $cleanupError) {
            error_log('Scanner cleanup SQLSTATE ' . $cleanupError->getCode());
        }
        scannerReply(compact('channel', 'secret'));
    }

    $channel = scannerField('channel');
    if (!preg_match('/^[a-f0-9]{32}$/D', $channel)) {
        scannerReply($expired, 400);
    }

    if ($operation === 'poll') {
        $statement = $pdo->prepare(
            'SELECT paired, `revision`, scan_code FROM cup_scanners
             WHERE `channel`=? AND owner_hash=? AND expires>UNIX_TIMESTAMP()'
        );
        $statement->execute([$channel, $owner]);
        $row = $statement->fetch();
        if (!$row) {
            scannerReply($expired, 410);
        }
        scannerReply($row);
    }

    if ($operation === 'ack') {
        $statement = $pdo->prepare(
            'UPDATE cup_scanners SET scan_code=NULL
             WHERE `channel`=? AND owner_hash=? AND `revision`=?'
        );
        $statement->execute([$channel, $owner, (int) scannerField('revision')]);
        scannerReply(['received' => true]);
    }

    if ($operation === 'close') {
        $statement = $pdo->prepare('DELETE FROM cup_scanners WHERE `channel`=? AND owner_hash=?');
        $statement->execute([$channel, $owner]);
        scannerReply(['closed' => true]);
    }

    $hash = hash('sha256', scannerField('secret'));
    if ($operation === 'pair') {
        $secret = bin2hex(random_bytes(24));
        $statement = $pdo->prepare(
            'UPDATE cup_scanners SET paired=1, secret_hash=?, expires=UNIX_TIMESTAMP()+3600
             WHERE `channel`=? AND secret_hash=? AND paired=0 AND expires>UNIX_TIMESTAMP()'
        );
        $statement->execute([hash('sha256', $secret), $channel, $hash]);
        if (!$statement->rowCount()) {
            scannerReply($expired, 410);
        }
        scannerReply(compact('secret'));
    }

    if ($operation === 'receipt') {
        $statement = $pdo->prepare(
            'SELECT scan_code IS NULL FROM cup_scanners
             WHERE `channel`=? AND secret_hash=? AND paired=1 AND expires>UNIX_TIMESTAMP()'
        );
        $statement->execute([$channel, $hash]);
        $received = $statement->fetchColumn();
        if ($received === false) {
            scannerReply($expired, 410);
        }
        scannerReply(['received' => (bool) $received]);
    }

    $code = scannerField('code');
    if ($operation === 'send' && preg_match('/^[A-F0-9]{12}$/D', $code)) {
        $statement = $pdo->prepare(
            'UPDATE cup_scanners SET scan_code=?, `revision`=`revision`+1
             WHERE `channel`=? AND secret_hash=? AND paired=1 AND expires>UNIX_TIMESTAMP()'
        );
        $statement->execute([$code, $channel, $hash]);
        if (!$statement->rowCount()) {
            scannerReply($expired, 410);
        }
        scannerReply(['sent' => true]);
    }
    scannerReply(['message' => 'Mã không hợp lệ.'], 400);
} catch (PDOException $error) {
    error_log(sprintf('Cup scanner %s SQLSTATE %s driver %d', $operation, $error->getCode(), $error->errorInfo[1] ?? 0));
    scannerReply(['message' => 'Quầy tạm thời mất kết nối. Vui lòng thử lại.'], 503);
}
