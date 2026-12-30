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
