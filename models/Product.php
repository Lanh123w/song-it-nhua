<?php
class Product
{
    public function __construct(private PDO $db)
    {
    }

    public function all(
        string $search = '',
        string $category = '',
        string $sort = 'newest',
        int $limit = 10,
        int $offset = 0,
        ?float $minimumPrice = null,
        ?float $maximumPrice = null
    ): array
    {
        $sorts = [
            'newest' => 'p.id DESC',
            'price-low' => 'p.price ASC',
            'price-high' => 'p.price DESC',
            'name' => 'p.name ASC',
        ];
        $sql = <<<'SQL'
            SELECT p.*, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE 1 = 1
            SQL;
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        if ($category !== '' && ctype_digit($category)) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $category;
        }

        if ($minimumPrice !== null) {
            $sql .= ' AND p.price >= ?';
            $params[] = $minimumPrice;
        }

        if ($maximumPrice !== null) {
            $sql .= ' AND p.price <= ?';
            $params[] = $maximumPrice;
        }

        $limit = min(100, max(1, $limit));
        $offset = max(0, $offset);
        $sql .= ' ORDER BY ' . ($sorts[$sort] ?? $sorts['newest']) . ' LIMIT ' . $limit . ' OFFSET ' . $offset;
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function countAll(
        string $search = '',
        string $category = '',
        ?float $minimumPrice = null,
        ?float $maximumPrice = null
    ): int
    {
        $sql = 'SELECT COUNT(*) FROM products p WHERE 1 = 1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        if ($category !== '' && ctype_digit($category)) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $category;
        }

        if ($minimumPrice !== null) {
            $sql .= ' AND p.price >= ?';
            $params[] = $minimumPrice;
        }

        if ($maximumPrice !== null) {
            $sql .= ' AND p.price <= ?';
            $params[] = $maximumPrice;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function categories(): array
    {
        $sql = <<<'SQL'
            SELECT c.id, c.name, COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            GROUP BY c.id, c.name
            ORDER BY c.name
            SQL;

        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?'
        );
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public function cartItems(array $cart): array
    {
        if (!$cart) {
            return [];
        }

        $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
        if (!$ids) {
            return [];
        }

        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.id IN (' . implode(',', $ids) . ')
                ORDER BY p.id';
        $statement = $this->db->query($sql);
        $items = [];

        foreach ($statement->fetchAll() as $product) {
            $quantity = min(
                max(1, (int) ($cart[$product['id']] ?? 1)),
                (int) $product['stock']
            );

            if ($quantity > 0) {
                $items[] = $product + ['quantity' => $quantity];
            }
        }

        return $items;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM products WHERE TRIM(name) = ? AND (? IS NULL OR id <> ?) LIMIT 1');
        $statement->execute([trim($name), $excludeId, $excludeId]);
        return (bool) $statement->fetchColumn();
    }

    public static function parseRate(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }

        $rate = str_replace(',', '.', trim((string) $value));
        return preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $rate) && (float) $rate <= 100
            ? $rate
            : null;
    }

    public function create(array $data): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO products (name, description, price, image, stock, category_id, commission_rate)
             VALUES (:name, :description, :price, :image, :stock, :category_id, :commission_rate)'
        );
        $statement->execute($data);
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $statement = $this->db->prepare(
            'UPDATE products
             SET name = :name,
                 description = :description,
                 price = :price,
                 image = :image,
                 stock = :stock,
                 category_id = :category_id,
                 commission_rate = :commission_rate
             WHERE id = :id'
        );
        $statement->execute($data);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM products WHERE id = ?');
        $statement->execute([$id]);
    }
}
