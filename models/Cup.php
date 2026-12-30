<?php
declare(strict_types=1);

final class Cup
{
    public const PLACES = [1 => 'Căn tin HUTECH', 2 => 'Quán gần trường'];
    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public function inventory(): array
    {
        return $this->query('SELECT * FROM eco_cups ORDER BY code')->fetchAll();
    }

    public function loans(int $user, bool $staff): array
    {
        return $staff
            ? $this->query('SELECT * FROM eco_loans WHERE issued IS NOT NULL AND returned IS NULL ORDER BY issued')->fetchAll()
            : $this->query('SELECT * FROM eco_loans WHERE member=? ORDER BY id DESC LIMIT 20', [$user])->fetchAll();
    }

    public function loanHistory(int $limit = 50): array
    {
        $limit = max(1, min($limit, 100));
        return $this->query(
            "SELECT * FROM eco_loans ORDER BY id DESC LIMIT $limit"
        )->fetchAll();
    }

    public function borrowerForToken(string $token, int $station, string $operation): ?array
    {
        if ($operation === 'issue') {
            return $this->query(
                "SELECT a.fullname, a.student_id, a.phone
                 FROM eco_loans l
                 JOIN account a ON a.id = l.member
                 WHERE l.token = ? AND l.origin = ? AND l.issued IS NULL AND l.returned IS NULL
                 LIMIT 1",
                [$token, $station]
            )->fetch() ?: null;
        }

        if ($operation === 'return') {
            return $this->query(
                "SELECT a.fullname, a.student_id, a.phone
                 FROM eco_loans l
                 JOIN account a ON a.id = l.member
                 WHERE l.token = ? AND l.issued IS NOT NULL AND l.returned IS NULL
                 LIMIT 1",
                [$token]
            )->fetch() ?: null;
        }

        return null;
    }

    public function rewards(int $user): array
    {
        return $this->query('SELECT * FROM eco_rewards WHERE member=? ORDER BY redeemed IS NULL DESC, earned DESC LIMIT 20', [$user])->fetchAll();
    }

    public function total(int $user): int
    {
        return (int)$this->query('SELECT COUNT(*) FROM eco_loans WHERE member=? AND returned IS NOT NULL', [$user])->fetchColumn();
    }

    public function submit(int $user, string $op, int $station, string $token, string $cup, int $version, string $borrowerName = '', string $studentId = '', string $borrowerPhone = ''): string
    {
        if (!isset(self::PLACES[$station])) throw new DomainException('Hãy chọn quầy.');
        $this->db->beginTransaction();
        try {
            $role = $this->query('SELECT role FROM account WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$user])->fetchColumn();
            if ($role === 'user' && in_array($op, ['borrow','cancel','reset-token'], true)) {
                $result = $this->request($user, $op, $station, $token);
            } elseif (in_array($role, ['admin', 'staff'], true)) {
                $result = $this->counter($user, $op, $station, $token, $cup, $version, $borrowerName, $studentId, $borrowerPhone);
            } else {
                throw new DomainException('Tài khoản không có quyền thực hiện thao tác này.');
            }
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function request(int $user, string $op, int $station, string $token): string
    {
        if ($op === 'reset-token') {
            $loan = $this->query(
                'SELECT id FROM eco_loans WHERE member=? AND token=? AND returned IS NULL FOR UPDATE',
                [$user, $token]
            )->fetch();
            if (!$loan) throw new DomainException('Chỉ có thể cấp lại mã cho yêu cầu đang chờ nhận cốc.');

            $newToken = strtoupper(bin2hex(random_bytes(6)));
            $this->query('UPDATE eco_loans SET token=? WHERE id=?', [$newToken, $loan['id']]);
            return 'Đã cấp mã mượn mới. Mã cũ không còn sử dụng được.';
        }
        if ($op === 'cancel') {
            $st = $this->query('DELETE FROM eco_loans WHERE member=? AND token=? AND issued IS NULL', [$user,$token]);
            if (!$st->rowCount()) throw new DomainException('Không thể hủy lượt này.');
            return 'Đã hủy yêu cầu mượn cốc.';
        }
        if ($this->query('SELECT id FROM eco_loans WHERE member=? AND returned IS NULL FOR UPDATE', [$user])->fetchColumn()) {
            throw new DomainException('Bạn đã có một lượt mượn chưa hoàn tất.');
        }
        if (!$this->query("SELECT code FROM eco_cups WHERE station=? AND state='clean' LIMIT 1", [$station])->fetchColumn()) {
            throw new DomainException('Quầy đã hết cốc sạch. Hãy chọn quầy khác.');
        }
        $this->query('INSERT INTO eco_loans(member,origin,token) VALUES(?,?,?)', [$user,$station,strtoupper(bin2hex(random_bytes(6)))]);
        return 'Đã tạo mã. Đưa mã này cho nhân viên khi nhận cốc.';
    }

    private function counter(int $staff, string $op, int $station, string $token, string $cup, int $version, string $borrowerName, string $studentId, string $borrowerPhone): string
    {
        if ($op === 'redeem') {
            $st = $this->query('UPDATE eco_rewards SET redeemed=NOW(),station=?,redeemed_by=? WHERE token=? AND redeemed IS NULL', [$station,$staff,$token]);
            if (!$st->rowCount()) throw new DomainException('Mã ưu đãi không đúng hoặc đã dùng.');
            return 'Đã dùng mã. Trừ 5.000đ trên hóa đơn đồ uống tại quầy này.';
        }
        if ($op === 'clean') {
            $st = $this->query("UPDATE eco_cups SET state='clean',version=version+1 WHERE code=? AND station=? AND state='washing' AND version=?", [$cup,$station,$version]);
            if (!$st->rowCount()) throw new DomainException('Trạng thái cốc đã thay đổi.');
            return "Cốc $cup đã sẵn sàng cho lượt mượn tiếp theo.";
        }
        $loan = $this->query(
            'SELECT l.*, a.fullname AS profile_fullname, a.student_id AS profile_student_id, a.phone AS profile_phone
             FROM eco_loans l
             JOIN account a ON a.id = l.member
             WHERE l.token=? AND l.returned IS NULL
             FOR UPDATE',
            [$token]
        )->fetch();
        if (!$loan) throw new DomainException('Mã mượn không đúng hoặc lượt này đã kết thúc.');
        if ($op === 'issue' && !$loan['issued'] && (int)$loan['origin'] === $station) {
            $borrowerName = trim($borrowerName) ?: trim((string) $loan['profile_fullname']);
            $studentId = strtoupper(trim($studentId) ?: trim((string) ($loan['profile_student_id'] ?? '')));
            $borrowerPhone = trim($borrowerPhone) ?: trim((string) ($loan['profile_phone'] ?? ''));
            if ($borrowerName === '' || mb_strlen($borrowerName) > 120) {
                throw new DomainException('Nhập họ tên người mượn (tối đa 120 ký tự).');
            }
            if ($studentId === '' || mb_strlen($studentId) > 40) {
                throw new DomainException('Nhập MSSV hợp lệ (tối đa 40 ký tự).');
            }
            if (!preg_match('/^\\d{10}$/', $borrowerPhone)) {
                throw new DomainException('Số điện thoại người mượn phải gồm đúng 10 chữ số.');
            }
            $this->query(
                "UPDATE account
                 SET fullname=IF(fullname IS NULL OR TRIM(fullname)='',?,fullname),
                     student_id=IF(student_id IS NULL OR TRIM(student_id)='',?,student_id),
                     phone=IF(phone IS NULL OR TRIM(phone)='',?,phone)
                 WHERE id=?",
                [$borrowerName, $studentId, $borrowerPhone, $loan['member']]
            );
            $st = $this->query("UPDATE eco_cups SET state='out',version=version+1 WHERE code=? AND station=? AND state='clean'", [$cup,$station]);
            if (!$st->rowCount()) throw new DomainException('Chọn cốc sạch tại đúng quầy mượn.');
            $this->query('UPDATE eco_loans SET issued=NOW(),issued_by=?,cup=?,borrower_name=?,student_id=?,borrower_phone=? WHERE id=?', [$staff,$cup,$borrowerName,$studentId,$borrowerPhone,$loan['id']]);
            return "Đã giao cốc $cup.";
        }
        if ($op !== 'return' || !$loan['issued'] || $loan['cup'] !== $cup) {
            throw new DomainException('Kiểm tra lại mã cốc, quầy và trạng thái lượt mượn.');
        }
        $st = $this->query("UPDATE eco_cups SET state='washing',station=?,version=version+1 WHERE code=? AND state='out'", [$station,$cup]);
        if (!$st->rowCount()) throw new DomainException('Cốc này không ở trạng thái đang mượn.');
        $this->query('UPDATE eco_loans SET returned=NOW(),destination=?,returned_by=? WHERE id=?', [$station,$staff,$loan['id']]);
        // Each completed loan represents one point. The locked loan makes repeats harmless.
        if ($this->total($loan['member']) % 5 === 0) {
            $this->query('INSERT INTO eco_rewards(member,token) VALUES(?,?)', [$loan['member'],strtoupper(bin2hex(random_bytes(6)))]);
            return "Đã nhận $cup. Đủ 5 điểm, sinh viên nhận mã giảm 5.000đ.";
        }
        return "Đã nhận $cup và cộng 1 điểm. Đặt cốc vào khay chờ rửa.";
    }
}
