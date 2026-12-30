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
             WHERE username = ? AND deleted_at IS NULL'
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
             WHERE id = ? AND deleted_at IS NULL'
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

    public const ROLES = [
        'user' => 'Sinh viên',
        'staff' => 'Nhân viên',
        'admin' => 'Quản trị viên',
    ];

    public function directory(string $search, string $role, int $page): array
    {
        $where = 'deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (username LIKE ? OR fullname LIKE ? OR student_id LIKE ?)';
            $params = array_fill(0, 3, '%' . $search . '%');
        }
        if (isset(self::ROLES[$role])) {
            $where .= ' AND role = ?';
            $params[] = $role;
        }

        $count = $this->db->prepare("SELECT COUNT(*) FROM account WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 12));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * 12;
        $list = $this->db->prepare(
            "SELECT id, username, fullname, role, student_id
             FROM account WHERE $where ORDER BY id DESC LIMIT 12 OFFSET $offset"
        );
        $list->execute($params);
        $rows = $list->fetchAll();
        return compact('rows', 'total', 'page', 'pages');
    }

    public function manage(int $actor, int $target, string $expected, string $change): string
    {
        if ($actor === $target || $target < 1) {
            throw new DomainException('Không thể thay đổi tài khoản đang sử dụng.');
        }
        if (!isset(self::ROLES[$change]) && $change !== 'delete') {
            throw new DomainException('Thao tác không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare(
                'SELECT id, role FROM account WHERE id IN (?, ?) AND deleted_at IS NULL
                 ORDER BY id FOR UPDATE'
            );
            $lock->execute([$actor, $target]);
            $roles = $lock->fetchAll(PDO::FETCH_KEY_PAIR);
            if (($roles[$actor] ?? null) !== 'admin' || ($roles[$target] ?? null) !== $expected) {
                throw new DomainException('Quyền đã thay đổi. Hãy kiểm tra lại danh sách.');
            }
            if ($expected === $change) {
                throw new DomainException('Hãy chọn vai trò mới.');
            }

            $loan = $this->db->prepare(
                'SELECT id FROM eco_loans WHERE member = ? AND returned IS NULL LIMIT 1 FOR UPDATE'
            );
            $loan->execute([$target]);
            if ($loan->fetchColumn()) {
                throw new DomainException('Hãy hoàn tất lượt mượn hoặc hủy yêu cầu đang chờ trước khi thay đổi tài khoản.');
            }

            if ($change === 'delete') {
                $this->db->prepare('DELETE FROM green_schedules WHERE account_id = ?')->execute([$target]);
                $this->db->prepare('DELETE FROM green_checkins WHERE account_id = ?')->execute([$target]);
                $this->db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$target]);
                $statement = $this->db->prepare(
                    "UPDATE account SET deleted_at = NOW(), username = ?, password = '',
                        fullname = 'Tài khoản đã xóa', student_id = NULL, phone = NULL, role = 'user'
                     WHERE id = ?"
                );
                $statement->execute(['deleted:' . $target, $target]);
                $message = 'Đã xóa tài khoản và giữ lịch sử giao dịch.';
            } else {
                $this->db->prepare('UPDATE account SET role = ? WHERE id = ?')->execute([$change, $target]);
                $message = 'Đã đổi quyền thành ' . self::ROLES[$change] . '.';
            }
            $this->db->commit();
            return $message;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
