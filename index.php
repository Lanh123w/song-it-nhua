<?php


require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/SessionHelper.php';
require_once __DIR__ . '/helpers/CloudSession.php';
session_set_save_handler(new CloudSession($pdo), true);
session_start(['cookie_secure'=>true,'cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true,'gc_probability'=>1,'gc_divisor'=>100]);
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/AccountController.php';

$controller = new ProductController($pdo);
$action = $_GET['action'] ?? 'list';

if ($action === 'cups') {
    define('CUP_PAGE', true);
    require_once __DIR__ . '/controllers/CupController.php';
    (new CupController(new Cup($pdo)))->handle();
    exit;
}

if ($action === 'cup-scanner') {
    require __DIR__ . '/controllers/CupScanner.php';
    exit;
}

if ($action === 'cup-borrower') {
    require_once __DIR__ . '/controllers/CupController.php';
    (new CupController(new Cup($pdo)))->lookupBorrower();
}

if ($action === 'api') {
    require_once __DIR__ . '/controllers/Api.php';
    (new Api($pdo))->handle();
    exit;
}
if ($action === 'api-demo') {
    $pageTitle = 'Thử API sản phẩm';
    require __DIR__ . '/views/api/index.php';
    exit;
}


$routes = [
    'list' => 'list',
    'add' => 'addToCart',
    'cart' => 'cart',
    'update' => 'updateCart',
    'remove' => 'removeFromCart',
    'checkout' => 'checkout',
    'place-order' => 'placeOrder',
    'success' => 'success',
    'detail' => 'detail',
    'orders' => 'orders',
    'order' => 'order',
    'order-status' => 'updateOrderStatus',
    'categories' => 'categoriesAdmin',
    'category-store' => 'storeCategory',
    'category-delete' => 'deleteCategory',
    'create' => 'create',
    'store' => 'store',
    'edit' => 'edit',
    'save' => 'save',
    'delete' => 'delete',
];

$accountRoutes = [
    'register' => 'register',
    'login' => 'login',
    'logout' => 'logout',
    'purchase-history' => 'purchaseHistory',
    'profile' => 'profile',
    'my-order' => 'orderDetail',
    'my-order-status' => 'orderStatus',
];

if (isset($accountRoutes[$action])) {
    $accountController = new AccountController($pdo);
    $accountController->{$accountRoutes[$action]}();
    exit;
}

if (!isset($routes[$action])) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy trang';
    require __DIR__ . '/views/errors/404.php';
    exit;
}

$controller->{$routes[$action]}();
