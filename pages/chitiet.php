<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT s.*, d.ten_danhmuc FROM sanpham s LEFT JOIN danhmuc d ON s.id_danhmuc=d.id_danhmuc WHERE s.id_sanpham=:id AND s.trang_thai=1");
$stmt->execute([':id' => $id ?: 0]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) {
    http_response_code(404);
}

$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

$cartCount = cart_count();
$image = trim((string)($product['hinh_anh'] ?? ''));
$imagePath = __DIR__ . '/../assets/images/products/' . basename($image);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $product ? e($product['ten_sanpham']) . ' | AnAn Shop' : 'Không tìm thấy sản phẩm | AnAn Shop' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="../index.php">
            <span class="brand-mark">A</span>
            <span>AnAn <span class="brand-light">Shop</span></span>
        </a>
        <nav class="main-nav detail-nav">
            <a href="../index.php">Trang chủ</a>
            <a href="../index.php#danh-muc">Danh mục</a>
            <a href="../index.php#san-pham">Sản phẩm</a>
            <a href="donhang.php">Đơn hàng</a>
        </nav>
        <div class="header-actions" style="gap: 10px;">
            <a class="cart-link" href="donhang.php" title="Theo dõi đơn hàng">
                <span class="cart-icon">📦</span>
                <span>Đơn hàng</span>
                <?php if (!empty($_SESSION['recent_orders'])): ?><b><?= count($_SESSION['recent_orders']) ?></b><?php endif; ?>
            </a>
            <a class="cart-link" href="giohang.php">
                <span class="cart-icon">🛒</span>
                <span>Giỏ hàng</span>
                <b><?= $cartCount ?></b>
            </a>
        </div>
    </div>
</header>

<main class="page-shell">
    <div class="container">
        <div class="breadcrumbs">
            <a href="../index.php">Trang chủ</a>
            <span>/</span>
            <a href="../index.php#san-pham">Sản phẩm</a>
            <span>/</span>
            <span><?= $product ? e($product['ten_sanpham']) : 'Không tìm thấy' ?></span>
        </div>

        <?php if ($flashMessage): ?>
            <div class="notice"><?= e($flashMessage) ?></div>
        <?php endif; ?>

        <?php if (!$product): ?>
        <div class="empty-state">
            <span>👕</span>
            <strong>Không tìm thấy sản phẩm</strong>
            <p>Sản phẩm có thể đã bị xóa hoặc không còn được kinh doanh.</p>
            <a class="btn btn-primary" href="../index.php">Quay lại cửa hàng</a>
        </div>
        <?php else: ?>
        <div class="detail-layout">
            <div class="detail-image">
                <?php if ($image !== '' && is_file($imagePath)): ?>
                    <img src="../assets/images/products/<?= e(basename($image)) ?>" alt="<?= e($product['ten_sanpham']) ?>">
                <?php else: ?>
                    <span>🛍️</span>
                <?php endif; ?>
            </div>
            <div class="detail-content">
                <div class="eyebrow"><?= e($product['ten_danhmuc'] ?? 'ANAN SHOP') ?></div>
                <h1><?= e($product['ten_sanpham']) ?></h1>
                <div class="detail-price"><?= money($product['gia']) ?></div>
                <p class="detail-description"><?= nl2br(e($product['mo_ta'] ?: 'Sản phẩm thời trang được AnAn Shop lựa chọn để bạn tự tin mặc đẹp mỗi ngày.')) ?></p>
                <p class="detail-stock"><?= (int)$product['so_luong'] > 0 ? '✓ Còn ' . (int)$product['so_luong'] . ' sản phẩm trong kho' : 'Hiện đã hết hàng' ?></p>
                
                <?php
                $productSizes = parse_product_sizes($product['sizes'] ?? '');
                $productColors = parse_product_colors($product['colors'] ?? '');
                ?>
                <form class="detail-add-form" action="giohang.php" method="post">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id_sanpham'] ?>">
                    <input type="hidden" name="size" value="<?= e($productSizes[0]) ?>">
                    <input type="hidden" name="color" value="<?= e($productColors[0]) ?>">
                    <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    
                    <label>Chọn kích cỡ (Size)</label>
                    <div class="size-picker" role="group" aria-label="Chọn kích cỡ">
                        <?php foreach ($productSizes as $idx => $sz): ?>
                            <button type="button" class="size-pill<?= $idx === 0 ? ' active' : '' ?>" data-size="<?= e($sz) ?>"><?= e($sz) ?></button>
                        <?php endforeach; ?>
                    </div>

                    <label>Chọn màu sắc</label>
                    <div class="color-picker" role="group" aria-label="Chọn màu sắc">
                        <?php foreach ($productColors as $idx => $cl): ?>
                            <button type="button" class="color-pill<?= $idx === 0 ? ' active' : '' ?>" data-color="<?= e($cl) ?>">
                                <span class="color-dot" style="background: <?= e(color_swatch_hex($cl)) ?>;"></span><?= e($cl) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <label for="quantity">Số lượng đặt mua</label>
                    <input id="quantity" type="number" name="quantity" min="1" max="<?= max(1, (int)$product['so_luong']) ?>" value="1" <?= (int)$product['so_luong'] < 1 ? 'disabled' : '' ?>>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button class="btn btn-primary" type="submit" name="action" value="add" <?= (int)$product['so_luong'] < 1 ? 'disabled' : '' ?>>
                            Thêm vào giỏ hàng <span>＋</span>
                        </button>
                        <button class="btn btn-buy-now" type="submit" name="action" value="buy_now" data-buy-now="1" <?= (int)$product['so_luong'] < 1 ? 'disabled' : '' ?>>
                            Mua ngay <span>→</span>
                        </button>
                    </div>
                </form>
                <a class="back-link" href="../index.php#san-pham">← Tiếp tục mua sắm</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <a class="brand footer-brand" href="../index.php">
            <span class="brand-mark">A</span>
            <span>AnAn <span class="brand-light">Shop</span></span>
        </a>
        <p>Thời trang dễ mặc, tự tin mỗi ngày.</p>
        <span class="copyright">© <?= date('Y') ?> AnAn Shop.</span>
    </div>
</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
