<?php
if (!isset($today, $form, $editing)) exit;
require __DIR__ . '/layout/header.php';
$greenUrl = 'index.php?action=green';
?>
<section class="green-page">
    <?php if ($editing): ?>
        <div class="green-kicker">Lịch Xanh · Lịch học của bạn</div>
        <h1>Nhập lịch học,<br>nhận <em>thẻ xanh</em> <?= GreenController::mailReady() ? 'mỗi tối' : 'cho buổi tới' ?>.</h1>
        <?php if (!$id): ?>
            <div class="green-box">
                <h2>Chuẩn bị cho buổi học tiếp theo</h2>
                <p>Chọn ca học để xem gợi ý mang ly, mượn cốc và theo dõi số ngày bạn dùng ly cá nhân.</p>
                <a class="green-btn" href="<?= $greenUrl ?>&amp;signin=1">Đăng nhập để tạo lịch</a>
            </div>
        <?php else: ?>
            <form class="green-box green-form" method="post" action="<?= $greenUrl ?>&amp;edit=1">
                <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                <input type="hidden" name="operation" value="save">
                <?php if ($error): ?><div role="alert" class="flash error"><?= e($error) ?></div><?php endif ?>
                <div class="green-fields">
                    <label>Cơ sở học
                        <select name="campus" required>
                            <option value="">Chọn cơ sở HUTECH</option>
                            <?php foreach (GreenController::CAMPUSES as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $form['campus'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <label>Khu vực ở trọ
                        <select name="ward" required>
                            <option value="">Chọn phường</option>
                            <?php foreach (GreenController::WARDS as $ward): ?>
                                <option <?= $form['ward'] === $ward ? 'selected' : '' ?>><?= e($ward) ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <label>Email nhận thẻ xanh
                        <input type="email" name="email" maxlength="254" required autocomplete="email"
                            placeholder="Nhập email của bạn" value="<?= e($form['email']) ?>">
                    </label>
                </div>
                <fieldset>
                    <legend>Ca học trong tuần</legend>
                    <?php foreach (GreenController::DAYS as $number => $weekday): ?>
                        <div class="green-day">
                            <b><?= $number === 7 ? 'CN' : 'Thứ ' . ($number + 1) ?></b>
                            <?php foreach (GreenController::SLOTS as $i => $slot): ?>
                                <?php $code = $number . '-' . $i; ?>
                                <label>
                                    <input type="checkbox" name="shifts[]" value="<?= $code ?>"
                                        aria-label="<?= e($weekday . ' ' . $slot) ?>"
                                        <?= in_array($code, $shifts, true) ? 'checked' : '' ?>>
                                    <span><?= e($slot) ?></span>
                                </label>
                            <?php endforeach ?>
                        </div>
                    <?php endforeach ?>
                </fieldset>
                <label class="green-consent">
                    <input type="checkbox" name="consent" value="1" required <?= $schedule && !$error ? 'checked' : '' ?>>
                    Tôi đồng ý cho Sống Ít Nhựa lưu email, cơ sở, khu vực và ca học để gửi thẻ xanh.
                </label>
                <div class="green-actions">
                    <button class="green-btn">Lưu lịch học</button>
                    <?php if ($schedule): ?><a href="<?= $greenUrl ?>">Quay lại thẻ</a><?php endif ?>
                </div>
                <small>Chỉ lưu khu vực, không lưu địa chỉ cụ thể.</small>
            </form>
            <?php if ($schedule): ?>
                <form method="post" action="<?= $greenUrl ?>" onsubmit="return confirm('Xóa lịch và email nhận thẻ? Lịch sử mang ly vẫn được giữ.')">
                    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                    <button class="green-remove" name="operation" value="remove">Xóa lịch và ngừng nhận thẻ</button>
                </form>
            <?php endif ?>
        <?php endif ?>
    <?php else: ?>
        <div class="green-top">
            <div class="green-kicker">Thẻ xanh · <?= e(GreenController::DAYS[$day->format('N')]) ?>, <?= $day->format('d/m') ?></div>
            <a href="<?= $greenUrl ?>&amp;edit=1">Sửa lịch học ↗</a>
        </div>
        <h1><?= $offset === 1 ? 'Ngày mai' : 'Buổi học tới' ?> bạn <em>nên mang ly.</em></h1>
        <p class="green-meta"><?= e(GreenController::CAMPUSES[$form['campus']]) ?> · <?= e(implode(' + ', $slots)) ?></p>
        <?php if ($form['ward'] !== 'Khu vực khác'): ?>
            <p class="green-route">Từ <?= e($form['ward']) ?> đến trường · <?= count($slots) > 1
                ? 'Bạn có nhiều ca học. Nhớ mang thêm bình nước để dùng cả ngày.'
                : 'Đặt ly sạch cạnh ba lô trước khi ra khỏi nhà.' ?></p>
        <?php endif ?>
        <article class="green-box">
            <small>Trước ca <?= e(mb_strtolower($slots[0])) ?></small>
            <h2>Quán A · 4 phút đi bộ</h2>
            <p>Mang ly cá nhân để giảm 3.000đ cho mỗi thức uống.</p>
            <span class="green-tag">Ưu đãi minh họa</span>
        </article>
        <article class="green-box">
            <small>Giờ nghỉ giữa buổi</small>
            <h2>Chỗ rửa bình</h2>
            <p>Tầng trệt tòa nhà học · Hỏi nhân viên tại cơ sở trước khi sử dụng.</p>
            <span class="green-tag">Chờ kiểm tra</span>
        </article>
        <article class="green-box green-product">
            <?php if ($product): ?>
                <?php if ($product['image']): ?><img src="<?= e($product['image']) ?>" alt=""><?php endif ?>
                <div>
                    <small>Cần đồ thay thế?</small>
                    <h2><a href="index.php?action=detail&amp;id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></h2>
                    <form method="post" action="index.php?action=add" data-cart-add>
                        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <button class="green-btn light">Thêm vào giỏ ＋</button>
                    </form>
                </div>
                <strong><?= money($product['price']) ?></strong>
            <?php else: ?>
                <a href="index.php#products">Xem các sản phẩm thay thế →</a>
            <?php endif ?>
        </article>
        <div class="green-top">
            <a href="index.php?action=cups">Quên mang ly? Mượn cốc tại quầy →</a>
        </div>
        <form class="green-report" method="post" action="<?= $greenUrl ?>">
            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
            <input type="hidden" name="operation" value="checkin">
            <div class="green-kicker">Ghi nhận hôm nay · <?= $today->format('d/m') ?></div>
            <div class="green-actions">
                <?php foreach (['1' => 'Hôm nay mình có mang ly', '0' => 'Không mang'] as $answer => $label): ?>
                    <?php $selected = $stats['answer'] !== null && (int) $stats['answer'] === $answer; ?>
                    <button class="green-btn <?= $selected || ($stats['answer'] === null && $answer) ? '' : 'light' ?>"
                        name="brought" value="<?= $answer ?>" aria-pressed="<?= $selected ? 'true' : 'false' ?>">
                        <?= $selected ? '✓ ' : '' ?><?= e($label) ?>
                    </button>
                <?php endforeach ?>
            </div>
            <p>Tuần này bạn đã mang ly <b><?= (int) $stats['carried'] ?> ngày</b>.</p>
        </form>
        <small>Quán, thời gian đi bộ, mức giảm và vị trí rửa bình là ví dụ minh họa.</small>
    <?php endif ?>
    <?php if ($id && !GreenController::mailReady()): ?>
        <p class="green-note">Bạn có thể xem thẻ tại đây. Tính năng gửi email tự động chưa bật.</p>
    <?php endif ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>