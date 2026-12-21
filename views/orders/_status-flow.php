<?php
$flowStatuses = array_keys($statusFlow);
$currentProgressIndex = array_search($order['status'], $flowStatuses, true);
$reachedProgressIndex = -1;

foreach ($order['status_history'] ?? [] as $historyItem) {
    $historyIndex = array_search($historyItem['status'], $flowStatuses, true);
    if ($historyIndex !== false) {
        $reachedProgressIndex = max($reachedProgressIndex, $historyIndex);
    }
}

if ($order['status'] !== 'cancelled' && $currentProgressIndex !== false) {
    $reachedProgressIndex = max($reachedProgressIndex, $currentProgressIndex);
}
if ($order['status'] === 'cancelled' && $reachedProgressIndex < 0) {
    $reachedProgressIndex = 0;
}

$progressCaption = $order['status'] === 'cancelled'
    ? 'Đã hủy sau bước: ' . ($statusFlow[$flowStatuses[$reachedProgressIndex]] ?? 'Chờ shop xác nhận')
    : 'Bước ' . ((int) $currentProgressIndex + 1) . ' / ' . count($flowStatuses)
        . ' · ' . ($statusFlow[$order['status']] ?? $order['status']);
?>
<p class="order-progress-caption" data-progress-caption><?= e($progressCaption) ?></p>
<div class="order-progress-scroll">
    <ol class="order-status-flow" data-status-flow>
        <?php foreach ($flowStatuses as $index => $status): ?>
            <?php
            $isCurrent = $order['status'] !== 'cancelled' && $index === $currentProgressIndex;
            $isComplete = $index < $reachedProgressIndex
                || ($order['status'] === 'cancelled' && $index === $reachedProgressIndex);
            $stepClass = $isCurrent ? 'is-current' : ($isComplete ? 'is-complete' : 'is-upcoming');
            ?>
            <li class="order-status-step <?= e($stepClass) ?>"
                data-progress-step="<?= e($status) ?>"
                <?= $isCurrent ? 'aria-current="step"' : '' ?>>
                <span class="order-status-marker" data-flow-marker aria-hidden="true">
                    <?= $isComplete ? '✓' : $index + 1 ?>
                </span>
                <span class="order-status-label"><?= e($statusFlow[$status]) ?></span>
                <?php if ($index < count($flowStatuses) - 1): ?>
                    <span class="order-status-arrow" aria-hidden="true">›</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
<p class="order-progress-cancelled" data-cancelled-note
    <?= $order['status'] === 'cancelled' ? '' : 'hidden' ?>>
    Đơn hàng đã được hủy. Các bước tiếp theo sẽ không tiếp tục.
</p>
