<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function money($value): string {
    return number_format((float)$value, 0, ',', '.') . '₫';
}
function categoryIcon(string $name): string {
    $n = mb_strtolower($name, 'UTF-8');
    if (str_contains($n, 'áo')) return '👕';
    if (str_contains($n, 'váy') || str_contains($n, 'đầm')) return '👗';
    if (str_contains($n, 'quần')) return '👖';
    if (str_contains($n, 'khoác')) return '🧥';
    if (str_contains($n, 'phụ kiện')) return '👜';
    return '👚';
}
function productIcon(string $name, string $category): string {
    $n = mb_strtolower($name, 'UTF-8');
    if (str_contains($n, 'đầm') || str_contains($n, 'váy')) return '👗';
    if (str_contains($n, 'quần') || str_contains($n, 'jeans')) return '👖';
    if (str_contains($n, 'khoác') || str_contains($n, 'cardigan') || str_contains($n, 'hoodie')) return '🧥';
    if (str_contains($n, 'túi')) return '👜';
    if (str_contains($n, 'mũ')) return '🧢';
    if (str_contains($n, 'thắt lưng')) return '👔';
    return categoryIcon($category);
}

$cartCount = cart_count();
$search = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'danhmuc', FILTER_VALIDATE_INT) ?: 0;
$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

try {
    $categoriesStmt = $pdo->query("SELECT id_danhmuc, ten_danhmuc, hinh_anh FROM danhmuc ORDER BY id_danhmuc ASC");
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

    $sql = "SELECT s.id_sanpham, s.ten_sanpham, s.gia, s.so_luong, s.sizes, s.colors, s.hinh_anh, s.mo_ta,
                   d.ten_danhmuc
            FROM sanpham s
            LEFT JOIN danhmuc d ON s.id_danhmuc = d.id_danhmuc
            WHERE s.trang_thai = 1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (s.ten_sanpham LIKE :keyword OR s.mo_ta LIKE :keyword)";
        $params[':keyword'] = '%' . $search . '%';
    }
    if ($categoryId > 0) {
        $sql .= " AND s.id_danhmuc = :category";
        $params[':category'] = $categoryId;
    }
    $sql .= " ORDER BY s.ngay_tao DESC, s.id_sanpham DESC LIMIT 12";
    $productsStmt = $pdo->prepare($sql);
    $productsStmt->execute($params);
    $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

    // AJAX endpoint for smooth category/search filtering without page bounce
    if (isset($_GET['ajax']) && $_GET['ajax'] === 'products') {
        $items = [];
        foreach ($products as $p) {
            $img = trim((string)($p['hinh_anh'] ?? ''));
            $imgPath = __DIR__ . '/assets/images/products/' . basename($img);
            $colorList = parse_product_colors($p['colors'] ?? '');
            $colorObjects = array_map(fn($c) => ['name' => $c, 'hex' => color_swatch_hex($c)], $colorList);
            $items[] = [
                'id_sanpham'   => (int)$p['id_sanpham'],
                'ten_sanpham'  => $p['ten_sanpham'],
                'gia'          => (float)$p['gia'],
                'gia_formatted'=> money($p['gia']),
                'so_luong'     => (int)$p['so_luong'],
                'sizes'        => parse_product_sizes($p['sizes'] ?? ''),
                'colors'       => $colorObjects,
                'ten_danhmuc'  => $p['ten_danhmuc'] ?? 'AnAn Shop',
                'image_url'    => ($img !== '' && is_file($imgPath)) ? 'assets/images/products/' . basename($img) : '',
                'emoji'        => productIcon($p['ten_sanpham'], $p['ten_danhmuc'] ?? '')
            ];
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'search' => $search,
            'categoryId' => $categoryId,
            'products' => $items
        ]);
        exit;
    }
} catch (PDOException $ex) {
    http_response_code(500);
    die('Không thể tải dữ liệu cửa hàng. Vui lòng kiểm tra lại cấu hình cơ sở dữ liệu.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AnAn Shop - Thời trang trẻ trung, dễ mặc, giá dễ chọn.">
    <title>AnAn Shop | Thời trang mỗi ngày</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php" aria-label="AnAn Shop trang chủ">
            <span class="brand-mark">A</span>
            <span>AnAn <span class="brand-light">Shop</span></span>
        </a>
        <button class="menu-toggle" id="menuToggle" aria-label="Mở menu" aria-expanded="false">☰</button>
        <nav class="main-nav" id="mainNav">
            <a class="active" href="index.php">Trang chủ</a>
            <a href="#danh-muc">Danh mục</a>
            <a href="#san-pham">Sản phẩm</a>
            <a href="pages/donhang.php">Đơn hàng</a>
            <a href="#gioi-thieu">Về AnAn Shop</a>
        </nav>
        <div class="header-actions">
            <form class="search-form" action="index.php" method="get">
                <span>⌕</span>
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm sản phẩm..." aria-label="Tìm sản phẩm">
            </form>
            <a class="cart-link" href="pages/donhang.php" title="Theo dõi đơn hàng"><span class="cart-icon">📦</span><span>Đơn hàng</span><?php if (!empty($_SESSION['recent_orders'])): ?><b><?= count($_SESSION['recent_orders']) ?></b><?php endif; ?></a>
            <a class="cart-link" href="pages/giohang.php" title="Giỏ hàng"><span class="cart-icon">🛒</span><span>Giỏ hàng</span><b><?= $cartCount ?></b></a>
        </div>
    </div>
</header>

<main>
    <?php if ($flashMessage): ?>
        <div class="container" style="padding-top: 20px;">
            <div class="notice"><?= e($flashMessage) ?></div>
        </div>
    <?php endif; ?>
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <div class="eyebrow"><span class="eyebrow-dot"></span> MẶC ĐẸP MỖI NGÀY · GIÁ THẬT DỄ CHỌN</div>
                <h1>Mặc đẹp<br><em>theo cách bạn</em>.</h1>
                <p>Khám phá áo quần và phụ kiện trẻ trung, dễ phối, dễ mặc. Chọn món đồ bạn thích và đặt hàng nhanh gọn tại AnAn Shop.</p>
                <div class="hero-buttons">
                    <a class="btn btn-primary" href="#san-pham">Khám phá sản phẩm <span>→</span></a>
                    <a class="text-link" href="#danh-muc">Xem danh mục <span>↗</span></a>
                </div>
                <div class="hero-note"><span class="note-icon">✓</span> Thời trang dễ mặc cho mọi ngày</div>
            </div>
            <div class="hero-art">
                <div class="hero-blob"></div>
                <div class="hero-sticker sticker-top">NEW<small>LOOK</small></div>
                <div class="produce produce-main">👚</div>
                <div class="produce produce-tomato">👖</div>
                <div class="produce produce-orange">👜</div>
                <div class="produce produce-carrot">👗</div>
                <div class="hero-caption"><span class="caption-line"></span><span>Wear what feels you.</span></div>
            </div>
        </div>
    </section>

    <section class="trust-strip">
        <div class="container trust-grid">
            <div><span class="trust-icon">👕</span><span><strong>Mẫu mã dễ phối</strong><small>Chọn đồ cho mọi dịp</small></span></div>
            <div><span class="trust-icon">🏷️</span><span><strong>Giá cả dễ chịu</strong><small>Thời trang vừa túi tiền</small></span></div>
            <div><span class="trust-icon">🚚</span><span><strong>Đặt hàng nhanh</strong><small>Giao tận nơi tiện lợi</small></span></div>
        </div>
    </section>

    <section class="section categories-section" id="danh-muc">
        <div class="container">
            <div class="section-heading">
                <div><div class="eyebrow">KHÁM PHÁ BỘ SƯU TẬP</div><h2>Chọn đồ theo <em>phong cách</em></h2></div>
                <span class="section-side-note">Từ áo quần mặc hằng ngày<br>đến phụ kiện hoàn thiện outfit.</span>
            </div>
            <?php if ($categories): ?>
            <div class="category-grid">
                <?php foreach ($categories as $category): ?>
                    <a class="category-card<?= $categoryId === (int)$category['id_danhmuc'] ? ' active' : '' ?>"
                       data-category-id="<?= (int)$category['id_danhmuc'] ?>"
                       href="index.php?danhmuc=<?= (int)$category['id_danhmuc'] ?>#san-pham">
                        <span class="category-visual"><?= e(categoryIcon($category['ten_danhmuc'])) ?></span>
                        <span class="category-name"><?= e($category['ten_danhmuc']) ?></span>
                        <span class="category-arrow">↗</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <p class="empty-state">Chưa có danh mục thời trang. Hãy thêm danh mục trong trang quản trị.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="section products-section" id="san-pham">
        <div class="container">
            <div class="section-heading product-heading">
                <div><div class="eyebrow">LỰA CHỌN DÀNH CHO BẠN</div><h2 id="productHeadingTitle"><?= $search !== '' ? 'Kết quả tìm kiếm ' : 'Mẫu mới ' ?><em><?= $search !== '' ? 'phù hợp' : 'nổi bật' ?></em></h2></div>
                <a class="text-link" id="viewAllProducts" href="index.php#san-pham">Xem tất cả <span>→</span></a>
            </div>
            <p class="result-note" id="searchResultNote" style="<?= $search === '' ? 'display:none;' : '' ?>">Từ khóa: <strong><?= e($search) ?></strong></p>
            <div id="productGridWrap">
            <?php if ($products): ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php $stockQty = (int)$product['so_luong']; ?>
                    <article class="product-card" data-product-id="<?= (int)$product['id_sanpham'] ?>" data-stock="<?= $stockQty ?>">
                        <div class="product-image">
                            <?php
                            $image = trim((string)($product['hinh_anh'] ?? ''));
                            $imagePath = __DIR__ . '/assets/images/products/' . basename($image);
                            ?>
                            <?php if ($image !== '' && is_file($imagePath)): ?>
                                <img src="assets/images/products/<?= e(basename($image)) ?>" alt="<?= e($product['ten_sanpham']) ?>">
                            <?php else: ?>
                                <span class="product-emoji"><?= e(productIcon($product['ten_sanpham'], $product['ten_danhmuc'] ?? '')) ?></span>
                            <?php endif; ?>
                            <span class="fresh-label"><?= $stockQty > 0 ? ($stockQty <= 5 ? 'Sắp hết' : 'Dễ phối') : 'Hết hàng' ?></span>
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?= e($product['ten_danhmuc'] ?? 'AnAn Shop') ?></span>
                            <h3><?= e($product['ten_sanpham']) ?></h3>
                            <div class="product-bottom">
                                <strong class="price"><?= money($product['gia']) ?></strong>
                                <span class="stock"><?= $stockQty > 0 ? 'Còn ' . $stockQty . ' sp' : 'Hết hàng' ?></span>
                            </div>
                            <a class="product-action" href="pages/chitiet.php?id=<?= (int)$product['id_sanpham'] ?>">Xem chi tiết <span>↗</span></a>
                            <?php
                            $productSizes = parse_product_sizes($product['sizes'] ?? '');
                            $productColors = parse_product_colors($product['colors'] ?? '');
                            ?>
                            <form class="quick-add-form" action="pages/giohang.php" method="post">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int)$product['id_sanpham'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="size" value="<?= e($productSizes[0]) ?>">
                                <input type="hidden" name="color" value="<?= e($productColors[0]) ?>">
                                <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                                <div class="size-picker" role="group" aria-label="Chọn kích cỡ">
                                    <span class="size-picker-label">Size:</span>
                                    <?php foreach ($productSizes as $idx => $sz): ?>
                                        <button type="button" class="size-pill<?= $idx === 0 ? ' active' : '' ?>" data-size="<?= e($sz) ?>"><?= e($sz) ?></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="color-picker" role="group" aria-label="Chọn màu sắc">
                                    <span class="size-picker-label">Màu:</span>
                                    <?php foreach ($productColors as $idx => $cl): ?>
                                        <button type="button" class="color-pill<?= $idx === 0 ? ' active' : '' ?>" data-color="<?= e($cl) ?>">
                                            <span class="color-dot" style="background: <?= e(color_swatch_hex($cl)) ?>;"></span><?= e($cl) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <button class="quick-add" style="flex: 1;" type="submit" name="action" value="add" <?= $stockQty < 1 ? 'disabled' : '' ?>>
                                        <?= $stockQty > 0 ? 'Thêm giỏ' : 'Hết hàng' ?> <span>＋</span>
                                    </button>
                                    <?php if ($stockQty > 0): ?>
                                    <button class="quick-add btn-buy-now" style="flex: 1;" type="submit" name="action" value="buy_now" data-buy-now="1">
                                        Mua ngay <span>→</span>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="empty-state">
                    <span>🔎</span>
                    <strong>Chưa tìm thấy sản phẩm phù hợp</strong>
                    <p>Thử một từ khóa khác hoặc xem tất cả sản phẩm.</p>
                    <a class="btn btn-primary" href="index.php#san-pham">Xem tất cả sản phẩm</a>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="about-section" id="gioi-thieu">
        <div class="container about-inner">
            <div class="about-mark">A<span>.</span></div>
            <div class="about-copy">
            <div class="eyebrow">MẶC ĐẸP KHÔNG CẦN CẦU KỲ</div>
            <h2>Chọn món mình thích,<br>tự tin với <em>chất riêng.</em></h2>
            <p>AnAn Shop mang đến những món đồ trẻ trung, dễ mặc và dễ phối cho cuộc sống hằng ngày. Tìm phong cách của bạn và đặt hàng chỉ với vài thao tác.</p>
            </div>
            <div class="about-decoration">🛍️</div>
        </div>
    </section>
</main>

<footer class="site-footer" id="lien-he">
    <div class="container footer-inner">
        <a class="brand footer-brand" href="index.php"><span class="brand-mark">A</span><span>AnAn <span class="brand-light">Shop</span></span></a>
        <p> Đ/c: Tổ 23, Phường Tô Hiệu, Tỉnh Sơn La</p><br>
        <p> SĐT: 0987 654 321</p>
        <span class="copyright">© <?= date('Y') ?> AnAn Shop. · <a href="admin/index.php" style="color: #bcd4b7; text-decoration: underline;" title="Hệ thống quản trị">⚙ Quản trị Admin</a></span>
    </div>
</footer>
<script src="assets/js/main.js"></script>
</body>
</html>
