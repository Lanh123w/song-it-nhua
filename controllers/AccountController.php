<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';

class AccountController
{
    public function __construct(private PDO $db)
    {
    }

    private function verifyCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($token)
            || !is_string($sessionToken)
            || $sessionToken === ''
            || !hash_equals($sessionToken, $token)
        ) {
            http_response_code(419);
            exit('Phiên làm việc đã hết hạn. Hãy tải lại trang và thử lại.');
        }
    }

    public function register(): void
    {
        if (SessionHelper::isLoggedIn()) {
            $this->redirect('index.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->storeRegistration();
            return;
        }

        $pageTitle = 'Đăng ký tài khoản';
        $errors = $_SESSION['account_errors'] ?? [];
        $form = $_SESSION['account_form'] ?? [];
        unset($_SESSION['account_errors'], $_SESSION['account_form']);
        require __DIR__ . '/../views/account/register.php';
    }

    private function storeRegistration(): void
    {
        $this->verifyCsrf();

        $usernameInput = $_POST['username'] ?? '';
        $fullnameInput = $_POST['fullname'] ?? '';
        $studentIdInput = $_POST['student_id'] ?? '';
        $phoneInput = $_POST['phone'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $confirmationInput = $_POST['password_confirmation'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $fullname = is_string($fullnameInput) ? trim($fullnameInput) : '';
        $studentId = is_string($studentIdInput) ? strtoupper(trim($studentIdInput)) : '';
        $phone = is_string($phoneInput) ? trim($phoneInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $passwordConfirmation = is_string($confirmationInput) ? $confirmationInput : '';
        $errors = [];

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) {
            $errors[] = 'Tên đăng nhập cần có 3–40 ký tự, chỉ gồm chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.';
        }
        if (mb_strlen($fullname) < 2 || mb_strlen($fullname) > 120) {
            $errors[] = 'Họ tên cần có từ 2 đến 120 ký tự.';
        }
        if ($studentId !== '' && (mb_strlen($studentId) < 4 || mb_strlen($studentId) > 40)) {
            $errors[] = 'MSSV cần có từ 4 đến 40 ký tự.';
        }
        if ($phone !== '' && !preg_match('/^\\d{10}$/', $phone)) {
            $errors[] = 'Số điện thoại cần gồm đúng 10 chữ số.';
        }
        if (strlen($password) < 8 || strlen($password) > 255) {
            $errors[] = 'Mật khẩu cần có từ 8 đến 255 ký tự.';
        }
        if (!hash_equals($password, $passwordConfirmation)) {
            $errors[] = 'Mật khẩu và xác nhận chưa khớp.';
        }

        $userModel = new User($this->db);
        if (!$errors && $userModel->findByUsername($username)) {
            $errors[] = 'Tài khoản này đã được đăng ký.';
        }

        if ($errors) {
            $_SESSION['account_errors'] = $errors;
            $_SESSION['account_form'] = [
                'username' => $username,
                'fullname' => $fullname,
                'student_id' => $studentId,
                'phone' => $phone,
            ];
            $this->redirect('index.php?action=register');
        }

        try {
            $userModel->create($username, $fullname, $password, $studentId ?: null, $phone ?: null);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            $_SESSION['account_errors'] = ['Tài khoản này đã được đăng ký.'];
            $_SESSION['account_form'] = [
                'username' => $username,
                'fullname' => $fullname,
                'student_id' => $studentId,
                'phone' => $phone,
            ];
            $this->redirect('index.php?action=register');
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'text' => 'Đăng ký thành công. Hãy đăng nhập để tiếp tục.',
        ];
        $this->redirect('index.php?action=login');
    }

    public function login(): void
    {
        if (SessionHelper::isLoggedIn()) {
            $this->redirect('index.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->authenticate();
            return;
        }

        $pageTitle = 'Đăng nhập';
        require __DIR__ . '/../views/account/login.php';
    }

    private function authenticate(): void
    {
        $this->verifyCsrf();

        $usernameInput = $_POST['username'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $user = (new User($this->db))->findByUsername($username);

        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'text' => 'Tên đăng nhập hoặc mật khẩu không đúng.',
            ];
            $this->redirect('index.php?action=login');
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            (new User($this->db))->updatePassword(
                (int) $user['id'],
                password_hash($password, PASSWORD_DEFAULT)
            );
        }

        SessionHelper::login($user);
        $_SESSION['cart'] = (new Cart($this->db))->merge(
            (int) $user['id'],
            $_SESSION['cart'] ?? []
        );
        $_SESSION['cart_db_user_id'] = (int) $user['id'];
        $_SESSION['flash'] = [
            'type' => 'success',
            'text' => 'Chào mừng ' . $user['fullname'] . ' quay lại.',
        ];
        $destination = $_SESSION['redirect_after_login']
            ?? ($user['role'] === 'staff' ? 'index.php?action=cups' : 'index.php');
        unset($_SESSION['redirect_after_login']);
        $this->redirect($destination);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }

        $this->verifyCsrf();
        SessionHelper::logout();
        $_SESSION['flash'] = [
            'type' => 'success',
            'text' => 'Bạn đã đăng xuất.',
        ];
        $this->redirect('index.php');
    }

    public function profile(): void
    {
        if (!SessionHelper::isLoggedIn()) {
            $_SESSION['redirect_after_login'] = 'index.php?action=profile';
            $this->redirect('index.php?action=login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveProfile();
            return;
        }

        $profile = (new User($this->db))->findById((int) SessionHelper::user()['id']);
        if (!$profile) {
            SessionHelper::logout();
            $this->redirect('index.php?action=login');
        }

        $pageTitle = SessionHelper::canOperateCounter() ? 'Hồ sơ cá nhân' : 'Hồ sơ sinh viên';
        $errors = $_SESSION['profile_errors'] ?? [];
        $form = $_SESSION['profile_form'] ?? $profile;
        unset($_SESSION['profile_errors'], $_SESSION['profile_form']);
        require __DIR__ . '/../views/account/profile.php';
    }

    private function saveProfile(): void
    {
        $this->verifyCsrf();
        $userId = (int) SessionHelper::user()['id'];
        $fullnameInput = $_POST['fullname'] ?? '';
        $studentIdInput = $_POST['student_id'] ?? '';
        $phoneInput = $_POST['phone'] ?? '';
        $fullname = is_string($fullnameInput) ? trim($fullnameInput) : '';
        $studentId = is_string($studentIdInput) ? strtoupper(trim($studentIdInput)) : '';
        $phone = is_string($phoneInput) ? trim($phoneInput) : '';
        $errors = [];

        if (mb_strlen($fullname) < 2 || mb_strlen($fullname) > 120) {
            $errors[] = 'Họ tên cần có từ 2 đến 120 ký tự.';
        }
        if ((!SessionHelper::canOperateCounter() || $studentId !== '')
            && (mb_strlen($studentId) < 4 || mb_strlen($studentId) > 40)) {
            $errors[] = 'MSSV cần có từ 4 đến 40 ký tự.';
        }
        if (!preg_match('/^\\d{10}$/', $phone)) {
            $errors[] = 'Số điện thoại cần gồm đúng 10 chữ số.';
        }

        if ($errors) {
            $_SESSION['profile_errors'] = $errors;
            $_SESSION['profile_form'] = [
                'fullname' => $fullname,
                'student_id' => $studentId,
                'phone' => $phone,
            ];
            $this->redirect('index.php?action=profile');
        }

        (new User($this->db))->updateProfile($userId, $fullname, $studentId, $phone);
        $_SESSION['user']['fullname'] = $fullname;
        $_SESSION['user']['student_id'] = $studentId;
        $_SESSION['user']['phone'] = $phone;
        $_SESSION['flash'] = [
            'type' => 'success',
            'text' => 'Đã lưu thông tin hồ sơ.',
        ];
        $this->redirect('index.php?action=profile');
    }

    public function purchaseHistory(): void
    {
        if (!SessionHelper::isLoggedIn()) {
            $this->redirect('index.php?action=login');
        }

        $user = SessionHelper::user();
        $orders = (new Order($this->db))->forAccount((int) $user['id']);
        $statusLabels = Order::statusLabels();
        $pageTitle = 'Lịch sử mua hàng';

        require __DIR__ . '/../views/account/orders.php';
    }

    public function orderDetail(): void
    {
        if (!SessionHelper::isLoggedIn()) {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            $_SESSION['redirect_after_login'] = 'index.php?action=my-order&id=' . (int) $id;
            $this->redirect('index.php?action=login');
        }

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $order = $id ? (new Order($this->db))->find($id) : null;
        if (!$order || (int) $order['account_id'] !== (int) SessionHelper::user()['id']) {
            http_response_code(404);
            $pageTitle = 'Không tìm thấy đơn hàng';
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        $statusFlow = Order::statusFlow();
        $statusLabels = Order::statusLabels();
        $pageTitle = 'Theo dõi đơn hàng #' . (int) $order['id'];
        require __DIR__ . '/../views/account/order-detail.php';
    }

    public function orderStatus(): void
    {
        if (!SessionHelper::isLoggedIn()) {
            $this->jsonResponse(['message' => 'Vui lòng đăng nhập để xem đơn hàng.'], 401);
        }

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $order = $id ? (new Order($this->db))->find($id) : null;
        if (!$order || (int) $order['account_id'] !== (int) SessionHelper::user()['id']) {
            $this->jsonResponse(['message' => 'Không tìm thấy đơn hàng.'], 404);
        }

        $this->jsonResponse([
            'status' => $order['status'],
            'created_at' => $order['created_at'],
            'history' => $order['status_history'],
        ]);
    }

    private function jsonResponse(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    public function accounts(): void
    {
        if (!SessionHelper::isAdmin()) {
            http_response_code(403);
            $pageTitle = 'Không có quyền truy cập';
            require __DIR__ . '/../views/errors/403.php';
            return;
        }
        $users = new User($this->db);
        $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
        $role = is_string($_GET['role'] ?? null) ? $_GET['role'] : '';
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $link = static fn(int $number): string => 'index.php?' . http_build_query([
            'action' => 'accounts', 'q' => $search, 'role' => $role, 'page' => $number,
        ]);
        $actor = (int) SessionHelper::user()['id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
            try {
                $message = $users->manage(
                    $actor,
                    (int) $field('target_id'),
                    $field('expected'),
                    match ($field('operation')) {
                        'delete' => 'delete',
                        'role' => isset(User::ROLES[$field('new_role')]) ? $field('new_role') : '',
                        default => '',
                    }
                );
                $_SESSION['flash'] = ['type' => 'success', 'text' => $message];
            } catch (DomainException $error) {
                $_SESSION['flash'] = ['type' => 'error', 'text' => $error->getMessage()];
            } catch (PDOException $error) {
                error_log('Account management SQLSTATE ' . $error->getCode());
                $_SESSION['flash'] = ['type' => 'error', 'text' => 'Chưa lưu được thay đổi. Hãy thử lại.'];
            }
            $this->redirect($link($page));
        }
        $directory = $users->directory($search, $role, $page);
        $page = $directory['page'];
        $pageTitle = 'Quản lý tài khoản';
        require __DIR__ . '/../views/account/manage.php';
    }
}
