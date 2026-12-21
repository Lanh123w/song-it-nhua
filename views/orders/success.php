<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="success-card">
    <div class="success-icon">✓</div>
    <span class="eyebrow">MỌI ĐIỀU ĐÃ SẴN SÀNG</span>
    <h1>Cảm ơn bạn <em>đã chọn điều lành.</em></h1>
    <p>
        Đơn hàng <b>#<?= (int) $orderId ?></b> của bạn đã được ghi nhận thành công.
        Sống Ít Nhựa sẽ sớm liên hệ để xác nhận giao hàng.
    </p>
    <a class="button button-primary" href="index.php?action=my-order&id=<?= (int) $orderId ?>">
        Theo dõi đơn hàng <span>↗</span>
    </a>
    <a class="button button-dark" href="index.php">
        Tiếp tục mua sắm <span>↗</span>
    </a>
    <div class="success-decoration">✳</div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
