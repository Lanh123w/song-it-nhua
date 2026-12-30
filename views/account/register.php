<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="form-page auth-page">
    <a class="back-link" href="index.php">← Quay lại cửa hàng</a>
    <span class="eyebrow">SỐNG ÍT NHỰA</span>
    <h1>Tạo <em>tài khoản</em></h1>

    <form class="checkout-form" method="post" action="index.php?action=register">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <?php foreach ($errors as $error): ?>
            <div class="flash error" role="alert"><?= e($error) ?></div>
        <?php endforeach; ?>

        <label>
            Tên đăng nhập
            <input name="username" required minlength="3" maxlength="40"
                pattern="[a-zA-Z0-9_.-]+" autocomplete="username"
                value="<?= e($form['username'] ?? '') ?>">
        </label>
        <label>
            Họ tên
            <input name="fullname" required minlength="2" maxlength="120"
                autocomplete="name" value="<?= e($form['fullname'] ?? '') ?>">
        </label>
        <label>
            MSSV <small>(có thể bổ sung sau)</small>
            <input name="student_id" maxlength="40" autocomplete="off"
                value="<?= e($form['student_id'] ?? '') ?>">
        </label>
        <label>
            Số điện thoại <small>(có thể bổ sung sau)</small>
            <input name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10"
                autocomplete="tel-national" placeholder="10 chữ số" value="<?= e($form['phone'] ?? '') ?>">
        </label>
        <label>
            Mật khẩu
            <input type="password" name="password" required minlength="8" maxlength="255"
                autocomplete="new-password">
        </label>
        <label>
            Xác nhận mật khẩu
            <input type="password" name="password_confirmation" required minlength="8"
                maxlength="255" autocomplete="new-password">
        </label>
        <button class="button button-primary">Đăng ký <span>↗</span></button>
        <p class="auth-switch">
            Đã có tài khoản?
            <a href="index.php?action=login">Đăng nhập</a>
        </p>
    </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
