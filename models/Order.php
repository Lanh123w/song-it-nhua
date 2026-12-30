<?php
class Order
{
    public static function statusFlow(): array
    {
        return [
            'pending' => 'Chờ shop xác nhận',
            'confirmed' => 'Shop đã xác nhận',
            'preparing' => 'Shop đang chuẩn bị hàng',
            'shipped' => 'Đã bàn giao cho đơn vị vận chuyển',
            'shipping' => 'Đang vận chuyển',
            'out_for_delivery' => 'Đang giao hàng',
            'delivered' => 'Giao hàng thành công',
            'completed' => 'Đơn hàng hoàn tất',
        ];
    }

    public static function statusLabels(): array
    {
        return self::statusFlow() + ['cancelled' => 'Đã hủy'];
    }

    public static function nextStatuses(string $status): array
    {
        $transitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['preparing', 'cancelled'],
            'preparing' => ['shipped', 'cancelled'],
            'shipped' => ['shipping'],
            'shipping' => ['out_for_delivery'],
            'out_for_delivery' => ['delivered'],
            'delivered' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];

        return $transitions[$status] ?? [];
    }

    private static function recoverStatus(string $status, array $history): string
    {
        if (array_key_exists($status, self::statusLabels())) {
            return $status;
        }

        foreach (array_reverse($history) as $entry) {
            if (array_key_exists($entry['status'], self::statusLabels())) {
                return $entry['status'];
            }
        }

        return $status;
    }

    private function executeStatusWrite(
        PDOStatement $statement,
        array $parameters,
        string $errorMessage
    ): void {
        try {
            $statement->execute($parameters);
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1265) {
                throw new DomainException($errorMessage, 0, $exception);
            }

            throw $exception;
        }
    }

    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db
            ->query(
                "SELECT o.*,
                        CASE WHEN o.status = 'cancelled' THEN 0
                             ELSE COALESCE(c.earned, 0) END AS commission
                 FROM orders o
                 LEFT JOIN (
                     SELECT order_id, SUM(ROUND(subtotal * commission_rate / 100, 0)) AS earned
                     FROM order_details
                     GROUP BY order_id
                 ) c ON c.order_id = o.id
                 ORDER BY o.created_at DESC, o.id DESC"
            )
            ->fetchAll();
    }

    public function forAccount(int $accountId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM orders WHERE account_id = ? ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([$accountId]);

        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM orders WHERE id = ?');
        $statement->execute([$id]);
        $order = $statement->fetch();

        if (!$order) {
            return null;
        }

        $details = $this->db->prepare(
            'SELECT d.*, ROUND(d.subtotal * d.commission_rate / 100, 0) AS commission
             FROM order_details d
             WHERE d.order_id = ?
             ORDER BY d.id'
        );
        $details->execute([$id]);
        $order['items'] = $details->fetchAll();

        $history = $this->db->prepare(
            'SELECT status, created_at
             FROM order_status_history
             WHERE order_id = ?
             ORDER BY created_at, id'
        );
        $history->execute([$id]);
        $order['status_history'] = $history->fetchAll();
        $storedStatus = $order['status'];
        $order['status'] = self::recoverStatus($storedStatus, $order['status_history']);
        $validHistory = array_values(array_filter(
            $order['status_history'],
            static fn (array $entry): bool => array_key_exists(
                $entry['status'],
                self::statusLabels()
            )
        ));
        $order['status_needs_repair'] = $order['status'] !== $storedStatus
            || count($validHistory) !== count($order['status_history']);
        $order['status_history'] = $validHistory;

        return $order;
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!array_key_exists($status, self::statusLabels())) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $orderQuery = $this->db->prepare(
                'SELECT status FROM orders WHERE id = ? FOR UPDATE'
            );
            $orderQuery->execute([$id]);
            $order = $orderQuery->fetch();

            if (!$order) {
                $this->db->rollBack();
                return false;
            }

            $storedStatus = $order['status'];
            $statusNeedsRepair = !array_key_exists($storedStatus, self::statusLabels());
            $previous = $storedStatus;
            if ($statusNeedsRepair) {
                $historyQuery = $this->db->prepare(
                    'SELECT status
                     FROM order_status_history
                     WHERE order_id = ?
                     ORDER BY created_at, id'
                );
                $historyQuery->execute([$id]);
                $previous = self::recoverStatus($previous, $historyQuery->fetchAll());
                if (!array_key_exists($previous, self::statusLabels())) {
                    $this->db->rollBack();
                    throw new DomainException(
                        'Không xác định được trạng thái hiện tại của đơn hàng. Hãy chạy upgrade_order_status.sql để sửa dữ liệu trạng thái.'
                    );
                }
            }

            if ($previous === $status && !$statusNeedsRepair) {
                $this->db->rollBack();
                return true;
            }

            if ($previous === $status && $statusNeedsRepair) {
                $repair = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $this->executeStatusWrite(
                    $repair,
                    [$status, $id],
                    'Cơ sở dữ liệu chưa hỗ trợ trạng thái này. Hãy chạy upgrade_order_status.sql rồi thử lại.'
                );
                $verify = $this->db->prepare('SELECT status FROM orders WHERE id = ?');
                $verify->execute([$id]);
                if ($verify->fetchColumn() !== $status) {
                    throw new DomainException(
                        'Cơ sở dữ liệu chưa hỗ trợ trạng thái này. Hãy chạy upgrade_order_status.sql rồi thử lại.'
                    );
                }
                $this->db->commit();
                return true;
            }

            if (!in_array($status, self::nextStatuses($previous), true)) {
                $this->db->rollBack();
                throw new DomainException(
                    'Hãy cập nhật trạng thái theo đúng thứ tự xử lý của đơn hàng.'
                );
            }

            $itemsQuery = $this->db->prepare(
                'SELECT product_id, quantity
                 FROM order_details
                 WHERE order_id = ? AND product_id IS NOT NULL'
            );
            $itemsQuery->execute([$id]);
            $items = $itemsQuery->fetchAll();

            if ($status === 'cancelled') {
                $adjust = $this->db->prepare(
                    'UPDATE products SET stock = stock + ? WHERE id = ?'
                );
                foreach ($items as $item) {
                    $adjust->execute([$item['quantity'], $item['product_id']]);
                }
            }

            $statement = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $this->executeStatusWrite(
                $statement,
                [$status, $id],
                'Cơ sở dữ liệu chưa hỗ trợ trạng thái mới. Hãy chạy upgrade_order_status.sql rồi thử lại.'
            );
            $verifyOrder = $this->db->prepare('SELECT status FROM orders WHERE id = ?');
            $verifyOrder->execute([$id]);
            if ($verifyOrder->fetchColumn() !== $status) {
                throw new DomainException(
                    'Cơ sở dữ liệu chưa hỗ trợ trạng thái mới. Hãy chạy upgrade_order_status.sql rồi thử lại.'
                );
            }
            $history = $this->db->prepare(
                'INSERT INTO order_status_history (order_id, status) VALUES (?, ?)'
            );
            $this->executeStatusWrite(
                $history,
                [$id, $status],
                'Bảng lịch sử chưa hỗ trợ trạng thái mới. Hãy chạy upgrade_order_status.sql rồi thử lại.'
            );
            $historyId = (int) $this->db->lastInsertId();
            $verifyHistory = $this->db->prepare(
                'SELECT status FROM order_status_history WHERE id = ?'
            );
            $verifyHistory->execute([$historyId]);
            if ($verifyHistory->fetchColumn() !== $status) {
                throw new DomainException(
                    'Lịch sử trạng thái chưa được lưu đúng. Hãy chạy upgrade_order_status.sql rồi thử lại.'
                );
            }
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function create(
        string $name,
        string $phone,
        string $address,
        array $cart,
        string $paymentMethod = 'cod',
        ?int $accountId = null
    ): int
    {
        $this->db->beginTransaction();

        try {
            $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
            if (!$ids) {
                throw new DomainException('Giỏ hàng đang trống.');
            }

            $lock = $this->db->prepare(
                'SELECT id, name, price, stock, commission_rate FROM products WHERE id = ? FOR UPDATE'
            );
            $items = [];
            $total = 0.0;

            foreach ($ids as $id) {
                $lock->execute([$id]);
                $product = $lock->fetch();
                $quantity = (int) ($cart[$id] ?? 0);

                if (!$product || $quantity < 1 || $quantity > (int) $product['stock']) {
                    throw new DomainException(
                        'Một sản phẩm vừa hết hàng hoặc không đủ số lượng. Hãy kiểm tra lại giỏ hàng.'
                    );
                }

                if ($product['commission_rate'] === null) {
                    throw new DomainException('Sản phẩm chưa được cấu hình hoa hồng.');
                }

                $items[] = [$product, $quantity];
                $total += (float) $product['price'] * $quantity;
            }

            $insertOrder = $this->db->prepare(
                'INSERT INTO orders (customer_name, phone, address, payment_method, account_id, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insertOrder->execute([
                $name,
                $phone,
                $address,
                $paymentMethod,
                $accountId,
                $total,
                'pending',
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $insertStatus = $this->db->prepare(
                'INSERT INTO order_status_history (order_id, status) VALUES (?, ?)'
            );
            $insertStatus->execute([$orderId, 'pending']);

            $insertDetail = $this->db->prepare(
                'INSERT INTO order_details
                    (order_id, product_id, product_name, price, quantity, subtotal, commission_rate)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $reduceStock = $this->db->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ?'
            );

            foreach ($items as [$product, $quantity]) {
                $insertDetail->execute([
                    $orderId,
                    $product['id'],
                    $product['name'],
                    $product['price'],
                    $quantity,
                    $product['price'] * $quantity,
                    $product['commission_rate'],
                ]);
                $reduceStock->execute([$quantity, $product['id']]);
            }

            $this->db->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }
}
