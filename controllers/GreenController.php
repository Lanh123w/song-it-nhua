<?php
declare(strict_types=1);

final class GreenController
{
    public const CAMPUSES = [
        'saigon' => 'Sai Gon Campus',
        'thuduc' => 'Thu Duc Campus',
        'hitech' => 'Hitech Park Campus',
    ];
    public const WARDS = [
        'Thạnh Mỹ Tây', 'Bình Thạnh', 'Gia Định', 'Bình Lợi Trung', 'Bình Quới',
        'Thủ Đức', 'Tăng Nhơn Phú', 'Long Bình', 'Phước Long', 'Linh Xuân',
        'Hiệp Bình', 'Thủ Thiêm', 'An Khánh', 'Khu vực khác',
    ];
    public const DAYS = [1 => 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'];
    public const SLOTS = ['Sáng', 'Chiều', 'Tối'];
    private const URL = 'index.php?action=green';

    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public static function slots(array $shifts, DateTimeImmutable $day): array
    {
        $slots = [];
        foreach (self::SLOTS as $i => $name) {
            if (in_array($day->format('N') . '-' . $i, $shifts, true)) {
                $slots[] = $name;
            }
        }
        return $slots;
    }

    public static function mailReady(): bool
    {
        return getenv('GREEN_FROM') && getenv('RESEND_API_KEY') && getenv('CRON_SECRET');
    }

    public function handle(): void
    {
        header('Cache-Control: private, no-store');
        $id = (int) (SessionHelper::user()['id'] ?? 0);
        if (!$id && (isset($_GET['signin']) || $_SERVER['REQUEST_METHOD'] === 'POST')) {
            $_SESSION['redirect_after_login'] = self::URL;
            header('Location: index.php?action=login', true, 303);
            exit;
        }

        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $schedule = $id ? $this->query(
            'SELECT campus, ward, email, shifts FROM green_schedules WHERE account_id = ?', [$id]
        )->fetch() : false;
        $editing = !$schedule || isset($_GET['edit']);
        $form = $schedule ?: ['campus' => '', 'ward' => '', 'email' => ''];
        $shifts = $schedule ? json_decode($schedule['shifts'], true) : [];
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $field = static fn($key) => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $field('csrf_token'))) {
                http_response_code(419);
                exit;
            }
            $operation = $field('operation');
            if ($operation === 'save') {
                $editing = true;
                $form = ['campus' => $field('campus'), 'ward' => $field('ward'), 'email' => $field('email')];
                $shifts = array_values(array_unique(array_filter(
                    (array) ($_POST['shifts'] ?? []),
                    static fn($value) => is_string($value) && preg_match('/^[1-7]-[0-2]$/D', $value)
                )));
                if (!isset(self::CAMPUSES[$form['campus']]) || !in_array($form['ward'], self::WARDS, true)) {
                    $error = 'Hãy chọn cơ sở và khu vực ở trọ.';
                } elseif (strlen($form['email']) > 254 || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                    $error = 'Hãy nhập email hợp lệ.';
                } elseif (!$shifts) {
                    $error = 'Chọn ít nhất một ca học trong tuần.';
                } elseif ($field('consent') !== '1') {
                    $error = 'Bạn cần đồng ý lưu thông tin trước khi lưu lịch.';
                } else {
                    $this->query(
                        'INSERT INTO green_schedules (account_id, campus, ward, email, shifts, consent_at)
                         VALUES (?, ?, ?, ?, ?, NOW())
                         ON DUPLICATE KEY UPDATE campus=VALUES(campus), ward=VALUES(ward),
                            email=VALUES(email), shifts=VALUES(shifts), consent_at=NOW()',
                        [$id, $form['campus'], $form['ward'], $form['email'], json_encode($shifts)]
                    );
                    $this->done('Đã lưu lịch học của bạn.');
                }
            } elseif ($operation === 'remove') {
                $this->query('DELETE FROM green_schedules WHERE account_id=?', [$id]);
                $this->done('Đã xóa lịch học và email nhận thẻ.');
            } elseif ($schedule && $operation === 'checkin' && in_array($field('brought'), ['0', '1'], true)) {
                $this->query(
                    'INSERT INTO green_checkins (account_id, study_day, brought_cup) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE brought_cup=VALUES(brought_cup)',
                    [$id, $today->format('Y-m-d'), $field('brought')]
                );
                $this->done('Đã cập nhật ghi nhận hôm nay.');
            } else {
                $this->done('Lịch đã thay đổi. Hãy xem lại thông tin.');
            }
        }

        if (!$editing) {
            for ($offset = 1; $offset <= 7; $offset++) {
                $day = $today->modify("+$offset day");
                $slots = self::slots($shifts, $day);
                if ($slots) break;
            }
            $stats = $this->query(
                'SELECT MAX(CASE WHEN study_day = ? THEN brought_cup END) AS answer,
                        SUM(brought_cup) AS carried FROM green_checkins
                 WHERE account_id = ? AND study_day BETWEEN ? AND ?',
                [$today->format('Y-m-d'), $id, $today->modify('monday this week')->format('Y-m-d'), $today->format('Y-m-d')]
            )->fetch();
            $product = $this->db->query(
                "SELECT id, name, price, image FROM products WHERE stock > 0
                 AND (name LIKE '%ống hút%' OR name LIKE '%bình nước%' OR name LIKE '%ly %' OR name LIKE '%cốc%')
                 ORDER BY CASE WHEN name LIKE '%ống hút%tre%' THEN 0 ELSE 1 END, price, id LIMIT 1"
            )->fetch();
        }
        $pageTitle = 'Lịch Xanh';
        require __DIR__ . '/../views/green.php';
    }

    private function done(string $message): never
    {
        $_SESSION['flash'] = ['type' => 'success', 'text' => $message];
        header('Location: ' . self::URL, true, 303);
        exit;
    }
}