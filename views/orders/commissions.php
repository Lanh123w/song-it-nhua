<?php
if (!class_exists('SessionHelper') || !SessionHelper::isAdmin()) {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../layout/header.php';
$stages = [
    'received' => 'Đã nhận',
    'due' => 'Chờ đối tác trả',
    'pending' => 'Đơn đang xử lý',
    'cancelled' => 'Đã hủy',
];
?>

<section class="admin-page commissions">
    <div class="admin-heading">
        <div>
            <span class="eyebrow">TIẾP THỊ LIÊN KẾT</span>
            <h1>Hoa hồng <em>đối tác</em></h1>
            <p>Tổng hoa hồng các đơn chưa hủy, gồm cả dự kiến
                <strong><?= money(array_sum($totals)) ?></strong>
            </p>
        </div>
        <a class="button button-dark" href="index.php?action=orders">Quản lý đơn hàng</a>
    </div>

    <div class="commission-totals">
        <?php foreach ($totals as $key => $amount): ?>
            <div>
                <?= e($stages[$key]) ?>
                <strong><?= money($amount) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <p>Chỉ tính đơn ghi nhận trên web. Tỷ lệ ban đầu là dữ liệu minh họa.
        Khi đối tác đã chuyển tiền, hãy xác nhận từng đơn hoàn tất bên dưới.</p>

    <?php if (!$orders): ?>
        <p>Chưa có đơn hàng.</p>
    <?php endif; ?>
    <?php foreach ($orders as $id => $order): ?>
        <article class="commission-row">
            <details id="commission-<?= (int) $id ?>">
                <summary>
                    <span>#<?= (int) $id ?> · <?= e($order['name']) ?>
                        <small><?= e(date('d/m/Y H:i', strtotime($order['date']))) ?></small>
                    </span>
                    <span><?= money($order['total']) ?>
                        <small><?= e($labels[$order['status']] ?? $order['status']) ?></small>
                    </span>
                    <span class="commission-value">
                        <?= money($order['commission']) ?>
                        <small><?= e($stages[$order['stage']]) ?></small>
                    </span>
                </summary>
                <?php foreach ($order['items'] as $item): ?>
                    <div class="commission-line">
                        <span><?= e($item['product_name']) ?> × <?= (int) $item['quantity'] ?>
                            <small><?= money($item['subtotal']) ?> × <?= e((float) $item['commission_rate']) ?>%</small>
                        </span>
                        <strong><?= money($order['stage'] === 'cancelled' ? 0 : $item['earned']) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="commission-line">
                    <a class="text-link" href="index.php?action=order&id=<?= (int) $id ?>">Chi tiết đơn ↗</a>
                    <?php if ($order['received_at']): ?>
                        <small>Đã nhận lúc <?= gmdate('H:i d/m/Y', strtotime($order['received_at'] . ' UTC') + 7 * 3600) ?></small>
                    <?php elseif ($order['stage'] === 'due'): ?>
                        <form method="post" action="index.php?action=commissions"
                            onsubmit="return confirm('Đã nhận <?= money($order['commission']) ?> cho đơn #<?= (int) $id ?>?')">
                            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                            <input type="hidden" name="order_id" value="<?= (int) $id ?>">
                            <button class="button button-dark" type="submit">Xác nhận đã nhận</button>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
