<?php
require __DIR__ . '/../layout/header.php';

$total = array_sum(array_map(
    fn ($item) => (float) $item['price'] * (int) $item['quantity'],
    $products
));
$errors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_errors']);
?>

<div class="page-heading">
    <a class="back-link" href="index.php?action=cart">← Quay lại giỏ hàng</a>
    <span class="eyebrow">CHỈ CÒN MỘT BƯỚC NHỎ</span>
    <h1>Hoàn tất <em>đơn hàng</em></h1>
</div>

<div class="checkout-layout">
    <form class="checkout-form" method="post" action="index.php?action=place-order">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <h2>Thông tin giao hàng</h2>

        <?php foreach ($errors as $error): ?>
            <div class="flash error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <label>
            Họ tên
            <input name="customer_name" required minlength="2" maxlength="120"
                autocomplete="name" placeholder="Tên người nhận">
        </label>
        <label>
            Số điện thoại
            <input name="phone" type="tel" required minlength="10" maxlength="10"
                pattern="[0-9]{10}" inputmode="numeric" autocomplete="tel"
                title="Enter exactly 10 digits" placeholder="0912345678">
        </label>
        <label>
            Địa chỉ
            <textarea name="address" required minlength="8" maxlength="500"
                autocomplete="street-address" rows="3"
                placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố"></textarea>
        </label>
        <fieldset class="payment-methods">
            <legend>Phương thức thanh toán</legend>
            <label class="payment-option">
                <input type="radio" name="payment_method" value="cod" checked>
                <span class="payment-option-copy">
                    <strong>Thanh toán khi nhận hàng</strong>
                    <small>Trả tiền mặt cho nhân viên giao hàng</small>
                </span>
            </label>
            <label class="payment-option">
                <input type="radio" name="payment_method" value="bank_transfer">
                <span class="payment-option-copy">
                    <strong>Chuyển khoản ngân hàng <em>Demo</em></strong>
                    <small>Mục demo, không phát sinh giao dịch thật</small>
                </span>
            </label>
            <label class="payment-option">
                <input type="radio" name="payment_method" value="e_wallet_demo">
                <span class="payment-option-copy">
                    <strong>Ví điện tử <em>Demo</em></strong>
                    <small>Mục demo, không kết nối ví thật</small>
                </span>
            </label>
            <p class="payment-demo-note">Phương thức demo chỉ được ghi nhận trong đơn hàng, không thu tiền.</p>
        </fieldset>
        <button class="button button-primary full-button">
            Xác nhận đặt hàng <span>↗</span>
        </button>
    </form>

    <aside class="order-summary">
        <span class="eyebrow">ĐƠN HÀNG CỦA BẠN</span>
        <h2>Những món <em>thân quen</em></h2>
        <?php foreach ($products as $product): ?>
            <div class="checkout-item">
                <span>
                    <?= e($product['name']) ?>
                    <b>× <?= (int) $product['quantity'] ?></b>
                </span>
                <strong><?= money($product['price'] * $product['quantity']) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="summary-total">
            <span>Tổng cộng</span>
            <strong><?= money($total) ?></strong>
        </div>
        <p class="secure-note">Đơn hàng được ghi nhận ngay sau khi bạn xác nhận.</p>
    </aside>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
