<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="form-page auth-page profile-page">
    <a class="back-link" href="index.php">← Quay lại cửa hàng</a>
    <?php if (SessionHelper::canOperateCounter()): ?>
        <span class="eyebrow"><?= e(User::ROLES[SessionHelper::getRole()]) ?></span>
        <h1>Hồ sơ <em>cá nhân</em></h1>
    <?php else: ?>
    <span class="eyebrow">THÔNG TIN MƯỢN CỐC</span>
    <h1>Hồ sơ <em>sinh viên</em></h1>
    <p class="profile-intro">Thông tin này giúp nhân viên nhận diện bạn nhanh khi quét mã mượn cốc.</p>

    <?php endif ?>
    <form class="checkout-form" method="post" action="index.php?action=profile">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <?php foreach ($errors as $error): ?>
            <div class="flash error" role="alert"><?= e($error) ?></div>
        <?php endforeach; ?>

        <label>
            Tên đăng nhập
            <input value="<?= e($profile['username']) ?>" readonly>
        </label>
        <label>
            Họ tên
            <input name="fullname" required minlength="2" maxlength="120" autocomplete="name"
                value="<?= e($form['fullname'] ?? '') ?>">
        </label>
        <label>
            MSSV <?= SessionHelper::canOperateCounter() ? '(nếu có)' : '' ?>
            <input name="student_id" <?= SessionHelper::canOperateCounter() ? '' : 'required' ?> minlength="4" maxlength="40" autocomplete="off"
                value="<?= e($form['student_id'] ?? '') ?>">
        </label>
        <label>
            Số điện thoại
            <input name="phone" type="tel" required inputmode="numeric" pattern="[0-9]{10}"
                minlength="10" maxlength="10" autocomplete="tel-national" placeholder="10 chữ số"
                value="<?= e($form['phone'] ?? '') ?>">
        </label>
        <button class="button button-primary">Lưu hồ sơ <span>↗</span></button>
    </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
