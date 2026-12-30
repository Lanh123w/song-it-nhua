<?php if (!defined('CUP_PAGE') || !SessionHelper::isAdmin()) exit; ?>
<div class="cup-cols">
<article>
    <small><?= e(Cup::PLACES[$place]) ?></small>
    <h2>Xử lý tại quầy</h2>
    <button type="button" id="connect-phone">Kết nối điện thoại</button>
    <div id="pair-code" class="pair-qr"></div>
    <p id="pair-status" class="cup-camera-help" role="status">Ghép nối một lần, sau đó bấm Quét và gửi trên điện thoại để xem hồ sơ tại đây.</p>
    <form method="post" action="<?= e($url) ?>" id="station-form">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <label>Thao tác<select name="op">
            <option value="issue">Giao cốc</option><option value="return">Nhận lại cốc</option><option value="redeem">Dùng mã giảm 5.000đ</option>
        </select></label>
        <label>Mã của sinh viên<input name="token" maxlength="12" pattern="[a-fA-F0-9]{12}" required autocomplete="off" placeholder="Quét QR hoặc nhập 12 ký tự"></label>
        <button type="button" class="plain" id="scan">Quét bằng camera máy này</button>
        <p class="cup-camera-help">Bạn cũng có thể nhập mã 12 ký tự của sinh viên.</p>
        <video muted playsinline hidden aria-label="Camera quét mã QR"></video><p role="status" id="scan-status" aria-live="polite"></p>
        <fieldset id="borrower-fields">
            <legend>Thông tin người mượn</legend>
            <label>Họ tên<input name="borrower_name" maxlength="120" autocomplete="name" required></label>
            <label>MSSV<input name="student_id" maxlength="40" autocomplete="off" required></label>
            <label>Số điện thoại<input name="borrower_phone" type="tel" inputmode="numeric" autocomplete="tel-national" pattern="[0-9]{10}" minlength="10" maxlength="10" required placeholder="10 chữ số"></label>
        </fieldset>
        <label id="pick-cup">Mã in trên cốc<select name="cup" required>
            <option value="">Chọn cốc</option>
            <?php foreach ($stock as $item): if ($item['state']==='out' || ($item['state']==='clean' && $item['station']==$place)): ?>
            <option data-kind="<?= $item['state']==='out'?'return':'issue' ?>" value="<?= e($item['code']) ?>"><?= e($item['code']) ?></option>
            <?php endif; endforeach ?>
        </select></label>
        <button id="confirm-cup">Xác nhận giao cốc</button>
    </form>
</article>
<article><small>MÃ ĐẶT TẠI QUẦY</small><h2><?= e(Cup::PLACES[$place]) ?></h2>
    <div data-station class="cup-qr"></div>
    <p>Sinh viên quét mã để mở đúng quầy. Khi chạy trên localhost, mã chỉ mở được trên máy đang chạy web.</p>
    <a class="cup-btn" download="quay-<?= $place ?>.svg" id="save-qr">Tải mã quầy</a>
</article>
</div>
<article><h2>Cốc chờ rửa tại quầy</h2><p>Chỉ xác nhận sau khi rửa, khử khuẩn và làm khô cốc.</p>
<?php foreach ($stock as $item): if ($item['state']==='washing' && $item['station']==$place): ?>
<form class="cup-row" method="post" action="<?= e($url) ?>"><?php cupFields('clean') ?>
    <input type="hidden" name="version" value="<?= (int)$item['version'] ?>">
    <b><?= e($item['code']) ?></b><button name="cup" value="<?= e($item['code']) ?>">Đã vệ sinh xong</button>
</form>
<?php endif; endforeach ?></article>
<article><h2>Đang cho mượn · <?= count($loans) ?> cốc</h2>
<?php foreach ($loans as $l): ?><div class="cup-row"><b><?= e($l['cup']) ?></b><span><?= e($l['borrower_name'] ?: 'Chưa có tên') ?> · MSSV <?= e($l['student_id'] ?: '—') ?> · <?= e($l['borrower_phone'] ?: '—') ?></span><span><?= e(Cup::PLACES[$l['origin']]) ?> · <?= e($l['issued']) ?></span></div><?php endforeach ?>
</article>
<article><h2>Lịch sử mượn gần đây</h2>
<?php if (!$loanHistory): ?><p>Chưa có lượt mượn nào.</p><?php endif ?>
<?php foreach ($loanHistory as $l): ?>
    <div class="cup-row">
        <b><?= e($l['cup'] ?: 'Chờ giao') ?></b>
        <span><?= e($l['borrower_name'] ?: 'Chưa ghi tên') ?> · MSSV <?= e($l['student_id'] ?: '—') ?> · <?= e($l['borrower_phone'] ?: '—') ?></span>
        <span><?= e(Cup::PLACES[$l['origin']]) ?> · <?= e($l['requested']) ?> · <?= $l['returned'] ? 'Đã trả '.e($l['returned']) : ($l['issued'] ? 'Đang mượn' : 'Đang chờ nhận') ?></span>
    </div>
<?php endforeach ?>
</article>
