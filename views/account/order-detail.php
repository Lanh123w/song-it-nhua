<?php
require __DIR__ . '/../layout/header.php';

$statusDetails = [
    'pending' => [
        'label' => 'Chờ shop xác nhận',
        'title' => 'Đơn hàng đã được đặt',
        'description' => 'Shop đã nhận được thông tin đơn hàng của bạn.',
    ],
    'confirmed' => [
        'label' => 'Shop đã xác nhận',
        'title' => 'Shop đã xác nhận đơn hàng',
        'description' => 'Đơn hàng đã được shop tiếp nhận và xác nhận.',
    ],
    'preparing' => [
        'label' => 'Shop đang chuẩn bị hàng',
        'title' => 'Shop đang chuẩn bị đơn hàng',
        'description' => 'Shop đang đóng gói và chuẩn bị đơn hàng để bàn giao.',
    ],
    'shipped' => [
        'label' => 'Đã bàn giao cho đơn vị vận chuyển',
        'title' => 'Đơn hàng đã được bàn giao',
        'description' => 'Đơn hàng đã rời shop và được bàn giao cho đơn vị vận chuyển.',
    ],
    'shipping' => [
        'label' => 'Đang vận chuyển',
        'title' => 'Đơn hàng đang được vận chuyển',
        'description' => 'Đơn hàng đang trên đường giao đến bạn.',
    ],
    'out_for_delivery' => [
        'label' => 'Đang giao hàng',
        'title' => 'Shipper đang giao hàng',
        'description' => 'Đơn hàng đang được giao đến địa chỉ của bạn.',
    ],
    'delivered' => [
        'label' => 'Giao hàng thành công',
        'title' => 'Đã giao hàng thành công',
        'description' => 'Đơn hàng đã được giao đến bạn.',
    ],
    'completed' => [
        'label' => 'Đơn hàng hoàn tất',
        'title' => 'Đơn hàng đã hoàn tất',
        'description' => 'Đơn hàng đã được giao thành công và hoàn tất.',
    ],
    'cancelled' => [
        'label' => 'Đã hủy',
        'title' => 'Đơn hàng đã bị hủy',
        'description' => 'Đơn hàng đã được cập nhật sang trạng thái đã hủy.',
    ],
];
$currentStatus = $statusDetails[$order['status']] ?? [
    'label' => $order['status'],
    'title' => $order['status'],
    'description' => 'Trạng thái đơn hàng được cập nhật từ shop.',
];
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng',
    'bank_transfer' => 'Chuyển khoản',
    'e_wallet_demo' => 'Ví điện tử',
];
$statusHistory = $order['status_history'] ?? [];
$hasPlacedEvent = false;
foreach ($statusHistory as $historyItem) {
    if ($historyItem['status'] === 'pending') {
        $hasPlacedEvent = true;
        break;
    }
}
if (!$hasPlacedEvent) {
    array_unshift($statusHistory, [
        'status' => 'pending',
        'created_at' => $order['created_at'],
    ]);
}
$trackingEvents = array_reverse($statusHistory);

$lastEvent = $statusHistory
    ? $statusHistory[count($statusHistory) - 1]
    : null;
?>

<section class="admin-page order-tracking-page">
    <a class="back-link" href="index.php?action=purchase-history">← Lịch sử mua hàng</a>
    <div class="admin-heading order-heading">
        <div>
            <span class="eyebrow">THEO DÕI ĐƠN HÀNG</span>
            <h1>Đơn hàng <em>#<?= (int) $order['id'] ?></em></h1>
            <p>Đặt lúc <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
        </div>
    </div>

    <section class="order-tracking"
        data-order-tracking
        data-order-id="<?= (int) $order['id'] ?>"
        data-status-url="index.php?action=my-order-status&amp;id=<?= (int) $order['id'] ?>">
        <div class="tracking-summary <?= $order['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
            <span class="tracking-summary-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/>
                    <path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v9"/>
                </svg>
            </span>
            <div class="tracking-summary-copy">
                <span class="tracking-eyebrow">TRẠNG THÁI ĐƠN HÀNG</span>
                <h2>
                    <span class="status-badge status-<?= e($order['status']) ?> large-status" data-order-current>
                        <?= e($currentStatus['label']) ?>
                    </span>
                </h2>
                <p data-current-description><?= e($currentStatus['description']) ?></p>
            </div>
            <div class="tracking-summary-meta">
                <span class="tracking-sync" data-sync-status>
                    Shop cập nhật · đồng bộ mỗi 5 giây
                </span>
                <span class="tracking-updated">
                    Cập nhật lần cuối
                    <time data-last-update>
                        <?= $lastEvent ? e(date('d/m/Y H:i', strtotime($lastEvent['created_at']))) : 'Đang đồng bộ' ?>
                    </time>
                </span>
                <button class="tracking-toggle" type="button"
                    data-status-toggle="customer"
                    data-show-label="Hiện tiến trình"
                    data-hide-label="Ẩn tiến trình"
                    aria-expanded="true"
                    aria-controls="customer-order-progress-<?= (int) $order['id'] ?>">
                    Ẩn tiến trình
                </button>
            </div>
        </div>

        <div id="customer-order-progress-<?= (int) $order['id'] ?>" class="tracking-details" data-status-panel>
            <?php require __DIR__ . '/../orders/_status-flow.php'; ?>
            <div class="tracking-divider"></div>
            <div class="tracking-history-heading">
                <h3>Lịch sử đơn hàng</h3>
                <span data-tracking-count><?= count($trackingEvents) ?> mốc cập nhật</span>
            </div>
            <ol class="tracking-events" data-tracking-events>
                <?php foreach ($trackingEvents as $index => $event): ?>
                    <?php
                    $eventStatus = $event['status'];
                    $eventDetails = $statusDetails[$eventStatus] ?? [
                        'title' => $eventStatus,
                        'description' => 'Trạng thái đơn hàng được cập nhật từ shop.',
                    ];
                    ?>
                    <li class="tracking-event <?= $index === 0 ? 'is-latest' : '' ?> <?= $eventStatus === 'cancelled' ? 'is-cancelled' : '' ?>"
                        data-status-event="<?= e($eventStatus) ?>">
                        <span class="tracking-event-marker" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <?php if ($eventStatus === 'pending'): ?>
                                    <path d="M7 3.75h10a2 2 0 0 1 2 2v14.5H5V5.75a2 2 0 0 1 2-2Z"/>
                                    <path d="M9 3.75v3m6-3v3M8.5 11h7m-7 4h5"/>
                                <?php elseif ($eventStatus === 'confirmed'): ?>
                                    <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/>
                                    <path d="m8.5 12 2.2 2.2 4.8-4.8M4.5 7.8 12 12l7.5-4.2"/>
                                <?php elseif (in_array($eventStatus, ['preparing', 'shipped'], true)): ?>
                                    <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/>
                                    <path d="M4.5 7.8 12 12l7.5-4.2M12 12v9"/>
                                    <?php if ($eventStatus === 'shipped'): ?>
                                        <path d="M8 15h8m-3-3 3 3-3 3"/>
                                    <?php endif; ?>
                                <?php elseif (in_array($eventStatus, ['shipping', 'out_for_delivery'], true)): ?>
                                    <path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"/>
                                    <circle cx="7.5" cy="18" r="1.8"/>
                                    <circle cx="18" cy="18" r="1.8"/>
                                <?php elseif ($eventStatus === 'cancelled'): ?>
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="m9 9 6 6m0-6-6 6"/>
                                <?php else: ?>
                                    <path d="M3.5 11 12 4l8.5 7v9h-17z"/>
                                    <path d="m8.5 14 2.2 2.2 4.8-4.8"/>
                                <?php endif; ?>
                            </svg>
                        </span>
                        <span class="tracking-event-copy">
                            <span class="tracking-event-title">
                                <b data-status-title><?= e($eventDetails['title']) ?></b>
                                <?php if ($index === 0): ?>
                                    <small data-latest-tag>Mới nhất</small>
                                <?php endif; ?>
                            </span>
                            <p data-status-description><?= e($eventDetails['description']) ?></p>
                            <time data-status-time>
                                <?= e(date('d/m/Y H:i', strtotime($event['created_at']))) ?>
                            </time>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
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
                    </div>
                    <strong><?= money($item['subtotal']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="summary-total">
                <span>Tổng cộng</span>
                <strong><?= money($order['total_amount']) ?></strong>
            </div>
        </div>

        <div class="order-detail-card">
            <h2>Thông tin nhận hàng</h2>
            <dl class="customer-info">
                <dt>Người nhận</dt>
                <dd><?= e($order['customer_name']) ?></dd>
                <dt>Số điện thoại</dt>
                <dd><?= e($order['phone']) ?></dd>
                <dt>Địa chỉ</dt>
                <dd><?= e($order['address']) ?></dd>
                <dt>Thanh toán</dt>
                <dd><?= e($paymentLabels[$order['payment_method'] ?? 'cod'] ?? 'Khác') ?></dd>
            </dl>
        </div>
    </div>
</section>

<script src="assets/js/order-progress.js?v=1" defer></script>
<script src="assets/js/order-tracking.js?v=3" defer></script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
