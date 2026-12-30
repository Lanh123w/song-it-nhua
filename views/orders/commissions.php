<?php
if (!class_exists('SessionHelper') || !SessionHelper::isAdmin()) {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../layout/header.php';
$stages = [
    'received' => 'Đã nhận',
    'due' => 'Chờ thanh toán',
    'pending' => 'Đơn đang xử lý',
    'cancelled' => 'Đã hủy',
];
$periods = ['day' => 'Ngày', 'month' => 'Tháng', 'year' => 'Năm'];
$visibleStages = $filters['stage'] === 'all'
    ? $totals
    : array_intersect_key($totals, [$filters['stage'] => true]);
$maximum = max(array_merge([1], array_values(array_map('array_sum', $chart))));
?>

<section class="admin-page commissions">
    <div class="admin-heading">
        <div>
            <span class="eyebrow">TIẾP THỊ LIÊN KẾT</span>
            <h1>Hoa hồng <em>đối tác</em></h1>
            <p>Tổng hoa hồng theo bộ lọc
                <strong><?= money(array_sum($totals)) ?></strong>
            </p>
        </div>
        <a class="button button-dark" href="index.php?action=orders">Quản lý đơn hàng</a>
    </div>

    <form action="index.php" method="get" class="commission-filters">
        <input type="hidden" name="action" value="commissions">
        <label>Thống kê theo
            <select name="period">
                <?php foreach ($periods as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $filters['period'] === $key ? 'selected' : '' ?>>
                        <?= $label ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Trạng thái
            <select name="stage">
                <option value="all">Tất cả trạng thái</option>
                <?php foreach ($totals as $key => $amount): ?>
                    <option value="<?= $key ?>" <?= $filters['stage'] === $key ? 'selected' : '' ?>>
                        <?= e($stages[$key]) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Từ ngày
            <input type="date" name="from" value="<?= e($filters['from']) ?>">
        </label>
        <label>Đến ngày
            <input type="date" name="to" value="<?= e($filters['to']) ?>">
        </label>
        <button class="button button-dark" type="submit">Áp dụng</button>
        <a class="text-link" href="index.php?action=commissions">Xóa bộ lọc</a>
    </form>

    <div class="commission-totals">
        <?php foreach ($visibleStages as $key => $amount): ?>
            <div class="series-<?= $key ?>">
                <?= e($stages[$key]) ?>
                <strong><?= money($amount) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <section class="commission-chart" aria-label="Biểu đồ hoa hồng">
        <h2>Hoa hồng theo <?= strtolower($periods[$filters['period']]) ?></h2>
        <p>Đã nhận theo ngày xác nhận tiền về. Chờ thanh toán theo ngày hoàn tất đơn.
            Đơn đang xử lý theo ngày đặt. Giờ Việt Nam.</p>
        <?php if ($filters['to'] && $filters['from'] > $filters['to']): ?>
            <p role="alert">Ngày bắt đầu phải trước hoặc trùng ngày kết thúc.</p>
        <?php elseif (!$chart): ?>
            <p>Chưa có hoa hồng trong khoảng thời gian và trạng thái đã chọn.</p>
        <?php else: ?>
            <div class="commission-bars" tabindex="0" aria-label="Các kỳ phát sinh hoa hồng">
                <?php foreach ($chart as $period => $values): ?>
                    <div class="commission-period">
                        <b><?= e(implode('/', array_reverse(explode('-', (string) $period)))) ?></b>
                        <div class="commission-track" aria-hidden="true">
                            <?php foreach ($visibleStages as $key => $_): ?>
                                <span class="series-<?= $key ?>"
                                    style="width: <?= 100 * $values[$key] / $maximum ?>%"></span>
                            <?php endforeach; ?>
                        </div>
                        <strong><?= money(array_sum($values)) ?></strong>
                        <?php if (count($visibleStages) > 1): ?>
                            <div class="commission-key">
                                <?php foreach ($values as $key => $value): ?>
                                    <span class="series-<?= $key ?>">
                                        <?= e($stages[$key]) ?> <?= money($value) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <h2>Chi tiết đơn hàng (<?= count($orders) ?>)</h2>
    <p>Tỷ lệ ban đầu là dữ liệu minh họa. Chỉ xác nhận khi đối tác đã chuyển tiền.</p>

    <?php if (!$orders): ?>
        <p>Không có đơn hàng phù hợp.</p>
    <?php endif; ?>
    <?php foreach ($orders as $id => $order): ?>
        <article class="commission-row">
            <details id="commission-<?= (int) $id ?>">
                <summary>
                    <span>#<?= (int) $id ?> · <?= e($order['name']) ?>
                        <small>Đặt <?= e(date('d/m/Y H:i', strtotime($order['date']))) ?></small>
                        <?php if (in_array($order['stage'], ['due', 'received'], true)): ?>
                            <small><?= $order['stage'] === 'received' ? 'Nhận tiền' : ($order['completed_at'] ? 'Hoàn tất' : 'Tạm tính theo ngày đặt') ?>
                                <?= e(date('d/m/Y', strtotime($order['report_date']))) ?>
                            </small>
                        <?php endif; ?>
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
                        <form method="post" action="<?= e($reportUrl) ?>"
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
