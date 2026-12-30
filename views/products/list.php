<?php require __DIR__ . '/../layout/header.php'; ?>

<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> CÙNG GIẢM RÁC THẢI NHỰA</span>
        <h1>Giảm rác thải <em>nhựa</em><br>từ những lựa chọn <em>nhỏ.</em></h1>
        <p>Khám phá những đồ dùng có thể tái sử dụng, giúp hạn chế nhựa dùng một lần trong cuộc sống hằng ngày.</p>
        <a class="button button-dark" href="#products">
            Khám phá sản phẩm <span>↘</span>
        </a>
        <div class="hero-note">
            <span class="note-leaf">✳</span>
            <span>Mang theo và dùng lại<br><b>Cùng giảm nhựa dùng một lần</b></span>
        </div>
    </div>
    <a class="hero-art hero-photo" href="#products" aria-label="Khám phá sản phẩm có thể tái sử dụng">
        <img src="uploads/products/bamboo-water-bottle.jpg" alt="Bình nước dùng lại với vỏ tre" fetchpriority="high">
        <span class="hero-photo-label"><small>MỘT THAY ĐỔI NHỎ</small><strong>Dùng lại mỗi ngày</strong><span>Khám phá sản phẩm <span aria-hidden="true">↗</span></span></span>
    </a>
</section>

<div class="values-strip">
    <span>✳ GIẢM NHỰA DÙNG MỘT LẦN</span>
    <span>✳ ƯU TIÊN TÁI SỬ DỤNG</span>
    <span>✳ LỰA CHỌN CÓ Ý THỨC</span>
</div>

<section class="products-section" id="products">
    <div class="section-heading">
        <div>
            <span class="eyebrow">LỰA CHỌN GIẢM NHỰA</span>
            <h2>Sản phẩm <em>giảm nhựa</em></h2>
        </div>
        <span class="result-count"><?= $totalProducts ?> sản phẩm</span>
    </div>

    <form class="catalog-tools" method="get" action="index.php">
        <input type="hidden" name="action" value="list">
        <label class="search-box">
            <span>⌕</span>
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>"
                placeholder="Tìm theo tên sản phẩm..." aria-label="Tìm theo tên sản phẩm">
        </label>
        <div class="price-range">
            <label class="visually-hidden" for="min-price">Giá từ</label>
            <input class="form-control" id="min-price" type="number" name="min_price"
                min="0" step="1000" value="<?= $minimumPrice !== null ? e($minimumPrice) : '' ?>"
                placeholder="Giá từ" aria-label="Giá thấp nhất">
            <label class="visually-hidden" for="max-price">Đến giá</label>
            <input class="form-control" id="max-price" type="number" name="max_price"
                min="0" step="1000" value="<?= $maximumPrice !== null ? e($maximumPrice) : '' ?>"
                placeholder="Đến giá" aria-label="Giá cao nhất">
        </div>
        <select class="form-select" name="category" aria-label="Lọc theo danh mục">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($categories as $categoryItem): ?>
                <option value="<?= (int) $categoryItem['id'] ?>"
                    <?= $category === (string) $categoryItem['id'] ? 'selected' : '' ?>>
                    <?= e($categoryItem['name']) ?> (<?= (int) $categoryItem['product_count'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <select class="form-select" name="sort" aria-label="Sắp xếp sản phẩm">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
            <option value="price-low" <?= $sort === 'price-low' ? 'selected' : '' ?>>Giá thấp đến cao</option>
            <option value="price-high" <?= $sort === 'price-high' ? 'selected' : '' ?>>Giá cao đến thấp</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A–Z</option>
        </select>
        <button class="button button-primary btn">Lọc sản phẩm</button>
        <?php if ($search !== '' || $category !== '' || $minimumPrice !== null || $maximumPrice !== null): ?>
            <a class="clear-filters" href="index.php#products">Xóa lọc</a>
        <?php endif; ?>
    </form>

    <?php if (!$products): ?>
        <div class="empty-state">
            <span>✳</span>
            <h3>
                <?= $search || $category || $minimumPrice !== null || $maximumPrice !== null
                    ? 'Chưa tìm thấy sản phẩm phù hợp'
                    : 'Đang chuẩn bị điều hay ho' ?>
            </h3>
            <p>
                <?= $search || $category || $minimumPrice !== null || $maximumPrice !== null
                    ? 'Thử đổi từ khóa hoặc bộ lọc để xem thêm sản phẩm nhé.'
                    : 'Chưa có sản phẩm nào. Hãy thêm sản phẩm để bắt đầu cửa hàng.' ?>
            </p>
            <a class="button button-primary"
                href="<?= $search || $category || $minimumPrice !== null || $maximumPrice !== null
                    ? 'index.php#products'
                    : 'index.php?action=create' ?>">
                <?= $search || $category || $minimumPrice !== null || $maximumPrice !== null
                    ? 'Xóa bộ lọc'
                    : 'Thêm sản phẩm đầu tiên' ?>
            </a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $index => $product): ?>
                <article class="product-card">
                    <a class="product-image tone-<?= $index % 4 ?>"
                        href="index.php?action=detail&id=<?= (int) $product['id'] ?>">
                        <?php if ($product['image']): ?>
                            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                        <?php else: ?>
                            <span class="product-symbol"><?= ['◌', '◍', '◒', '✳'][$index % 4] ?></span>
                            <span class="image-caption">DÙNG LẠI MỖI NGÀY</span>
                        <?php endif; ?>
                        <span class="stock-tag">
                            <?= (int) $product['stock'] > 0 ? 'CÒN HÀNG' : 'TẠM HẾT' ?>
                        </span>
                    </a>
                    <div class="product-meta">
                        <div>
                            <span class="category-label">
                                <?= e($product['category_name'] ?? 'Sống Ít Nhựa') ?>
                            </span>
                            <h3>
                                <a href="index.php?action=detail&id=<?= (int) $product['id'] ?>">
                                    <?= e($product['name']) ?>
                                </a>
                            </h3>
                            <p><?= e($product['description']) ?></p>
                        </div>
                        <strong><?= money($product['price']) ?></strong>
                    </div>
                    <?php if (SessionHelper::isAdmin()): ?>
                        <small class="partner-rate">Hoa hồng <?= e((float) $product['commission_rate']) ?>% ·
                            <?= money(round($product['price'] * $product['commission_rate'] / 100)) ?>/sp
                        </small>
                    <?php endif; ?>
                    <div class="product-actions">
                        <form method="post" action="index.php?action=add" data-cart-add>
                            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <button class="add-button" <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>>
                                Thêm vào giỏ <span>+</span>
                            </button>
                        </form>
                        <?php if (SessionHelper::isAdmin()): ?>
                            <a class="edit-product-link"
                                href="index.php?action=edit&id=<?= (int) $product['id'] ?>"
                                aria-label="Sửa <?= e($product['name']) ?>">
                                Chỉnh sửa <span>↗</span>
                            </a>
                            <form method="post" action="index.php?action=delete"
                                onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">
                                <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                                <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                <button class="icon-button" aria-label="Xóa <?= e($product['name']) ?>">×</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($totalProducts > 0 && $totalPages > 1): ?>
        <?php
        $paginationParams = [
            'action' => 'list',
            'q' => $search,
            'category' => $category,
            'sort' => $sort,
            'min_price' => $minimumPrice,
            'max_price' => $maximumPrice,
        ];
        ?>
        <nav class="catalog-pagination" aria-label="Phân trang sản phẩm">
<div class="pagination-links">
                <?php if ($currentPage > 1): ?>
                    <a href="?<?= e(http_build_query($paginationParams + ['page' => $currentPage - 1])) ?>#products">‹ Trước</a>
                <?php endif; ?>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <?php $pageUrl = '?' . e(http_build_query($paginationParams + ['page' => $pageNumber])) . '#products'; ?>
                    <?php if ($pageNumber === $currentPage): ?>
                        <span class="is-current" aria-current="page"><?= $pageNumber ?></span>
                    <?php else: ?>
                        <a href="<?= $pageUrl ?>" aria-label="Trang <?= $pageNumber ?>"><?= $pageNumber ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($currentPage < $totalPages): ?>
                    <a href="?<?= e(http_build_query($paginationParams + ['page' => $currentPage + 1])) ?>#products">Sau ›</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>

    <?php if (SessionHelper::isAdmin()): ?>
        <div class="catalog-admin">
            <span>Góc của người bán</span>
            <div>
                <a href="index.php?action=categories">Quản lý danh mục</a>
                <a href="index.php?action=orders">Quản lý đơn hàng</a>
                <a href="index.php?action=create">+ Thêm sản phẩm mới</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<section class="quote-banner">
    <span>✳</span>
    <p>
        “Sống xanh không phải là làm điều gì lớn lao.<br>
        <em>Chỉ là chọn tử tế hơn, mỗi ngày một chút.</em>”
    </p>
    <small>SỐNG ÍT NHỰA · CÙNG HÀNH ĐỘNG MỖI NGÀY</small>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
