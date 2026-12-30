<?php
if (!defined('CUP_PAGE') || !SessionHelper::canOperateCounter()) {
    exit;
}
?>
<div class="cup-cols operator-grid">
    <article class="scan-panel">
        <small>GIAO DỊCH TẠI QUẦY</small>
        <h2>Quét mã sinh viên</h2>
        <form method="post" action="<?= e($url) ?>" id="station-form">
            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
            <select name="op" hidden aria-label="Thao tác">
                <option value="issue">Giao cốc</option>
                <option value="return">Nhận lại cốc</option>
                <option value="redeem">Dùng mã giảm 5.000đ</option>
            </select>
            <div class="scan-actions" role="group" aria-label="Thao tác">
                <button type="button" data-op="issue" aria-pressed="true">Giao cốc</button>
                <button type="button" data-op="return" aria-pressed="false">Nhận trả</button>
                <button type="button" data-op="redeem" aria-pressed="false">Ưu đãi</button>
            </div>
            <label for="student-code">Mã QR</label>
            <div class="token-line">
                <input id="student-code" name="token" maxlength="12" pattern="[a-fA-F0-9]{12}"
                    required autocomplete="off" placeholder="Quét hoặc nhập 12 ký tự">
                <button type="button" id="scan">Mở camera</button>
            </div>
            <video muted playsinline hidden aria-label="Camera quét mã QR"></video>
            <p role="status" id="scan-status" aria-live="polite"></p>
            <fieldset id="borrower-fields">
                <legend>Thông tin người mượn</legend>
                <label>Họ tên
                    <input name="borrower_name" maxlength="120" placeholder="Họ và tên sinh viên" autocomplete="off" required>
                </label>
                <div class="student-line">
                    <label>MSSV
                        <input name="student_id" maxlength="40" placeholder="Mã sinh viên" autocomplete="off" required>
                    </label>
                    <label>Số điện thoại
                        <input name="borrower_phone" type="tel" inputmode="numeric" autocomplete="off"
                            pattern="[0-9]{10}" minlength="10" maxlength="10" required placeholder="10 chữ số">
                    </label>
                </div>
            </fieldset>
            <label id="pick-cup">Mã in trên cốc
                <select name="cup" required>
                    <option value="">Chọn cốc</option>
                    <?php foreach ($stock as $item): ?>
                        <?php if ($item['state'] === 'out' || ($item['state'] === 'clean' && $item['station'] == $place)): ?>
                            <option data-kind="<?= $item['state'] === 'out' ? 'return' : 'issue' ?>"
                                value="<?= e($item['code']) ?>"><?= e($item['code']) ?></option>
                        <?php endif ?>
                    <?php endforeach ?>
                </select>
            </label>
            <button id="confirm-cup" disabled>Xác nhận giao cốc</button>
        </form>
    </article>
    <aside class="desk-side">
        <article class="pair-panel">
            <svg class="desk-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <rect x="12" y="4" width="24" height="40" rx="5"/>
                <path d="M20 9h8M21 39h6M17 21v-5h5m4 0h5v5m0 4v5h-5m-4 0h-5v-5M16 23h16"/>
            </svg>
            <small id="pair-state">CHƯA KẾT NỐI</small>
            <h2>Máy quét điện thoại</h2>
            <div id="pair-code" class="pair-qr"></div>
            <p id="pair-status" role="status">Ghép nối điện thoại để quét mã sinh viên. Hồ sơ sẽ hiện trên máy tính này.</p>
            <button type="button" id="connect-phone">Kết nối điện thoại</button>
        </article>
        <article class="station-card">
            <small>MÃ QUẦY CHO SINH VIÊN</small>
            <h2><?= e(Cup::PLACES[$place]) ?></h2>
            <div data-station class="cup-qr"></div>
            <p>Sinh viên quét mã này để tạo lượt mượn.</p>
            <a download="quay-<?= $place ?>.svg" id="save-qr">↓ Tải mã quầy</a>
        </article>
    </aside>
</div>
<article>
    <h2>Cốc chờ rửa tại quầy</h2>
    <?php
    $washing = array_filter($stock, static fn($item) =>
        $item['state'] === 'washing' && (int) $item['station'] === $place
    );
    ?>
    <p><?= $washing ? 'Xác nhận sau khi rửa, khử khuẩn và làm khô cốc.' : 'Không có cốc chờ rửa.' ?></p>
    <?php foreach ($washing as $item): ?>
        <form class="cup-row" method="post" action="<?= e($url) ?>">
            <?php cupFields('clean') ?>
            <input type="hidden" name="version" value="<?= (int) $item['version'] ?>">
            <b><?= e($item['code']) ?></b>
            <button name="cup" value="<?= e($item['code']) ?>">Đã vệ sinh xong</button>
        </form>
    <?php endforeach ?>
</article>
<?php foreach (['Đang cho mượn' => $loans, 'Lịch sử gần đây' => $loanHistory] as $heading => $entries): ?>
    <article>
        <h2><?= e($heading) ?> · <?= count($entries) ?></h2>
        <?php if (!$entries): ?>
            <p>Chưa có lượt mượn nào.</p>
        <?php endif ?>
        <?php foreach ($entries as $loan): ?>
            <div class="cup-row loan-entry">
                <b><?= e($loan['cup'] ?: 'Chờ giao') ?></b>
                <div>
                    <strong><?= e($loan['borrower_name'] ?: 'Chưa ghi tên') ?></strong>
                    <div>MSSV <?= e($loan['student_id'] ?: '—') ?> · <?= e($loan['borrower_phone'] ?: '—') ?></div>
                </div>
                <div>
                    <?= e(Cup::PLACES[$loan['origin']]) ?>
                    <div><?= e($loan['issued'] ?: $loan['requested']) ?></div>
                </div>
                <span class="role-label">
                    <?= $loan['returned'] ? 'Đã trả ' . e($loan['returned']) : ($loan['issued'] ? 'Đang mượn' : 'Chờ nhận') ?>
                </span>
            </div>
        <?php endforeach ?>
    </article>
<?php endforeach ?>
