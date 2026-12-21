<?php
class User
{
    public function __construct(private PDO $db)
    {
    }

    public function findByUsername(string $username): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, username, fullname, password, role
             FROM `account`
             WHERE username = ?'
        );
        $statement->execute([$username]);

        return $statement->fetch() ?: null;
    }

    public function create(string $username, string $fullname, string $password): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO `account` (username, fullname, password, role)
             VALUES (?, ?, ?, ?)'
        );
        $statement->execute([
            $username,
            $fullname,
            password_hash($password, PASSWORD_DEFAULT),
            'user',
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $statement = $this->db->prepare(
            'UPDATE `account` SET password = ? WHERE id = ?'
        );
        $statement->execute([$passwordHash, $id]);
    }
}
