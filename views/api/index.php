<?php
if (!class_exists(SessionHelper::class) || !SessionHelper::isAdmin()) {
    http_response_code(403);
    if (class_exists(SessionHelper::class)) {
        $pageTitle = 'Không có quyền truy cập';
        require __DIR__ . '/../errors/403.php';
    }
    exit;
}
require __DIR__ . '/../layout/header.php';
?>
<section class="container py-4">
    <h1>Thử REST API sản phẩm</h1>
    <p>Gửi yêu cầu và xem mã trạng thái cùng dữ liệu JSON trả về. POST, PUT và DELETE yêu cầu đăng nhập admin và token CSRF.</p>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Method</th><th>Đường dẫn</th><th>Chức năng</th><th>Kết quả</th></tr></thead>
            <tbody>
                <tr><td>GET</td><td><code>index.php?action=api</code></td><td>Danh sách sản phẩm (100 sản phẩm/trang; thêm <code>&amp;page=2</code>)</td><td>200</td></tr>
                <tr><td>GET</td><td><code>index.php?action=api&amp;id=2</code></td><td>Xem một sản phẩm</td><td>200 / 404</td></tr>
                <tr><td>POST</td><td><code>index.php?action=api</code></td><td>Thêm sản phẩm bằng JSON</td><td>201 / 400</td></tr>
                <tr><td>PUT</td><td><code>index.php?action=api&amp;id=2</code></td><td>Cập nhật toàn bộ sản phẩm bằng JSON</td><td>200 / 400 / 404</td></tr>
                <tr><td>DELETE</td><td><code>index.php?action=api&amp;id=2</code></td><td>Xóa sản phẩm</td><td>200 / 404</td></tr>
            </tbody>
        </table>
    </div>
    <p>Tên, giá và tồn kho là bắt buộc. Danh mục và ảnh có thể là <code>null</code>; ảnh là đường dẫn, không phải tệp tải lên. Mỗi lần PUT cần gửi đầy đủ dữ liệu.</p>
    <?php if (!SessionHelper::isAdmin()): ?><p class="alert alert-info">Bạn có thể thử GET. Hãy đăng nhập bằng tài khoản admin để thay đổi sản phẩm.</p><?php endif; ?>
    <form id="api-form" data-token="<?= csrf() ?>">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="api-method">Method</label><select class="form-select" id="api-method"><option>GET</option><option>POST</option><option>PUT</option><option>DELETE</option></select></div>
            <div class="col-md-3"><label class="form-label" for="api-id">ID sản phẩm (nếu cần)</label><input class="form-control" id="api-id" type="number" min="1"></div>
            <div class="col-md-3"><label class="form-label" for="api-page">Trang (GET danh sách)</label><input class="form-control" id="api-page" type="number" min="1" value="1"></div>
            <div class="col-12"><label class="form-label" for="api-body">Body JSON (POST / PUT)</label><textarea class="form-control font-monospace" id="api-body" rows="9">{
  "name": "Sản phẩm mẫu",
  "description": "Mô tả sản phẩm",
  "price": 50000,
  "stock": 10,
  "category_id": null,
  "image": null
}</textarea></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Gửi yêu cầu</button></div>
        </div>
    </form>
    <h2 class="h4 mt-4">Kết quả <span id="api-status" aria-live="polite"></span></h2>
    <pre id="api-result" class="bg-light p-3 rounded" style="white-space:pre-wrap;overflow-wrap:anywhere" aria-live="polite">Chưa gửi yêu cầu.</pre>
</section>
<script src="assets/js/api-demo.js"></script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
