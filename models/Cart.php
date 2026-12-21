<?php
class Cart
{
    public function __construct(private PDO $db)
    {
    }

    public function get(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT ci.product_id, LEAST(ci.quantity, p.stock) AS quantity
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             WHERE ci.user_id = ? AND p.stock > 0'
        );
        $statement->execute([$userId]);

        $cart = [];
        foreach ($statement->fetchAll() as $item) {
            $cart[(int) $item['product_id']] = (int) $item['quantity'];
        }

        return $cart;
    }

    public function save(int $userId, array $cart): array
    {
        $this->db->beginTransaction();

        try {
            $delete = $this->db->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $delete->execute([$userId]);

            $insert = $this->db->prepare(
                'INSERT INTO cart_items (user_id, product_id, quantity)
                 SELECT ?, id, LEAST(?, stock)
                 FROM products
                 WHERE id = ? AND stock > 0'
            );

            foreach ($cart as $productId => $quantity) {
                $productId = filter_var($productId, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
                if (!$productId || !$quantity || $quantity < 1) {
                    continue;
                }

                $insert->execute([$userId, $quantity, $productId]);
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return $this->get($userId);
    }

    public function merge(int $userId, array $guestCart): array
    {
        $cart = $this->get($userId);
        foreach ($guestCart as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = max(0, (int) $quantity);
            if ($productId > 0 && $quantity > 0) {
                $cart[$productId] = ($cart[$productId] ?? 0) + $quantity;
            }
        }

        return $this->save($userId, $cart);
    }

    public function clear(int $userId): void
    {
        $statement = $this->db->prepare('DELETE FROM cart_items WHERE user_id = ?');
        $statement->execute([$userId]);
    }
}
