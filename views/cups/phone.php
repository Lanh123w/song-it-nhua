<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Máy quét điện thoại · Sống Ít Nhựa</title>
    <link rel="stylesheet" href="assets/css/cups.css">
    <style>
        body { background: #f7faf4; margin: 16px; }
        main.cups { max-width: 460px; }
        .cups video { width: 100%; max-height: 45dvh; aspect-ratio: auto; object-fit: contain; border-radius: 16px; }
        .cups button { width: 100%; margin-top: 12px; }
        #send-code { font-size: 18px; min-height: 54px; touch-action: manipulation; }
        #phone-status { min-height: 3.2em; }
    </style>
</head>
<body>
<main class="cups">
    <article>
        <small>SỐNG ÍT NHỰA · QUẦY MƯỢN TRẢ</small>
        <h2>Máy quét điện thoại</h2>
        <p role="status" id="phone-status">Đang ghép nối với máy tính…</p>
        <video hidden playsinline muted></video>
        <button id="send-code" hidden>Quét và gửi</button>
        <button id="camera" disabled>Mở camera</button>
    </article>
</main>
<script src="assets/js/cups/jsQR.js"></script>
<script src="assets/js/cups/bridge.js?v=3"></script>
</body>
</html>
