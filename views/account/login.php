<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="form-page auth-page">
    <a class="back-link" href="index.php">← Quay lại cửa hàng</a>
    <span class="eyebrow">SỐNG ÍT NHỰA</span>
    <h1>Chào mừng <em>bạn trở lại</em></h1>

    <form class="checkout-form" method="post" action="index.php?action=login">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <label>
            Tên đăng nhập
            <input name="username" required maxlength="40" autocomplete="username">
        </label>
        <label>
            Mật khẩu
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button class="button button-primary">Đăng nhập <span>↗</span></button>
        <p class="auth-switch">
            Chưa có tài khoản?
            <a href="index.php?action=register">Đăng ký</a>
        </p>
    </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
