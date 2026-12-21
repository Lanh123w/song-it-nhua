<?php if (!defined('CUP_PAGE') || !SessionHelper::isAdmin()) exit; ?>
<div class="cup-cols">
<article>
    <small><?= e(Cup::PLACES[$place]) ?></small>
    <h2>Xử lý tại quầy</h2>
    <form method="post" action="<?= e($url) ?>" id="station-form">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <label>Thao tác<select name="op">
            <option value="issue">Giao cốc</option><option value="return">Nhận lại cốc</option><option value="redeem">Dùng mã giảm 5.000đ</option>
        </select></label>
        <label>Mã của sinh viên<input name="token" maxlength="12" pattern="[a-fA-F0-9]{12}" required autocomplete="off" placeholder="Quét QR hoặc nhập 12 ký tự"></label>
        <button type="button" class="plain" id="scan">Quét mã QR</button>
        <video muted playsinline hidden></video><p role="status" id="scan-status"></p>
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
<?php foreach ($loans as $l): ?><div class="cup-row"><b><?= e($l['cup']) ?></b><span><?= e(Cup::PLACES[$l['origin']]) ?></span><?= e($l['issued']) ?></div><?php endforeach ?>
</article>
