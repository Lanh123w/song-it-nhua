<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';
require_once __DIR__ . '/../models/Commission.php';

class ProductController
{
    public function __construct(private PDO $db)
    {
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    private function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    private function cartContents(): array
    {
        if (!SessionHelper::isLoggedIn()) {
            return $_SESSION['cart'] ?? [];
        }

        $userId = (int) SessionHelper::user()['id'];
        $cartModel = new Cart($this->db);
        if (($_SESSION['cart_db_user_id'] ?? null) !== $userId) {
            $cart = $cartModel->merge($userId, $_SESSION['cart'] ?? []);
            $_SESSION['cart_db_user_id'] = $userId;
        } else {
            $cart = $cartModel->get($userId);
        }
        $_SESSION['cart'] = $cart;

        return $cart;
    }

    private function saveCart(array $cart): void
    {
        if (SessionHelper::isLoggedIn()) {
            $cart = (new Cart($this->db))->save((int) SessionHelper::user()['id'], $cart);
        }

        $_SESSION['cart'] = $cart;
    }

    private function verifyCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($this->csrfToken(), $token)) {
            if ($this->isJsonRequest()) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Phiên làm việc đã hết hạn. Hãy tải lại trang và thử lại.',
                ], 419);
            }

            http_response_code(419);
            exit('Phiên làm việc đã hết hạn. Hãy tải lại trang và thử lại.');
        }
    }

    private function isJsonRequest(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    private function jsonResponse(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    private function requireAdmin(): void
    {
        if (SessionHelper::isAdmin()) {
            return;
        }

        http_response_code(403);
        $pageTitle = 'Không có quyền truy cập';
        require __DIR__ . '/../views/errors/403.php';
        exit;
    }

    public function list(): void
    {
        $model = new Product($this->db);
        $search = trim($_GET['q'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $parsePrice = static function (string $key): ?float {
            $value = $_GET[$key] ?? '';
            if (!is_string($value) || trim($value) === '') {
                return null;
            }

            $price = filter_var($value, FILTER_VALIDATE_FLOAT);
            return $price !== false && $price >= 0 ? (float) $price : null;
        };
        $minimumPrice = $parsePrice('min_price');
        $maximumPrice = $parsePrice('max_price');
        $sort = $_GET['sort'] ?? 'newest';
        if (!in_array($sort, ['newest', 'price-low', 'price-high', 'name'], true)) {
            $sort = 'newest';
        }
        $perPage = 10;
        $totalProducts = $model->countAll($search, $category, $minimumPrice, $maximumPrice);
        $totalPages = max(1, (int) ceil($totalProducts / $perPage));
        $requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $currentPage = min($totalPages, max(1, $requestedPage ?: 1));
        $products = $model->all(
            $search,
            $category,
            $sort,
            $perPage,
            ($currentPage - 1) * $perPage,
            $minimumPrice,
            $maximumPrice
        );
        $categories = $model->categories();
        $this->cartContents();
        $pageTitle = 'Sản phẩm';
        require __DIR__ . '/../views/products/list.php';
    }

    public function detail(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $product = $id ? (new Product($this->db))->find($id) : null;
        if (!$product) {
            http_response_code(404);
            $pageTitle = 'Không tìm thấy sản phẩm';
            require __DIR__ . '/../views/errors/404.php';
            return;
        }
        $pageTitle = $product['name'];
        require __DIR__ . '/../views/products/detail.php';
    }

    public function commissions(): void
    {
        $this->requireAdmin();
        $model = new Commission($this->db);
        $filters = Commission::filters($_GET);
        $reportUrl = 'index.php?action=commissions&' . http_build_query($filters);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            $received = $id && $model->receive($id, (int) SessionHelper::user()['id']);
            $_SESSION['flash'] = $received
                ? ['type' => 'success', 'text' => "Đã ghi nhận hoa hồng đơn #$id."]
                : ['type' => 'error', 'text' => 'Đơn chưa đủ điều kiện hoặc đã ghi nhận hoa hồng.'];
            $this->redirect($reportUrl);
        }

        [$orders, $totals, $chart] = $model->report($filters);
        $labels = Order::statusLabels();
        $pageTitle = 'Hoa hồng liên kết';
        require __DIR__ . '/../views/orders/commissions.php';
    }

    public function orders(): void
    {
        $this->requireAdmin();
        $orders = (new Order($this->db))->all();
        $labels = Order::statusLabels();
        $pageTitle = 'Quản lý đơn hàng';
        require __DIR__ . '/../views/orders/list.php';
    }

    public function order(): void
    {
        $this->requireAdmin();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $orderModel = new Order($this->db);
        $order = $id ? $orderModel->find($id) : null;
        if (!$order) {
            http_response_code(404);
            $pageTitle = 'Không tìm thấy đơn hàng';
            require __DIR__ . '/../views/errors/404.php';
            return;
        }
        $labels = Order::statusLabels();
        $statusFlow = Order::statusFlow();
        $allowedNextStatuses = Order::nextStatuses($order['status']);
        $pageTitle = 'Đơn hàng #' . $order['id'];
        require __DIR__ . '/../views/orders/detail.php';
    }

    public function updateOrderStatus(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        try {
            $updated = $id && (new Order($this->db))->updateStatus($id, $status);
            $_SESSION['flash'] = [
                'type' => $updated ? 'success' : 'error',
                'text' => $updated
                    ? 'Trạng thái đơn hàng đã được cập nhật.'
                    : 'Không thể cập nhật đơn hàng.',
            ];
        } catch (DomainException $exception) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => $exception->getMessage()];
        }
        $this->redirect('index.php?action=order&id=' . (int)$id);
    }

    public function categoriesAdmin(): void
    {
        $this->requireAdmin();
        $categories = (new Category($this->db))->allWithCounts();
        $pageTitle = 'Quản lý danh mục';
        require __DIR__ . '/../views/categories/index.php';
    }

    public function storeCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $name = trim($_POST['name'] ?? '');
        if ($name === '' || mb_strlen($name) > 80) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Tên danh mục cần có từ 1 đến 80 ký tự.',
            ];
            $this->redirect('index.php?action=categories');
        }
        try {
            (new Category($this->db))->create($name);
            $_SESSION['flash'] = [
                'type' => 'success',
                'text' => 'Đã thêm danh mục mới.',
            ];
        } catch (PDOException $exception) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Không thể thêm danh mục. Tên này có thể đã tồn tại.',
            ];
        }
        $this->redirect('index.php?action=categories');
    }

    public function deleteCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $deleted = $id && (new Category($this->db))->deleteIfEmpty($id);
        $_SESSION['flash'] = [
            'type' => $deleted ? 'success' : 'error',
            'text' => $deleted
                ? 'Đã xóa danh mục.'
                : 'Danh mục đang có sản phẩm hoặc không còn tồn tại nên chưa thể xóa.',
        ];
        $this->redirect('index.php?action=categories');
    }

    public function addToCart(): void
    {
        $this->verifyCsrf();
        $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $product = $id ? (new Product($this->db))->find($id) : null;
        $status = 200;
        if (!$product) {
            $status = 404;
            $message = 'Không tìm thấy sản phẩm.';
        } else {
            $cart = $this->cartContents();
            $quantity = (int) ($cart[$id] ?? 0);
            if ($quantity >= (int) $product['stock']) {
                $status = 409;
                $message = 'Sản phẩm đã đạt số lượng tồn kho.';
            } else {
                $cart[$id] = $quantity + 1;
                $this->saveCart($cart);
                $message = 'Đã thêm sản phẩm vào giỏ hàng.';
            }
        }

        if ($this->isJsonRequest()) {
            $this->jsonResponse([
                'success' => $status === 200,
                'message' => $message,
                'cart_count' => array_sum($_SESSION['cart'] ?? []),
            ], $status);
        }

        $_SESSION['flash'] = [
            'type' => $status === 200 ? 'success' : 'error',
            'text' => $message,
        ];
        $this->redirect('index.php');
    }

    public function cart(): void
    {
        $products = (new Product($this->db))->cartItems($this->cartContents());
        $pageTitle = 'Giỏ hàng';
        require __DIR__ . '/../views/cart/index.php';
    }

    public function updateCart(): void
    {
        $this->verifyCsrf();
        $cart = $this->cartContents();
        foreach ($_POST['quantity'] ?? [] as $id => $quantity) {
            $id = filter_var($id, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if (!$id) {
                continue;
            }
            if (!$quantity || $quantity < 1) {
                unset($cart[$id]);
                continue;
            }
            $product = (new Product($this->db))->find($id);
            if (!$product) {
                unset($cart[$id]);
            } else {
                $cart[$id] = min($quantity, (int) $product['stock']);
            }
        }
        $this->saveCart($cart);

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Giỏ hàng đã được cập nhật.'];
        $this->redirect('index.php?action=cart');
    }

    public function removeFromCart(): void
    {
        $this->verifyCsrf();
        $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($id) {
            $cart = $this->cartContents();
            unset($cart[$id]);
            $this->saveCart($cart);
        }
        $this->redirect('index.php?action=cart');
    }

    public function checkout(): void
    {
        if (!SessionHelper::isLoggedIn()) {
            $_SESSION['redirect_after_login'] = 'index.php?action=checkout';
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Vui lòng đăng nhập trước khi đặt hàng.',
            ];
            $this->redirect('index.php?action=login');
        }

        $products = (new Product($this->db))->cartItems($this->cartContents());
        if (!$products) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => 'Giỏ hàng đang trống.'];
            $this->redirect('index.php?action=cart');
        }
        $pageTitle = 'Thanh toán';
        require __DIR__ . '/../views/checkout/index.php';
    }

    public function placeOrder(): void
    {
        if (!SessionHelper::isLoggedIn()) {
            $_SESSION['redirect_after_login'] = 'index.php?action=checkout';
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Vui lòng đăng nhập trước khi đặt hàng.',
            ];
            $this->redirect('index.php?action=login');
        }

        $this->verifyCsrf();
        $cart = $this->cartContents();
        $name = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $paymentMethod = $_POST['payment_method'] ?? 'cod';
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Họ tên cần có từ 2 đến 120 ký tự.';
        }
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = 'Số điện thoại phải gồm đúng 10 chữ số.';
        }
        if (mb_strlen($address) < 8 || mb_strlen($address) > 500) {
            $errors[] = 'Địa chỉ cần có từ 8 đến 500 ký tự.';
        }
        if (!in_array($paymentMethod, ['cod', 'bank_transfer', 'e_wallet_demo'], true)) {
            $errors[] = 'Vui lÃ²ng chá»n phÆ°Æ¡ng thá»©c thanh toÃ¡n há»£p lá»‡.';
        }
        if (!$cart) {
            $errors[] = 'Giỏ hàng đang trống.';
        }
        if ($errors) {
            $_SESSION['form_errors'] = $errors;
            $this->redirect('index.php?action=checkout');
        }
        try {
            $orderId = (new Order($this->db))->create(
                $name,
                $phone,
                $address,
                $cart,
                $paymentMethod,
                SessionHelper::isLoggedIn() ? (int) SessionHelper::user()['id'] : null
            );
            $this->saveCart([]);
            $_SESSION['last_order_id'] = $orderId;
            $this->redirect('index.php?action=success');
        } catch (DomainException $exception) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => $exception->getMessage()];
            $this->redirect('index.php?action=cart');
        } catch (Throwable $exception) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Đã xảy ra lỗi khi xử lý đơn hàng. Vui lòng thử lại.',
            ];
            $this->redirect('index.php?action=checkout');
        }
    }

    public function success(): void
    {
        $orderId = $_SESSION['last_order_id'] ?? null;
        if (!$orderId) {
            $this->redirect('index.php');
        }
        unset($_SESSION['last_order_id']);
        $pageTitle = 'Đặt hàng thành công';
        require __DIR__ . '/../views/orders/success.php';
    }

    public function create(): void
    {
        $this->requireAdmin();
        $pageTitle = 'Thêm sản phẩm';
        $product = [
            'name' => '',
            'description' => '',
            'price' => '',
            'image' => '',
            'stock' => '',
            'category_id' => '',
        ];
        $product = array_merge($product, $_SESSION['product_form'] ?? []);
        $errors = $_SESSION['product_errors'] ?? [];
        unset($_SESSION['product_form'], $_SESSION['product_errors']);
        $categories = (new Product($this->db))->categories();
        require __DIR__ . '/../views/products/form.php';
    }

    public function store(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $data = $this->productData();
        $data['image'] = $this->uploadImage() ?? '';
        (new Product($this->db))->create($data);
        $this->redirect('index.php');
    }

    public function edit(): void
    {
        $this->requireAdmin();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $product = $id ? (new Product($this->db))->find($id) : null;
        if (!$product) {
            $this->redirect('index.php');
        }
        $product = array_merge($product, $_SESSION['product_form'] ?? []);
        $errors = $_SESSION['product_errors'] ?? [];
        unset($_SESSION['product_form'], $_SESSION['product_errors']);
        $categories = (new Product($this->db))->categories();
        $pageTitle = 'Sửa sản phẩm';
        require __DIR__ . '/../views/products/form.php';
    }

    public function save(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            $this->redirect('index.php');
        }
        $model = new Product($this->db);
        $existing = $model->find($id);
        if (!$existing) {
            $this->redirect('index.php');
        }
        $data = $this->productData($id);
        $data['image'] = $this->uploadImage() ?? $existing['image'];
        $model->update($id, $data);
        $this->redirect('index.php');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            (new Product($this->db))->delete($id);
        }
        $this->redirect('index.php');
    }

    private function productData(?int $id = null): array
    {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
        $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
        $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
        $errors = [];
        $rate = Product::parseRate($_POST['commission_rate'] ?? null);
        if ($rate === null) {
            $errors[] = 'Nhập hoa hồng từ 0 đến 100%, tối đa hai chữ số thập phân.';
        }
        if ($name === '' || mb_strlen($name) > 160) {
            $errors[] = 'Tên sản phẩm không được để trống và tối đa 160 ký tự.';
        } elseif ((new Product($this->db))->nameExists($name, $id)) {
            $errors[] = 'Tên sản phẩm đã tồn tại. Vui lòng chọn tên khác.';
        }
        if ($price === false || !is_finite($price) || $price < 0 || $price >= 10000000000) {
            $errors[] = 'Giá bán bắt buộc và phải từ 0 đến dưới 10 tỷ.';
        }
        if ($stock === false || $stock < 0 || $stock > 4294967295) {
            $errors[] = 'Số lượng tồn bắt buộc và phải là số nguyên không âm.';
        }
        $categoryValid = false;
        if ($categoryId !== false && $categoryId > 0) {
            $statement = $this->db->prepare('SELECT 1 FROM categories WHERE id = ?');
            $statement->execute([$categoryId]);
            $categoryValid = (bool) $statement->fetchColumn();
        }
        if (!$categoryValid) {
            $errors[] = 'Vui lòng chọn danh mục hợp lệ.';
        }
        if (mb_strlen($description) > 65535) {
            $errors[] = 'Mô tả quá dài.';
        }
        if ($errors) {
            $_SESSION['product_errors'] = $errors;
            $_SESSION['product_form'] = [
                'commission_rate' => $rate ?? '',
                'name' => $name, 'description' => $description,
                'price' => is_scalar($_POST['price'] ?? null) ? $_POST['price'] : '',
                'stock' => is_scalar($_POST['stock'] ?? null) ? $_POST['stock'] : '',
                'category_id' => is_scalar($_POST['category_id'] ?? null) ? $_POST['category_id'] : '',
            ];
            $this->redirect($id ? 'index.php?action=edit&id=' . $id : 'index.php?action=create');
        }
        return [
            'commission_rate' => $rate,
            'name' => $name, 'description' => $description, 'price' => $price,
            'image' => '', 'stock' => $stock, 'category_id' => $categoryId,
        ];
    }

    private function uploadImage(): ?string
    {
        $file = $_FILES['image'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            http_response_code(422);
            exit('Đã xảy ra lỗi khi tải lên hình ảnh.');
        }
        if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
            http_response_code(422);
            exit('Hình ảnh có kích thước quá lớn (tối đa 10 MB).');
        }
        $mimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($mimeTypes[$mime]) || getimagesize($file['tmp_name']) === false) {
            http_response_code(422);
            exit('Chỉ cho phép các định dạng JPG, JPEG, PNG và WEBP.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $mimeTypes[$mime];
        $this->db->prepare('INSERT INTO web_images(filename,mime,content) VALUES(?,?,?)')
            ->execute([$filename,$mime,file_get_contents($file['tmp_name'])]);
        return 'uploads/products/' . $filename;
    }
}
