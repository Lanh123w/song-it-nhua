<?php
require __DIR__ . '/../layout/header.php';
$editing = !empty($product['id']);
?>

<section class="form-page">
    <a class="back-link" href="index.php">← Quay lại cửa hàng</a>
    <span class="eyebrow">GÓC CỦA NGƯỜI BÁN</span>
    <a class="manage-categories-link" href="index.php?action=categories">
        + Quản lý danh mục
    </a>
    <h1><?= $editing ? 'Chỉnh sửa' : 'Thêm sản phẩm' ?> <em>mới</em></h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form class="checkout-form" enctype="multipart/form-data" method="post"
        action="index.php?action=<?= $editing ? 'save' : 'store' ?>">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
        <?php endif; ?>

        <label>
            Tên sản phẩm
            <input name="name" required maxlength="160" value="<?= e($product['name']) ?>">
        </label>
        <label>
            Hoa hồng đối tác (%)
            <input type="number" name="commission_rate" min="0" max="100" step="0.01"
                required placeholder="Ví dụ 8,5" value="<?= e($product['commission_rate'] ?? '') ?>">
            <small>Tỷ lệ mới chỉ áp dụng cho đơn đặt sau khi lưu.</small>
        </label>
        <label>
            Danh mục
            <select name="category_id" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"
                        <?= (string) ($product['category_id'] ?? '') === (string) $category['id']
                            ? 'selected'
                            : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Mô tả
            <textarea name="description" rows="3"><?= e($product['description']) ?></textarea>
        </label>
        <div class="form-row">
            <label>
                Giá bán (₫)
                <input type="number" name="price" required min="0" step="1000"
                    value="<?= e($product['price']) ?>">
            </label>
            <label>
                Số lượng tồn
                <input type="number" name="stock" required min="0" step="1"
                    value="<?= e($product['stock']) ?>">
            </label>
        </div>

        <output class="partner-rate" data-commission-preview aria-live="polite"></output>

        <?php if (!empty($product['image'])): ?>
            <p class="current-image">
                Ảnh hiện tại:
                <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
            </p>
        <?php endif; ?>

        <label>
            Ảnh sản phẩm (JPG, PNG, GIF, WEBP · tối đa 10 MB)
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
        </label>
        <button class="button button-primary">
            Lưu sản phẩm <span>↗</span>
        </button>
    </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
