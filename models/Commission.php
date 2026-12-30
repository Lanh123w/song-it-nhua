<?php

class Commission
{
    public function __construct(private PDO $db)
    {
    }

    public static function filters(array $input): array
    {
        $filters = [
            'period' => in_array($input['period'] ?? '', ['day', 'month', 'year'], true)
                ? $input['period'] : 'month',
            'stage' => in_array($input['stage'] ?? '', ['received', 'due', 'pending'], true)
                ? $input['stage'] : 'all',
        ];
        foreach (['from', 'to'] as $key) {
            $date = $input[$key] ?? '';
            $filters[$key] = is_string($date)
                && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
                && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
                ? $date : '';
        }
        return $filters;
    }

    public function report(array $input = []): array
    {
        $filters = self::filters($input);
        $length = ['day' => 10, 'month' => 7, 'year' => 4][$filters['period']];
        $chart = [];
        $rows = $this->db->query(
            'SELECT o.id, o.customer_name, o.created_at, o.status, o.total_amount,
                    d.product_name, d.quantity, d.subtotal, d.commission_rate,
                    ROUND(d.subtotal * d.commission_rate / 100, 0) AS earned,
                    r.amount, r.received_at, h.completed_at
             FROM orders o
             JOIN order_details d ON d.order_id = o.id
             LEFT JOIN commission_receipts r ON r.order_id = o.id
             LEFT JOIN (
                 SELECT order_id, MAX(created_at) AS completed_at
                 FROM order_status_history
                 WHERE status = \'completed\'
                 GROUP BY order_id
             ) h ON h.order_id = o.id
             ORDER BY o.id DESC, d.id'
        );

        $orders = [];
        foreach ($rows as $row) {
            $id = $row['id'];
            $orders[$id] ??= [
                'name' => $row['customer_name'],
                'date' => $row['created_at'],
                'completed_at' => $row['completed_at'],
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
            $date = match ($stage) {
                'received' => gmdate('Y-m-d', strtotime($order['received_at'] . ' UTC') + 7 * 3600),
                'due' => substr($order['completed_at'] ?? $order['date'], 0, 10),
                default => substr($order['date'], 0, 10),
            };
            if (($filters['stage'] !== 'all' && $filters['stage'] !== $stage)
                || ($filters['from'] !== '' && $date < $filters['from'])
                || ($filters['to'] !== '' && $date > $filters['to'])) {
                unset($orders[$id]);
                continue;
            }
            $orders[$id]['stage'] = $stage;
            $orders[$id]['report_date'] = $date;
            if ($stage === 'cancelled') {
                $orders[$id]['commission'] = 0;
                continue;
            }
            if ($stage === 'received') {
                $orders[$id]['commission'] = (int) $order['paid'];
            }
            $amount = $orders[$id]['commission'];
            $totals[$stage] += $amount;
            $period = substr($date, 0, $length);
            $chart[$period] ??= ['received' => 0, 'due' => 0, 'pending' => 0];
            $chart[$period][$stage] += $amount;
        }

        ksort($chart);
        return [$orders, $totals, $chart];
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
