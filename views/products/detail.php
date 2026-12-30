<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="detail-layout">
    <div class="detail-image tone-<?= (int) $product['id'] % 4 ?>">
        <?php if ($product['image']): ?>
            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
        <?php else: ?>
            <span class="product-symbol">✳</span>
            <span class="image-caption">MADE WITH CARE</span>
        <?php endif; ?>
    </div>

    <div class="detail-copy">
        <a class="back-link" href="index.php">← Quay lại cửa hàng</a>
        <span class="eyebrow"><?= e($product['category_name'] ?? 'Sống Ít Nhựa') ?></span>
        <h1><?= e($product['name']) ?></h1>
        <p>Sản phẩm liên kết. Sống Ít Nhựa có thể nhận hoa hồng từ đối tác mà bạn không phải trả thêm phí.</p>
        <p class="detail-price"><?= money($product['price']) ?></p>
        <p class="detail-description"><?= nl2br(e($product['description'])) ?></p>
        <p class="detail-stock">
            <span></span>
            <?= (int) $product['stock'] > 0
                ? 'Còn ' . (int) $product['stock'] . ' sản phẩm'
                : 'Sản phẩm tạm hết hàng' ?>
        </p>

        <form method="post" action="index.php?action=add" data-cart-add>
            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button class="button button-primary" <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>>
                Thêm vào giỏ <span>+</span>
            </button>
        </form>

        <div class="detail-perks">
            <span>✳ Đóng gói cẩn thận</span>
            <span>✳ Giao hàng toàn quốc</span>
            <span>✳ Đổi trả trong 7 ngày</span>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
