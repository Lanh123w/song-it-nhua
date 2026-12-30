<?php
class SessionHelper
{
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function isAdmin(): bool
    {
        return self::getRole() === 'admin';
    }

    public static function canOperateCounter(): bool
    {
        return in_array(self::getRole(), ['staff', 'admin'], true);
    }

    public static function refreshAccess(PDO $db): void
    {
        if (!self::isLoggedIn()) {
            return;
        }

        $query = $db->prepare('SELECT role FROM account WHERE id = ? AND deleted_at IS NULL');
        $query->execute([self::user()['id']]);
        if ($query->fetchColumn() !== self::getRole()) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Quyền truy cập đã thay đổi. Vui lòng đăng nhập lại.',
            ];
        }
    }

    public static function getRole(): string
    {
        return $_SESSION['user']['role'] ?? 'guest';
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function login(array $user): void
    {
        unset($_SESSION['csrf_token']);
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'fullname' => (string) $user['fullname'],
            'student_id' => (string) ($user['student_id'] ?? ''),
            'phone' => (string) ($user['phone'] ?? ''),
            'role' => (string) $user['role'],
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['csrf_token'], $_SESSION['cart'], $_SESSION['cart_db_user_id']);
        session_regenerate_id(true);
    }
}
