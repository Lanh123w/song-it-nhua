<?php
require __DIR__ . '/../layout/header.php';

$total = array_sum(array_map(
    fn ($item) => (float) $item['price'] * (int) $item['quantity'],
    $products
));
?>

<div class="page-heading">
    <a class="back-link" href="index.php">← Tiếp tục mua sắm</a>
    <span class="eyebrow">GIỎ HÀNG CỦA BẠN</span>
    <h1>Món lành <em>bạn đã chọn</em></h1>
</div>

<?php if (!$products): ?>
    <div class="empty-state cart-empty">
        <span>◌</span>
        <h3>Giỏ hàng đang trống.</h3>
        <p>Khám phá những sản phẩm giúp bạn giảm nhựa dùng một lần mỗi ngày.</p>
        <a class="button button-primary" href="index.php">
            Khám phá sản phẩm <span>↗</span>
        </a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-items">
            <div class="cart-table-head">
                <span>SẢN PHẨM</span>
                <span>GIÁ</span>
                <span>SỐ LƯỢNG</span>
                <span>TẠM TÍNH</span>
            </div>

            <form id="cart-update-form" method="post" action="index.php?action=update">
                <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                <?php foreach ($products as $product): ?>
                    <div class="cart-row">
                        <div class="cart-product">
                            <div class="mini-product tone-<?= (int) $product['id'] % 4 ?>">
                                <?php if ($product['image']): ?>
                                    <img src="<?= e($product['image']) ?>" alt="">
                                <?php else: ?>
                                    ✳
                                <?php endif; ?>
                            </div>
                            <div>
                                <b><?= e($product['name']) ?></b>
                                <small><?= e($product['description']) ?></small>
                                <button class="remove-link" type="submit"
                                    form="remove-product-<?= (int) $product['id'] ?>">Xóa</button>
                            </div>
                        </div>
                        <span class="cart-price"><?= money($product['price']) ?></span>
                        <input class="quantity-input" type="number"
                            name="quantity[<?= (int) $product['id'] ?>]"
                            value="<?= (int) $product['quantity'] ?>"
                            min="1" max="<?= (int) $product['stock'] ?>"
                            data-unit-price="<?= (float) $product['price'] ?>"
                            aria-label="Số lượng <?= e($product['name']) ?>">
                        <strong class="cart-line-total" aria-live="polite"><?= money($product['price'] * $product['quantity']) ?></strong>
                    </div>
                <?php endforeach; ?>
                <button class="text-link update-button">Cập nhật giỏ hàng ↗</button>
            </form>
            <?php foreach ($products as $product): ?>
                <form id="remove-product-<?= (int) $product['id'] ?>" method="post"
                    action="index.php?action=remove">
                    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                </form>
            <?php endforeach; ?>
        </div>

        <aside class="order-summary">
            <span class="eyebrow">TÓM TẮT ĐƠN HÀNG</span>
            <h2>Một lựa chọn <em>đẹp</em></h2>
            <div class="summary-line">
                <span>Tạm tính</span>
                <b id="cart-subtotal" aria-live="polite"><?= money($total) ?></b>
            </div>
            <div class="summary-line">
                <span>Giao hàng</span>
                <span>Được tính khi thanh toán</span>
            </div>
            <div class="summary-total">
                <span>Tổng cộng</span>
                <strong id="cart-grand-total" aria-live="polite"><?= money($total) ?></strong>
            </div>
            <a class="button button-primary full-button" href="index.php?action=checkout">
                Tiến hành đặt hàng <span>↗</span>
            </a>
            <p class="secure-note">✳ Gói hàng cẩn thận, gửi đi bằng sự quan tâm.</p>
        </aside>
    </div>
<?php endif; ?>

<?php if ($products): ?>
    <script src="assets/js/cart.js?v=4" defer></script>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
