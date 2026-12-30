<?php
require __DIR__ . '/../layout/header.php';
$cancelled = $order['status'] === 'cancelled';
$commission = $cancelled ? 0 : array_sum(array_column($order['items'], 'commission'));
$currentStatusKnown = array_key_exists($order['status'], $labels);
$currentStatusLabel = $currentStatusKnown
    ? $labels[$order['status']]
    : ($order['status'] !== '' ? $order['status'] : 'Chưa xác định');
?>

<section class="admin-page">
    <a class="back-link" href="index.php?action=orders">← Danh sách đơn hàng</a>
    <div class="admin-heading order-heading">
        <div>
            <span class="eyebrow">CHI TIẾT ĐƠN HÀNG</span>
            <h1>Đơn hàng <em>#<?= (int) $order['id'] ?></em></h1>
            <p>Đặt lúc <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
        </div>
        <span class="status-badge status-<?= e($order['status']) ?> large-status">
            <?= e($currentStatusLabel) ?>
        </span>
    </div>

    <section class="order-progress-panel" data-order-id="<?= (int) $order['id'] ?>">
        <div class="order-progress-heading">
            <div>
                <h2>Tiến trình xử lý</h2>
            </div>
            <button class="tracking-toggle" type="button"
                data-status-toggle="shop"
                data-show-label="Hiện tiến trình"
                data-hide-label="Ẩn tiến trình"
                aria-expanded="true"
                aria-controls="shop-order-progress-<?= (int) $order['id'] ?>">
                Ẩn tiến trình
            </button>
        </div>
        <div id="shop-order-progress-<?= (int) $order['id'] ?>" data-status-panel>
            <?php require __DIR__ . '/../orders/_status-flow.php'; ?>
        </div>
    </section>

    <div class="order-detail-layout">
        <div class="order-detail-card">
            <h2>Sản phẩm đã đặt</h2>
            <?php foreach ($order['items'] as $item): ?>
                <div class="order-detail-row">
                    <div>
                        <b><?= e($item['product_name']) ?></b>
                        <small><?= money($item['price']) ?> × <?= (int) $item['quantity'] ?></small>
                        <small>Hoa hồng <?= e((float) $item['commission_rate']) ?>% ·
                            <?= money($cancelled ? 0 : $item['commission']) ?>
                        </small>
                    </div>
                    <strong><?= money($item['subtotal']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="summary-total">
                <span>Tổng cộng</span>
                <strong><?= money($order['total_amount']) ?></strong>
            </div>
            <a class="commission-line" href="index.php?action=commissions#commission-<?= (int) $order['id'] ?>">
                <span>Hoa hồng liên kết ↗</span>
                <strong><?= money($commission) ?></strong>
            </a>
        </div>

        <div class="order-detail-card">
            <h2>Thông tin giao hàng</h2>
            <dl class="customer-info">
                <dt>Người nhận</dt>
                <dd><?= e($order['customer_name']) ?></dd>
                <dt>Số điện thoại</dt>
                <dd><?= e($order['phone']) ?></dd>
                <dt>Địa chỉ</dt>
                <dd><?= e($order['address']) ?></dd>
            </dl>
            <p><strong>Payment method:</strong>
                <?= e(match ($order['payment_method'] ?? 'cod') {
                    'bank_transfer' => 'Bank transfer (demo)',
                    'e_wallet_demo' => 'E-wallet (demo)',
                    default => 'Cash on delivery',
                }) ?>
            </p>
            <form class="status-form" method="post" action="index.php?action=order-status">
                <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                <label>
                    Cập nhật trạng thái
                    <select name="status">
                        <?php if ($currentStatusKnown): ?>
                            <option value="<?= e($order['status']) ?>" selected>
                                <?= e($currentStatusLabel) ?> (hiện tại)
                            </option>
                        <?php else: ?>
                            <option value="" selected disabled>Trạng thái chưa xác định</option>
                        <?php endif; ?>
                        <?php foreach ($allowedNextStatuses as $status): ?>
                            <option value="<?= e($status) ?>"><?= e($labels[$status]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="button button-primary">Lưu trạng thái</button>
            </form>
            <?php if (!$currentStatusKnown || !empty($order['status_needs_repair'])): ?>
                <p class="order-status-recovery" role="alert">
                    <?php if ($currentStatusKnown): ?>
                        Phát hiện dữ liệu trạng thái không hợp lệ; đang hiển thị bước gần nhất có thể khôi phục từ lịch sử.
                    <?php else: ?>
                        Không thể xác định trạng thái hiện tại của đơn hàng.
                    <?php endif; ?>
                    Hãy chạy <code>upgrade_order_status.sql</code> để đồng bộ cấu trúc và dữ liệu trước khi cập nhật tiếp.
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
