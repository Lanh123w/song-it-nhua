<?php
$syncPage = ($_SERVER['HTTP_X_PAGE_UPDATE'] ?? '') === 'sync';
if ($syncPage) {
    ob_start();
}
$pageTitle = $pageTitle ?? 'Sống Ít Nhựa';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$cartCount = array_sum($_SESSION['cart'] ?? []);
$currentUser = SessionHelper::user();
$currentAction = $_GET['action'] ?? 'list';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(mixed $value): string
{
    return number_format((float) $value, 0, ',', '.') . '₫';
}

function csrf(): string
{
    return htmlspecialchars(
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#087f73">
    <title><?= e($pageTitle) ?> · Sống Ít Nhựa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Noto+Serif:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/features.css">
    <link rel="stylesheet" href="assets/css/polish.css?v=20261209-payment">
    <link rel="stylesheet" href="assets/css/interactions.css">
    <link rel="stylesheet" href="assets/css/account.css">
    <link rel="stylesheet" href="assets/css/pixel-pet.css?v=23">
    <link rel="stylesheet" href="assets/css/responsive.css?v=20261209">
    <link rel="stylesheet" href="assets/css/hero-photo.css?v=1">
    <link rel="stylesheet" href="assets/css/site-layout.css?v=1">
    <link rel="stylesheet" href="assets/css/cups.css?v=4">
    <link rel="stylesheet" href="assets/css/desk.css?v=1">
    <link rel="stylesheet" href="assets/css/green.css?v=1">
    <link rel="stylesheet" href="assets/css/commission.css?v=1">
</head>
<body>
    <div class="announcement">
        <span>Giảm nhựa dùng một lần · Sống xanh mỗi ngày</span>
        <span>Cùng bắt đầu từ những lựa chọn nhỏ</span>
    </div>

    <header class="site-header">
        <a class="brand" href="index.php" aria-label="Sống Ít Nhựa, trang chủ">
            <img class="brand-logo" src="assets/images/moc-mau-logo.svg" alt="Sống Ít Nhựa - Cùng giảm rác thải nhựa">
        </a>
        <nav class="main-nav" aria-label="Điều hướng chính">
            <a <?= in_array($currentAction, ['list', 'detail'], true) ? 'class="active" aria-current="page"' : '' ?> href="index.php">Sản phẩm</a>
            <a <?= $currentAction === 'cups' ? 'class="active" aria-current="page"' : '' ?> href="index.php?action=cups"><?= SessionHelper::canOperateCounter() ? 'Quầy cốc' : 'Mượn cốc' ?></a>
            <a <?= $currentAction === 'green' ? 'class="active" aria-current="page"' : '' ?> href="index.php?action=green">Lịch Xanh</a>
            <a href="index.php#about">Về chúng mình</a>
            <?php if (SessionHelper::isAdmin()): ?>
                <a href="index.php?action=accounts" <?= $currentAction === 'accounts' ? 'aria-current="page" class="active"' : '' ?>>Tài khoản</a>
                <a <?= $currentAction === 'orders' ? 'class="active" aria-current="page"' : '' ?> href="index.php?action=orders">Đơn hàng</a>
                <a <?= $currentAction === 'commissions' ? 'class="active" aria-current="page"' : '' ?>
                    href="index.php?action=commissions">Hoa hồng</a>
                <a <?= in_array($currentAction, ['create', 'edit', 'categories'], true) ? 'class="active" aria-current="page"' : '' ?> href="index.php?action=categories">Quản lý</a>
            <?php endif; ?>
        </nav>
        <a class="cart-link" href="index.php?action=cart">
            <span class="cart-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.4L22 8H6"/>
                    <circle cx="10" cy="20" r="1"/>
                    <circle cx="18" cy="20" r="1"/>
                </svg>
            </span>
            <span>Giỏ hàng</span>
            <b data-cart-count><?= (int) $cartCount ?></b>
        </a>
        <div class="account-links">
            <?php if ($currentUser): ?>
                <span class="account-greeting"><?= e(User::ROLES[SessionHelper::getRole()] ?? "Thành viên") ?> · <?= e($currentUser['fullname'] ?? $currentUser['username'] ?? '') ?></span>
                <a href="index.php?action=profile"><?= SessionHelper::canOperateCounter() ? 'Hồ sơ' : 'Hồ sơ sinh viên' ?></a>
                <a href="index.php?action=purchase-history">Lịch sử mua hàng</a>
                <form method="post" action="index.php?action=logout">
                    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                    <button class="text-link">Đăng xuất</button>
                </form>
            <?php else: ?>
                <a href="index.php?action=login">Đăng nhập</a>
                <a href="index.php?action=register">Đăng ký</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="cart-notice" id="cart-notice" role="status" aria-live="polite" hidden></div>

    <main class="page-shell" data-action="<?= e($currentAction) ?>" data-user="<?= (int) ($currentUser['id'] ?? 0) ?>">
        <?php if ($flash): ?>
            <div class="flash <?= e($flash['type']) ?>" role="status">
                <?= e($flash['text']) ?>
            </div>
        <?php endif; ?>

<?php ob_start(); ?>
