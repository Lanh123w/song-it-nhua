<?php
require __DIR__ . '/../layout/header.php';

?>

<section class="admin-page">
    <div class="admin-heading">
        <div>
            <span class="eyebrow">GÓC CỦA NGƯỜI BÁN</span>
            <h1>Quản lý <em>đơn hàng</em></h1>
            <p>Theo dõi các đơn hàng và cập nhật trạng thái giao hàng.</p>
        </div>
        <a class="button button-dark" href="index.php?action=commissions">Xem hoa hồng</a>
    </div>

    <?php if (!$orders): ?>
        <div class="empty-state">
            <span>◌</span>
            <h3>Chưa có đơn hàng nào</h3>
            <p>Đơn hàng mới sẽ xuất hiện ở đây sau khi khách hoàn tất thanh toán.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-hover align-middle orders-table">
                <thead>
                    <tr>
                        <th>MÃ ĐƠN</th>
                        <th>KHÁCH HÀNG</th>
                        <th>NGÀY ĐẶT</th>
                        <th>TỔNG TIỀN</th>
                        <th>TRẠNG THÁI</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <a class="order-id" href="index.php?action=order&id=<?= (int) $order['id'] ?>">
                                    #<?= (int) $order['id'] ?>
                                </a>
                            </td>
                            <td>
                                <b><?= e($order['customer_name']) ?></b>
                                <small><?= e($order['phone']) ?></small>
                            </td>
                            <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                            <td>
                                <b><?= money($order['total_amount']) ?></b>
                                <small>Hoa hồng <?= money($order['commission']) ?></small>
                            </td>
                            <td>
                                <span class="status-badge status-<?= e($order['status']) ?>">
                                    <?= e($labels[$order['status']] ?? ($order['status'] !== '' ? $order['status'] : 'Chưa xác định')) ?>
                                </span>
                            </td>
                            <td>
                                <a class="text-link" href="index.php?action=order&id=<?= (int) $order['id'] ?>">
                                    Chi tiết ↗
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
