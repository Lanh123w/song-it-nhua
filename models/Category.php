<?php
class Category
{
    public function __construct(private PDO $db)
    {
    }

    public function allWithCounts(): array
    {
        $sql = <<<'SQL'
            SELECT c.id, c.name, c.slug, COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            GROUP BY c.id, c.name, c.slug
            ORDER BY c.name
            SQL;

        return $this->db->query($sql)->fetchAll();
    }

    public function create(string $name): void
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $ascii ?: ''), '-'));
        if ($slug === '') {
            $slug = 'category';
        }

        $base = $slug;
        $suffix = 2;
        $check = $this->db->prepare('SELECT COUNT(*) FROM categories WHERE slug = ?');

        while (true) {
            $check->execute([$slug]);
            if ((int) $check->fetchColumn() === 0) {
                break;
            }

            $slug = $base . '-' . $suffix++;
        }

        $statement = $this->db->prepare(
            'INSERT INTO categories (name, slug) VALUES (?, ?)'
        );
        $statement->execute([$name, $slug]);
    }

    public function deleteIfEmpty(int $id): bool
    {
        $this->db->beginTransaction();

        try {
            $lock = $this->db->prepare('SELECT id FROM categories WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetch()) {
                $this->db->rollBack();
                return false;
            }

            $count = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $count->execute([$id]);
            if ((int) $count->fetchColumn() > 0) {
                $this->db->rollBack();
                return false;
            }

            $delete = $this->db->prepare('DELETE FROM categories WHERE id = ?');
            $delete->execute([$id]);
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }
}
