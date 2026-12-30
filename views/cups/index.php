<?php
require __DIR__.'/../layout/header.php';
function cupFields(string $op, string $token=''): void { ?>
    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
    <input type="hidden" name="op" value="<?= e($op) ?>">
    <?php if ($token): ?><input type="hidden" name="token" value="<?= e($token) ?>"><?php endif ?>
<?php }
function cupQr(string $value): void { ?>
    <div class="cup-qr" data-qr="<?= e($value) ?>"></div>
    <strong class="cup-code"><?= e($value) ?></strong>
<?php } ?>
<section class="cups">
    <div class="cup-intro">
        <div><small>HUTECH &nbsp; / &nbsp; SỐNG ÍT NHỰA</small>
        <h1><?= $admin ? 'Quầy mượn trả cốc' : 'Mượn cốc, tích điểm' ?></h1>
        <p><?= $admin ? 'Chọn quầy đang làm việc trước khi quét mã.' : 'Mượn miễn phí, trả tại một trong hai quầy. Mỗi lần trả cốc được 1 điểm.' ?></p></div>
        <?php if (!$admin): ?>
        <div class="cup-score">
            <b><?= $total%5 ?> / 5 điểm</b>
            <div class="cup-meter"><?php for ($i=0;$i<5;$i++): ?><span class="<?= $i<$total%5?'earned':'' ?>"></span><?php endfor ?></div>
            Đủ 5 điểm, nhận mã giảm 5.000đ cho lần mua đồ uống tiếp theo.
        </div>
        <?php endif ?>
    </div>
    <div class="cup-places">
        <?php foreach (Cup::PLACES as $n=>$name): ?>
        <a href="index.php?action=cups&place=<?= $n ?>" <?= $place===$n?'aria-current="true"':'' ?>>
            <?= $place===$n?'✓ ':'' ?><?= e($name) ?> <span><?= $available[$n] ?> cốc sạch</span>
        </a>
        <?php endforeach ?>
    </div>
    <?php if ($admin): require __DIR__.'/counter.php'; else: ?>
    <div class="cup-cols">
        <article>
        <?php if (!$active): ?>
            <small>ĐIỂM NHẬN ĐÃ CHỌN</small>
            <h2><?= e(Cup::PLACES[$place]) ?></h2>
            <p>Tạo mã tại quầy, cung cấp họ tên, MSSV và số điện thoại cho nhân viên khi nhận cốc. Mã mượn không giữ chỗ.</p>
            <?php if (!$id): ?>
                <a class="cup-btn" href="<?= e($url) ?>&signin=1">Đăng nhập để mượn</a>
            <?php else: ?>
                <form action="<?= e($url) ?>" method="post"><?php cupFields('borrow') ?>
                <button <?= !$available[$place]?'disabled':'' ?>><?= $available[$place]?'Mượn cốc':'Hết cốc sạch' ?></button></form>
            <?php endif ?>
        <?php else: ?>
            <small><?= e(Cup::PLACES[$active['origin']]) ?></small>
            <h2><?= $active['issued']?'Đang mượn cốc '.e($active['cup']):'Chờ nhận cốc' ?></h2>
            <p><?= $active['issued']?'Đưa cốc và mã này cho nhân viên tại một trong hai quầy để trả cốc và nhận điểm.':'Đưa mã cho nhân viên tại quầy đã chọn. Muốn đổi quầy, hãy hủy mã rồi tạo lại.' ?></p>
            <?php cupQr($active['token']) ?>
            <form action="<?= e($url) ?>" method="post"><?php cupFields('reset-token',$active['token']) ?><button class="plain">Mất mã? Cấp lại mã mượn</button></form>
            <?php if (!$active['issued']): ?>
            <form action="<?= e($url) ?>" method="post"><?php cupFields('cancel',$active['token']) ?><button class="plain">Hủy yêu cầu</button></form>
            <?php endif ?>
            <a class="cup-refresh" href="<?= e($url) ?>">Cập nhật trạng thái</a>
        <?php endif ?>
        </article>
        <article>
            <small>VÍ ƯU ĐÃI</small><h2><?= $total ?> lần trả cốc</h2>
            <?php if (!$rewards || $rewards[0]['redeemed']): ?>
                <p>Còn <?= 5-$total%5 ?> lần trả để nhận ưu đãi tiếp theo. Mã tự xuất hiện tại đây khi đủ điểm.</p>
            <?php endif ?>
            <?php foreach ($rewards as $reward): if (!$reward['redeemed']): ?>
                <p>Giảm 5.000đ · Đưa mã này khi thanh toán tại quầy.</p>
                <?php cupQr($reward['token']) ?>
            <?php else: ?><p>Đã dùng ưu đãi 5.000đ · <?= e($reward['redeemed']) ?></p>
            <?php endif; endforeach ?>
        </article>
    </div>
    <?php if ($loans): ?>
    <article><h2>Lịch sử gần đây</h2>
    <?php foreach ($loans as $l): ?>
        <div class="cup-row"><b><?= e($l['cup'] ?: 'Chờ giao') ?></b>
            <span><?= e($l['requested']) ?> · <?= e(Cup::PLACES[$l['origin']]) ?></span>
            <?php if ($l['issued']): ?><span><?= e($l['borrower_name'] ?: 'Chưa ghi tên') ?> · MSSV <?= e($l['student_id'] ?: '—') ?> · <?= e($l['borrower_phone'] ?: '—') ?></span><?php endif ?>
            <span><?= $l['returned']?'Trả tại '.e(Cup::PLACES[$l['destination']]).' · '.e($l['returned']).' · +1 điểm':($l['issued']?'Đang mượn':'Đã tạo mã') ?></span>
        </div>
    <?php endforeach ?></article>
    <?php endif; endif ?>
</section>
<script src="assets/js/cups/qrcode.js"></script>
<?php if ($admin): ?><script src="assets/js/cups/jsQR.js"></script><?php endif ?>
<script src="assets/js/cups/ui.js?v=2"></script>
<?php if ($admin): ?>
    <script src="assets/js/cups/bridge.js"></script>
<?php endif ?>
<?php require __DIR__.'/../layout/footer.php'; ?>
