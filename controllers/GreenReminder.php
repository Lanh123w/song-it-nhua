<?php
declare(strict_types=1);

if (!isset($pdo) || !($pdo instanceof PDO) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/GreenController.php';
header('Cache-Control: no-store');
if (!GreenController::mailReady()) {
    http_response_code(204);
    exit;
}
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!hash_equals('Bearer ' . getenv('CRON_SECRET'), $authorization)) {
    http_response_code(403);
    exit;
}

$tomorrow = new DateTimeImmutable('tomorrow', new DateTimeZone('Asia/Ho_Chi_Minh'));
$date = $tomorrow->format('Y-m-d');
$pending = $pdo->prepare(
    'SELECT s.* FROM green_schedules s JOIN account a ON a.id = s.account_id
     WHERE a.deleted_at IS NULL AND (s.last_sent IS NULL OR s.last_sent < ?)'
);
$pending->execute([$date]);
$mark = $pdo->prepare('UPDATE green_schedules SET last_sent = ? WHERE account_id = ? AND email = ?');
$sent = 0;
$failed = 0;
foreach ($pending as $schedule) {
    $slots = GreenController::slots(json_decode($schedule['shifts'], true), $tomorrow);
    if (!$slots) continue;

    $campus = GreenController::CAMPUSES[$schedule['campus']];
    $message = [
        'from' => getenv('GREEN_FROM'),
        'to' => [$schedule['email']],
        'subject' => 'Thẻ xanh ' . $tomorrow->format('d/m') . ' · Nhớ mang ly nhé!',
        'text' => "Ngày mai bạn học tại $campus · " . implode(' + ', $slots)
            . "\nHãy đặt ly sạch và bình nước cạnh ba lô tối nay. Nếu quên, bạn có thể mượn cốc tại quầy."
            . "\n\nXem thẻ, sửa lịch hoặc ngừng nhận email tại https://song-it-nhua.vercel.app/index.php?action=green",
    ];
    $key = 'green-' . $schedule['account_id'] . '-' . $date;
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => [
            'Authorization: Bearer ' . getenv('RESEND_API_KEY'),
            'Content-Type: application/json',
            'User-Agent: SongItNhua/1.0',
            'Idempotency-Key: ' . $key,
        ],
        'content' => json_encode($message, JSON_UNESCAPED_UNICODE),
        'follow_location' => 0,
        'timeout' => 8,
    ]]);
    $response = @file_get_contents('https://api.resend.com/emails', false, $context);
    if ($response && isset(json_decode($response, true)['id'])) {
        $mark->execute([$date, $schedule['account_id'], $schedule['email']]);
        $sent++;
    } else {
        $failed++;
    }
    usleep(550000);
}
header('Content-Type: application/json');
http_response_code($failed ? 502 : 200);
echo json_encode(compact('sent', 'failed'));