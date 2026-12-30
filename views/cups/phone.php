<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Máy quét điện thoại · Sống Ít Nhựa</title>
    <link rel="stylesheet" href="assets/css/cups.css">
    <link rel="stylesheet" href="assets/css/desk.css?v=1">
</head>
<body class="phone-desk">
<main class="cups">
    <article>
        <small>SỐNG ÍT NHỰA · QUẦY MƯỢN TRẢ</small>
        <h2>Quét mã sinh viên</h2>
        <p role="status" id="phone-status">Đang ghép nối với máy tính…</p>
        <div class="viewfinder">
            <video hidden playsinline muted aria-label="Khung quét mã sinh viên"></video>
        </div>
        <button id="send-code" hidden>Quét và gửi</button>
        <button id="camera" disabled>Mở camera</button>
    </article>
</main>
<script src="assets/js/cups/jsQR.js"></script>
<script src="assets/js/cups/bridge.js?v=4"></script>
</body>
</html>
