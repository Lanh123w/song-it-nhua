<?php
$content = ob_get_clean();
$version = hash('sha256', $content);
if ($syncPage) {
    $layout = ob_get_clean();
    header('X-Cart-Count: ' . (int) $cartCount);
    if (hash_equals($version, $_SERVER['HTTP_X_VIEW_VERSION'] ?? '')
        && (string) ($currentUser['id'] ?? 0) === ($_SERVER['HTTP_X_VIEW_USER'] ?? '')) {
        http_response_code(204);
        exit;
    }
    echo $layout;
}
echo $content;
?>
<template id="live-version" data-version="<?= $version ?>"></template>
</main>
<?php if (empty($_SERVER['HTTP_X_PAGE_UPDATE'])): ?>
<div id="pixel-pet-wrapper" aria-hidden="true">
  <div id="pixel-pet-sprite">
    <svg viewBox="0 -5 24 26" width="60" height="60" shape-rendering="geometricPrecision" xmlns="http://www.w3.org/2000/svg">
      <!-- Viá»n Ä‘en tá»•ng thá»ƒ -->
      <path fill="#1b1410" d="
        M12 1h2v2h1v1h2v1h2v2h1v6h1v3h-1v2h-1v2h-3v1h-4v-1h-2v1H6v-1H5v-2H3v-1H2v-3h1V8h1V6h2V5h2V3h2V2h2V1z
      "/>
      <!-- Chá»m tÃ³c trÃªn Ä‘áº§u -->
      <path fill="#9c7e5d" d="M12 2h1v3h-2V4h1V2zm-3 2h1v2H8V5h1V4zm5 1h1v2h-1V5z"/>
      <path fill="#c2a37d" d="M12 2h1v1h-1V2zM9 4h1v1H9V4z"/>
      <!-- ThÃ¢n lÃ´ng nÃ¢u -->
      <path fill="#7a6045" d="
        M6 6h12v13H6V6zm-1 2h1v9H5V8zm13 0h1v9h-1V8z
      "/>
      <!-- Máº£ng sÃ¡ng trÃªn Ä‘á»‰nh Ä‘áº§u -->
      <path fill="#9c7e5d" d="M7 6h10v2H7V6zm-1 2h2v2H6V8z"/>
      <path fill="#cbb08e" d="M7 8h1v2H7V8z"/>
          <defs>
            <linearGradient id="sprout-left" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#b5e77b"/>
              <stop offset=".55" stop-color="#71b94f"/>
              <stop offset="1" stop-color="#367d3f"/>
            </linearGradient>
            <linearGradient id="sprout-right" x1="1" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#c1ec86"/>
              <stop offset=".55" stop-color="#80c65a"/>
              <stop offset="1" stop-color="#408747"/>
            </linearGradient>
            <linearGradient id="sprout-stem" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0" stop-color="#28623a"/>
              <stop offset=".48" stop-color="#79bd50"/>
              <stop offset="1" stop-color="#315f36"/>
            </linearGradient>
          </defs>
          <g class="pet-sprout">
            <path d="M12 7C12.1 5.4 11.8 3.7 12 1.7" fill="none" stroke="#244c32" stroke-width="2.8" stroke-linecap="round"/>
            <path d="M12 2C8.4 1.7 5.4.1 4.8-3.8 7.9-4.4 10.7-3.1 12-1.1Z" fill="url(#sprout-left)" stroke="#315f36" stroke-width=".55" stroke-linejoin="round"/>
            <path d="M12 2C15.6 1.7 18.6.1 19.2-3.8 16.1-4.4 13.3-3.1 12-1.1Z" fill="url(#sprout-right)" stroke="#315f36" stroke-width=".55" stroke-linejoin="round"/>
            <path d="M12 1.3C9.6.8 7.3-.6 5.6-3.3M12 1.3c2.4-.5 4.7-1.9 6.4-4.6" fill="none" stroke="#d4f19f" stroke-width=".55" stroke-linecap="round"/>
            <path d="M12 1.7C10.8.8 9.6-.1 8.3-.8M12 1.7c1.2-.9 2.4-1.8 3.7-2.5" fill="none" stroke="#4d9147" stroke-width=".45" stroke-linecap="round" opacity=".9"/>
            <path d="M12 6.6V2.1" fill="none" stroke="url(#sprout-stem)" stroke-width="1.15" stroke-linecap="round"/>
            <path d="M12 6.1V2.7" fill="none" stroke="#a6d96b" stroke-width=".28" stroke-linecap="round" opacity=".8"/>
          </g>
      <!-- KhuÃ´n máº·t mÃ u kem -->
      <path fill="#ebd3be" d="M8 9h8v8H8V9z"/>
      <path fill="#cfa98e" d="M8 9h2v1H8V9zm6 0h2v1h-2V9zm-6 7h8v1H8v-1z"/>
      <!-- ÄÃ´i máº¯t Ä‘en -->
      <path fill="#18181b" d="M9 12h2v2H9v-2zm5 0h2v2h-2v-2z"/>
      <!-- MÃ¡ há»“ng -->
      <path fill="#f28b96" d="M8 14h2v2H8v-2zm6 0h2v2h-2v-2z"/>
      <!-- Tay trÃ¡i & pháº£i -->
      <g class="pet-arm-left">
        <path fill="#1b1410" d="M3 13h3v4H3v-4z"/>
        <path fill="#8c6f52" d="M4 14h2v2H4v-2z"/>
      </g>
      <g class="pet-arm-right">
        <path fill="#1b1410" d="M18 13h3v4h-3v-4z"/>
        <path fill="#8c6f52" d="M18 14h2v2h-2v-2z"/>
      </g>
      <!-- ChÃ¢n trÃ¡i & pháº£i -->
      <g class="pet-foot-left">
        <path fill="#1b1410" d="M6 19h5v2H6v-2z"/>
        <path fill="#8c6f52" d="M7 19h3v1H7v-1z"/>
      </g>
      <g class="pet-foot-right">
        <path fill="#1b1410" d="M13 19h5v2h-5v-2z"/>
        <path fill="#8c6f52" d="M14 19h3v1h-3v-1z"/>
      </g>
    </svg>
  </div>
  <div id="pixel-pet-shadow"></div>
</div>
<div id="pixel-pet-pointer" aria-hidden="true">
  <svg viewBox="0 0 20 24" xmlns="http://www.w3.org/2000/svg">
    <path d="M2 1.5v18l4.8-4.7 3.2 7.1 3.1-1.4-3.1-7.1H17z"
      fill="#fff" stroke="#24332d" stroke-width="1.5" stroke-linejoin="round"/>
  </svg>
</div>
<div class="pixel-pet-controls" id="pixel-pet-controls">
  <button class="pixel-pet-toggle" id="pixel-pet-toggle" type="button" aria-expanded="false" aria-controls="pixel-pet-size-panel" aria-label="Điều chỉnh kích thước pet">🐾</button>
  <div class="pixel-pet-size-panel" id="pixel-pet-size-panel" hidden>
    <button class="pixel-pet-visibility" id="pixel-pet-visibility" type="button" aria-pressed="true">Tắt pet</button>
    <span class="pixel-pet-picker-label">Chọn pet</span>
    <div class="pixel-pet-choices" id="pixel-pet-switcher" role="group" aria-label="Chọn pet">
      <button type="button" data-pet="panda" aria-label="Gấu trúc" title="Gấu trúc">🐼</button>
      <button type="button" data-pet="mushroom" aria-label="Nấm đỏ" title="Nấm đỏ">🍄</button>
      <button type="button" data-pet="chick" aria-label="Gà con" title="Gà con">🐥</button>
      <button type="button" data-pet="fox" aria-label="Cáo" title="Cáo">🦊</button>
      <button type="button" data-pet="fluffy" aria-label="Bé lông nâu" title="Bé lông nâu">🧸</button>
      <button type="button" data-pet="bunny" aria-label="Thỏ kem" title="Thỏ kem">🐰</button>
    </div>
    <label for="pixel-pet-size">Kích thước <output id="pixel-pet-size-value">60</output> px</label>
    <input id="pixel-pet-size" type="range" min="36" max="180" step="2" value="60">
  </div>
</div>
<?php endif; ?>

<footer class="site-footer" id="footer">
    <div class="footer-content" id="about">
        <div class="footer-about">
            <a class="brand footer-brand" href="index.php" aria-label="Sống Ít Nhựa, trang chủ">
                <img class="brand-logo" src="assets/images/moc-mau-logo.svg" alt="Sống Ít Nhựa">
            </a>
            <p>Những lựa chọn có thể tái sử dụng giúp giảm rác thải nhựa mỗi ngày. Cùng bắt đầu từ những thay đổi nhỏ.</p>
        </div>
        <nav class="footer-column" aria-label="Khám phá">
            <h2>Khám phá</h2>
            <a href="index.php#products">Sản phẩm</a>
            <a href="index.php?action=green">Lịch Xanh</a>
            <a href="index.php#about">Về chúng mình</a>
            <a href="index.php?action=cart">Giỏ hàng</a>
        </nav>
        <nav class="footer-column" aria-label="Tài khoản">
            <h2>Tài khoản</h2>
            <?php if ($currentUser): ?>
                <a href="index.php?action=purchase-history">Lịch sử mua hàng</a>
            <?php else: ?>
                <a href="index.php?action=login">Đăng nhập</a>
                <a href="index.php?action=register">Tạo tài khoản</a>
            <?php endif; ?>
            <?php if (SessionHelper::isAdmin()): ?>
                <a href="index.php?action=accounts">Quản lý tài khoản</a>
                <a href="index.php?action=api-demo">API sản phẩm</a>
                <a href="index.php?action=orders">Quản lý đơn hàng</a>
                <a href="index.php?action=categories">Quản lý danh mục</a>
            <?php endif; ?>
        </nav>
        <div class="footer-column footer-message">
            <h2>Cùng sống ít nhựa</h2>
            <p>Mang bình cá nhân, dùng túi vải và ưu tiên những món đồ có thể sử dụng nhiều lần.</p>
            <a href="index.php#products">Tìm lựa chọn của bạn <span aria-hidden="true">↗</span></a>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> Sống Ít Nhựa.</span>
        <span>Cùng nhau giảm rác thải nhựa.</span>
    </div>
</footer>

<script src="assets/js/interactions.js" defer></script>
<script src="assets/js/store.js?v=3" defer></script>
<script src="assets/js/cart.js?v=5" defer></script>
<script src="assets/js/order-progress.js?v=2" defer></script>
<script src="assets/js/order-tracking.js?v=4" defer></script>
<script src="assets/js/api-demo.js?v=2" defer></script>
<script src="assets/js/cups/qrcode.js" defer></script>
<script src="assets/js/cups/jsQR.js" defer></script>
<script src="assets/js/cups/ui.js?v=4" defer></script>
<script src="assets/js/cups/bridge.js?v=4" defer></script>
<script src="assets/js/commission.js?v=1" defer></script>
<script src="assets/js/live.js?v=3" defer></script>
<script src="assets/js/pixel-pet-chibi.js?v=3" defer></script>
<script src="assets/js/pixel-pet-bunny.js?v=4" defer></script>
<script src="assets/js/pixel-pet.js?v=23" defer></script>
</body>
</html>
