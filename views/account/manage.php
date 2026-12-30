<?php
if (!class_exists(SessionHelper::class) || !SessionHelper::isAdmin()) {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../layout/header.php';
?>
<section class="cups directory">
    <div class="cup-intro">
        <div>
            <small>QUẢN TRỊ · SỐNG ÍT NHỰA</small>
            <h1>Quản lý tài khoản</h1>
            <p>Nhân viên phụ trách quầy cốc. Quản trị viên có toàn quyền quản lý cửa hàng và tài khoản.</p>
        </div>
    </div>
    <article>
        <form class="people-search" action="index.php" method="get">
            <input type="hidden" name="action" value="accounts">
            <input name="q" type="search" placeholder="Tìm họ tên, tên đăng nhập hoặc MSSV"
                aria-label="Tìm tài khoản" maxlength="120" value="<?= e($search) ?>">
            <select name="role" aria-label="Lọc vai trò">
                <option value="">Tất cả vai trò</option>
                <?php foreach (User::ROLES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $role === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select>
            <button>Tìm kiếm</button>
        </form>
        <p><?= $directory['total'] ?> tài khoản · Trang <?= $page ?> / <?= $directory['pages'] ?></p>
        <?php foreach ($directory['rows'] as $row): ?>
            <div class="person-row">
                <div>
                    <strong><?= e($row['fullname']) ?></strong>
                    <div>@<?= e($row['username']) ?> <?= $row['student_id'] ? ' · ' . e($row['student_id']) : '' ?></div>
                </div>
                <span class="role-label <?= e($row['role']) ?>"><?= e(User::ROLES[$row['role']]) ?></span>
                <?php if ((int) $row['id'] === $actor): ?>
                    <em>Tài khoản của bạn</em>
                <?php else: ?>
                    <form method="post" action="<?= e($link($page)) ?>" class="role-editor"
                        data-person="<?= e($row['username']) ?>">
                        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                        <input type="hidden" name="target_id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="expected" value="<?= e($row['role']) ?>">
                        <select name="new_role" aria-label="Vai trò của <?= e($row['username']) ?>">
                            <?php foreach (User::ROLES as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $row['role'] === $value ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                        <button name="operation" value="role">Lưu quyền</button>
                        <button name="operation" value="delete" class="danger" aria-label="Xóa tài khoản <?= e($row['username']) ?>">Xóa</button>
                    </form>
                <?php endif ?>
            </div>
        <?php endforeach ?>
        <nav class="people-pages" aria-label="Trang tài khoản">
            <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">← Trước</a><?php endif ?>
            <?php if ($page < $directory['pages']): ?><a href="<?= e($link($page + 1)) ?>">Sau →</a><?php endif ?>
        </nav>
    </article>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>