<?php
class User
{
    public function __construct(private PDO $db)
    {
    }

    public function findByUsername(string $username): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, username, fullname, student_id, phone, password, role
             FROM `account`
             WHERE username = ?'
        );
        $statement->execute([$username]);

        return $statement->fetch() ?: null;
    }

    public function create(string $username, string $fullname, string $password, ?string $studentId = null, ?string $phone = null): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO `account` (username, fullname, student_id, phone, password, role)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $username,
            $fullname,
            $studentId,
            $phone,
            password_hash($password, PASSWORD_DEFAULT),
            'user',
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, username, fullname, student_id, phone
             FROM `account`
             WHERE id = ?'
        );
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public function updateProfile(int $id, string $fullname, string $studentId, string $phone): void
    {
        $statement = $this->db->prepare(
            'UPDATE `account`
             SET fullname = ?, student_id = ?, phone = ?
             WHERE id = ?'
        );
        $statement->execute([$fullname, $studentId, $phone, $id]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $statement = $this->db->prepare(
            'UPDATE `account` SET password = ? WHERE id = ?'
        );
        $statement->execute([$passwordHash, $id]);
    }
}
