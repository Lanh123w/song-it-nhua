<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="admin-page category-page">
    <a class="back-link" href="index.php">← Về cửa hàng</a>
    <div class="admin-heading">
        <div>
            <span class="eyebrow">GÓC CỦA NGƯỜI BÁN</span>
            <h1>Quản lý <em>danh mục</em></h1>
            <p>Tạo thêm nhóm sản phẩm để sắp xếp và lọc cửa hàng.</p>
        </div>
        <a class="button button-dark" href="index.php?action=create">+ Thêm sản phẩm</a>
    </div>

    <div class="category-admin-layout">
        <form class="category-create-card" method="post" action="index.php?action=category-store">
            <span class="category-icon">✳</span>
            <h2>Thêm danh mục mới</h2>
            <p>Ví dụ: Bình nước tái sử dụng, Túi vải, Dụng cụ ăn uống.</p>
            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
            <label for="category-name">Tên danh mục</label>
            <input class="form-control" id="category-name" name="name" maxlength="80"
                required placeholder="Nhập tên danh mục">
            <button class="button button-primary">Tạo danh mục <span>+</span></button>
        </form>

        <div class="category-list-card">
            <div class="category-list-heading">
                <div>
                    <span class="eyebrow">DANH MỤC HIỆN CÓ</span>
                    <h2><?= count($categories) ?> nhóm sản phẩm</h2>
                </div>
                <span class="category-total">✳</span>
            </div>

            <?php if (!$categories): ?>
                <p class="category-empty">
                    Chưa có danh mục nào. Tạo danh mục đầu tiên ở bên cạnh.
                </p>
            <?php else: ?>
                <div class="category-list">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-row">
                            <span class="category-row-icon">◌</span>
                            <div class="category-row-name">
                                <b><?= e($category['name']) ?></b>
                                <small><?= e($category['slug']) ?></small>
                            </div>
                            <span class="category-count">
                                <?= (int) $category['product_count'] ?> sản phẩm
                            </span>
                            <?php if ((int) $category['product_count'] === 0): ?>
                                <form method="post" action="index.php?action=category-delete"
                                    onsubmit="return confirm('Xóa danh mục này?')">
                                    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                                    <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                    <button class="category-delete"
                                        aria-label="Xóa <?= e($category['name']) ?>">×</button>
                                </form>
                            <?php else: ?>
                                <span class="category-protected"
                                    title="Chuyển sản phẩm sang danh mục khác trước khi xóa">
                                    Đang dùng
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
