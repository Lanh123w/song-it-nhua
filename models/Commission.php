<?php

class Commission
{
    public function __construct(private PDO $db)
    {
    }

    public function report(): array
    {
        $rows = $this->db->query(
            'SELECT o.id, o.customer_name, o.created_at, o.status, o.total_amount,
                    d.product_name, d.quantity, d.subtotal, d.commission_rate,
                    ROUND(d.subtotal * d.commission_rate / 100, 0) AS earned,
                    r.amount, r.received_at
             FROM orders o
             JOIN order_details d ON d.order_id = o.id
             LEFT JOIN commission_receipts r ON r.order_id = o.id
             ORDER BY o.id DESC, d.id'
        );

        $orders = [];
        foreach ($rows as $row) {
            $id = $row['id'];
            $orders[$id] ??= [
                'name' => $row['customer_name'],
                'date' => $row['created_at'],
                'status' => $row['status'],
                'total' => $row['total_amount'],
                'received_at' => $row['received_at'],
                'paid' => $row['amount'],
                'commission' => 0,
                'items' => [],
            ];
            $orders[$id]['items'][] = $row;
            $orders[$id]['commission'] += (int) $row['earned'];
        }

        $totals = ['received' => 0, 'due' => 0, 'pending' => 0];
        foreach ($orders as $id => $order) {
            $stage = match ($order['status']) {
                'cancelled' => 'cancelled',
                'completed' => $order['received_at'] ? 'received' : 'due',
                default => 'pending',
            };
            $orders[$id]['stage'] = $stage;
            if ($stage === 'cancelled') {
                $orders[$id]['commission'] = 0;
                continue;
            }
            if ($stage === 'received') {
                $orders[$id]['commission'] = (int) $order['paid'];
            }
            $totals[$stage] += $orders[$id]['commission'];
        }

        return [$orders, $totals];
    }

    public function receive(int $id, int $admin): bool
    {
        $query = $this->db->prepare(
            "INSERT INTO commission_receipts (order_id, amount, received_by, received_at)
             SELECT o.id, SUM(ROUND(d.subtotal * d.commission_rate / 100, 0)), ?, UTC_TIMESTAMP()
             FROM orders o
             JOIN order_details d ON d.order_id = o.id
             WHERE o.id = ? AND o.status = 'completed'
             GROUP BY o.id
             HAVING COUNT(*) = COUNT(d.commission_rate)"
        );

        try {
            $query->execute([$admin, $id]);
            return $query->rowCount() === 1;
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) == 1062) {
                return false;
            }
            throw $error;
        }
    }
}
