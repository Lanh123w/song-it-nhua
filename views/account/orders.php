<?php
require __DIR__ . '/../layout/header.php';

$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng',
    'bank_transfer' => 'Chuyển khoản (demo)',
    'e_wallet_demo' => 'Ví điện tử (demo)',
];
?>

<section class="admin-page purchase-history">
    <div class="admin-heading">
        <div>
            <span class="eyebrow">TÀI KHOẢN CỦA BẠN</span>
            <h1>Lịch sử <em>mua hàng</em></h1>
            <p>Xem lại các đơn hàng bạn đã đặt và trạng thái xử lý.</p>
        </div>
        <a class="button button-dark" href="index.php">← Tiếp tục mua sắm</a>
    </div>

    <?php if (!$orders): ?>
        <div class="empty-state">
            <span>○</span>
            <h3>Bạn chưa có đơn hàng nào</h3>
            <p>Các đơn đặt khi đăng nhập sẽ được lưu tại đây.</p>
            <a class="button button-primary" href="index.php">Khám phá sản phẩm</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-hover align-middle orders-table">
                <thead>
                    <tr>
                        <th>MÃ ĐƠN</th>
                        <th>NGÀY ĐẶT</th>
                        <th>THANH TOÁN</th>
                        <th>TỔNG TIỀN</th>
                        <th>TRẠNG THÁI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <a class="order-id" href="index.php?action=my-order&id=<?= (int) $order['id'] ?>">
                                    #<?= (int) $order['id'] ?>
                                </a>
                            </td>
                            <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                            <td><?= e($paymentLabels[$order['payment_method'] ?? 'cod'] ?? 'Khác') ?></td>
                            <td><b><?= money($order['total_amount']) ?></b></td>
                            <td>
                                <span class="status-badge status-<?= e($order['status']) ?>">
                                    <?= e($statusLabels[$order['status']] ?? ($order['status'] !== '' ? $order['status'] : 'Chưa xác định')) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
