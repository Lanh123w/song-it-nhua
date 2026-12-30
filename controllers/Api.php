<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';

class Api
{
    private Product $products;

    public function __construct(private PDO $db)
    {
        $this->products = new Product($db);
    }

    private function respond(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function handle(): void
    {
        if (!SessionHelper::isAdmin()) {
            $this->respond(403, ['error' => 'Chỉ quản trị viên được truy cập API.']);
            return;
        }
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
            header('Allow: GET, POST, PUT, DELETE');
            $this->respond(405, ['error' => 'Phương thức không được hỗ trợ.']);
            return;
        }
        $hasId = array_key_exists('id', $_GET);
        $id = $hasId ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
        if (($hasId && $id === false) || (in_array($method, ['PUT', 'DELETE'], true) && !$hasId) || ($method === 'POST' && $hasId)) {
            $this->respond(400, ['error' => 'ID không hợp lệ hoặc không phù hợp với phương thức.']);
            return;
        }
        if ($method !== 'GET') {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
                $this->respond(403, ['error' => 'Token CSRF không hợp lệ. Hãy tải lại trang.']);
                return;
            }
        }
        try {
            if ($method === 'GET' && !$hasId) {
                $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
                if ($page === false) {
                    $this->respond(400, ['error' => 'Trang không hợp lệ.']);
                    return;
                }
                $this->respond(200, ['data' => $this->products->all('', '', 'newest', 100, ($page - 1) * 100), 'page' => $page, 'per_page' => 100, 'total' => $this->products->countAll()]);
                return;
            }
            $product = $hasId ? $this->products->find($id) : null;
            if ($hasId && !$product) {
                $this->respond(404, ['error' => 'Không tìm thấy sản phẩm.']);
                return;
            }
            if ($method === 'GET') {
                $this->respond(200, $product);
                return;
            }
            if ($method === 'DELETE') {
                $this->products->delete($id);
                $this->respond(200, ['message' => 'Đã xóa sản phẩm.']);
                return;
            }
            $body = json_decode(file_get_contents('php://input'));
            if (json_last_error() !== JSON_ERROR_NONE || !is_object($body)) {
                $this->respond(400, ['error' => 'Body phải là một đối tượng JSON hợp lệ.']);
                return;
            }
            
            $rate = Product::parseRate(
                property_exists($body, 'commission_rate')
                    ? $body->commission_rate
                    : ($product['commission_rate'] ?? null)
            );
            if ($rate === null) {
                $this->respond(400, ['error' => 'Cần nhập commission_rate từ 0 đến 100, tối đa hai chữ số thập phân.']);
                return;
            }

            $name = $body->name ?? null;
            $description = $body->description ?? null;
            $price = $body->price ?? null;
            $stock = filter_var($body->stock ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
            $category = $body->category_id ?? null;
            $categoryId = $category === null ? null : filter_var($category, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $image = $body->image ?? null;
            if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name)) > 160
                || ($description !== null && (!is_string($description) || mb_strlen($description) > 65535))
                || !is_numeric($price) || !is_finite((float) $price) || (float) $price < 0 || (float) $price >= 10000000000
                || $stock === false || $categoryId === false
                || ($image !== null && (!is_string($image) || mb_strlen($image) > 500))) {
                $this->respond(400, ['error' => 'Dữ liệu không hợp lệ. Kiểm tra tên, mô tả, giá, tồn kho, danh mục và ảnh.']);
                return;
            }
            if ($categoryId !== null) {
                $statement = $this->db->prepare('SELECT id FROM categories WHERE id = ?');
                $statement->execute([$categoryId]);
                if (!$statement->fetch()) {
                    $this->respond(400, ['error' => 'Danh mục không tồn tại.']);
                    return;
                }
            }
            if ($this->products->nameExists(trim($name), $id)) {
                $this->respond(409, ['error' => 'Tên sản phẩm đã tồn tại.']);
                return;
            }
            $data = [
                'name' => trim($name),
                'description' => $description,
                'price' => $price,
                'stock' => $stock,
                'category_id' => $categoryId,
                'image' => $image,
                'commission_rate' => $rate,
            ];
            if ($method === 'POST') {
                $this->products->create($data);
                $newId = (int) $this->db->lastInsertId();
                header('Location: index.php?action=api&id=' . $newId);
                $this->respond(201, $this->products->find($newId));
                return;
            }
            $this->products->update($id, $data);
            $this->respond(200, $this->products->find($id));
        } catch (Throwable $exception) {
            error_log('Product API: ' . $exception->getMessage());
            $this->respond(500, ['error' => 'Không thể xử lý yêu cầu.']);
        }
    }
}


