<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

$message = '';
$isSuccess = true;
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
          || isset($_POST['ajax']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'buy_now') {
        $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $reqSize = trim((string)($_POST['size'] ?? ''));
        $reqColor = trim((string)($_POST['color'] ?? ''));

        $stmt = $pdo->prepare("SELECT id_sanpham, ten_sanpham, so_luong, sizes, colors FROM sanpham WHERE id_sanpham=:id AND trang_thai=1");
        $stmt->execute([':id' => $id ?: 0]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $isSuccess = false;
            $message = 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.';
        } elseif ((int)$product['so_luong'] < 1) {
            $isSuccess = false;
            $message = 'Sản phẩm hiện đã hết hàng trong kho.';
        } else {
            $allowedSizes = parse_product_sizes($product['sizes'] ?? '');
            $chosenSize = in_array($reqSize, $allowedSizes, true) ? $reqSize : $allowedSizes[0];
            $allowedColors = parse_product_colors($product['colors'] ?? '');
            $chosenColor = in_array($reqColor, $allowedColors, true) ? $reqColor : $allowedColors[0];
            $key = cart_key((int)$id, $chosenSize, $chosenColor);

            $currentKeyQty = (int)($_SESSION['cart'][$key] ?? 0);
            $otherSizesQty = cart_total_for_product((int)$id, $key);
            $maxForThisKey = max(0, (int)$product['so_luong'] - $otherSizesQty);
            $newQuantity = min($currentKeyQty + $quantity, $maxForThisKey);

            if ($newQuantity < 1) {
                $isSuccess = false;
                $message = 'Bạn đã chọn tối đa số lượng tồn kho (' . (int)$product['so_luong'] . ' sản phẩm) trong giỏ hàng!';
            } else {
                $_SESSION['cart'][$key] = $newQuantity;
                $variantLabel = 'Size ' . $chosenSize . ', Màu ' . $chosenColor;
                if ($currentKeyQty + $quantity > $maxForThisKey) {
                    $message = 'Đã thêm tối đa số lượng có sẵn (' . (int)$product['so_luong'] . ' sản phẩm) cho "' . $product['ten_sanpham'] . '" (' . $variantLabel . ')!';
                } else {
                    $message = 'Đã thêm "' . $product['ten_sanpham'] . '" (' . $variantLabel . ') vào giỏ hàng thành công!';
                }
            }
        }

        // Instant purchase: redirect straight to checkout when stock is available
        if ($action === 'buy_now') {
            if ($isSuccess) {
                header('Location: dathang.php');
                exit;
            }
            $returnUrl = $_POST['return_url'] ?? '../index.php';
            $_SESSION['flash_message'] = $message;
            header('Location: ' . $returnUrl);
            exit;
        }

        // If AJAX request, return JSON response immediately
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $isSuccess,
                'message' => $message,
                'cart_count' => cart_count(),
                'stock' => $product ? (int)$product['so_luong'] : 0
            ]);
            exit;
        }

        // If non-AJAX with return_url, redirect back to calling page
        $returnUrl = $_POST['return_url'] ?? '';
        if (!empty($returnUrl)) {
            $_SESSION['flash_message'] = $message;
            header('Location: ' . $returnUrl);
            exit;
        }

    } elseif ($action === 'update') {
        $postedQtys = $_POST['quantities'] ?? [];
        $postedSizes = $_POST['sizes'] ?? [];
        $postedColors = $_POST['colors'] ?? [];
        $newCart = [];
        $usedByProduct = [];

        foreach ($postedQtys as $rawKey => $quantity) {
            [$pid, $oldSize, $oldColor] = cart_parse_key((string)$rawKey);
            $quantity = (int)$quantity;
            if ($pid <= 0 || $quantity <= 0) {
                continue;
            }
            $stmt = $pdo->prepare("SELECT so_luong, sizes, colors FROM sanpham WHERE id_sanpham=:id AND trang_thai=1");
            $stmt->execute([':id' => $pid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int)$row['so_luong'] < 1) {
                continue;
            }
            $allowedSizes = parse_product_sizes($row['sizes'] ?? '');
            $reqSize = trim((string)($postedSizes[$rawKey] ?? $oldSize));
            $finalSize = in_array($reqSize, $allowedSizes, true) ? $reqSize : $allowedSizes[0];

            $allowedColors = parse_product_colors($row['colors'] ?? '');
            $reqColor = trim((string)($postedColors[$rawKey] ?? $oldColor));
            $finalColor = in_array($reqColor, $allowedColors, true) ? $reqColor : $allowedColors[0];

            $remaining = max(0, (int)$row['so_luong'] - ($usedByProduct[$pid] ?? 0));
            $addQty = min($quantity, $remaining);
            if ($addQty <= 0) {
                continue;
            }
            $usedByProduct[$pid] = ($usedByProduct[$pid] ?? 0) + $addQty;
            $newKey = cart_key($pid, $finalSize, $finalColor);
            $newCart[$newKey] = ($newCart[$newKey] ?? 0) + $addQty;
        }
        $_SESSION['cart'] = $newCart;
        $message = 'Đã cập nhật giỏ hàng, kích cỡ và màu sắc thành công.';

    } elseif ($action === 'remove') {
        $cartKey = trim((string)($_POST['cart_key'] ?? ''));
        if ($cartKey !== '' && isset($_SESSION['cart'][$cartKey])) {
            unset($_SESSION['cart'][$cartKey]);
        } else {
            $id = (int)($_POST['product_id'] ?? 0);
            unset($_SESSION['cart'][$id]);
        }
        $message = 'Đã xóa sản phẩm khỏi giỏ hàng.';

    } elseif ($action === 'clear') {
        cart_clear();
        $message = 'Đã xóa toàn bộ sản phẩm trong giỏ hàng.';
    }
}

// Flash message from session if any
if (empty($message) && !empty($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

$items = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $productIds = [];
    foreach (array_keys($_SESSION['cart']) as $k) {
        [$pid] = cart_parse_key((string)$k);
        if ($pid > 0) $productIds[$pid] = $pid;
    }
    if ($productIds) {
        $ids = array_values($productIds);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id_sanpham, ten_sanpham, gia, so_luong, sizes, colors, hinh_anh FROM sanpham WHERE id_sanpham IN ($placeholders) AND trang_thai=1");
        $stmt->execute($ids);
        $productsById = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $productsById[(int)$p['id_sanpham']] = $p;
        }

        $usedByProduct = [];
        $normalizedCart = [];
        foreach ($_SESSION['cart'] as $rawKey => $qty) {
            [$pid, $size, $color] = cart_parse_key((string)$rawKey);
            if (!isset($productsById[$pid])) continue;
            $product = $productsById[$pid];
            $allowedSizes = parse_product_sizes($product['sizes'] ?? '');
            $finalSize = in_array($size, $allowedSizes, true) ? $size : $allowedSizes[0];
            $allowedColors = parse_product_colors($product['colors'] ?? '');
            $finalColor = in_array($color, $allowedColors, true) ? $color : $allowedColors[0];

            $remaining = max(0, (int)$product['so_luong'] - ($usedByProduct[$pid] ?? 0));
            $quantity = min((int)$qty, $remaining);
            if ($quantity < 1) continue;

            $usedByProduct[$pid] = ($usedByProduct[$pid] ?? 0) + $quantity;
            $cKey = cart_key($pid, $finalSize, $finalColor);
            $normalizedCart[$cKey] = ($normalizedCart[$cKey] ?? 0) + $quantity;
        }
        $_SESSION['cart'] = $normalizedCart;

        foreach ($normalizedCart as $cKey => $quantity) {
            [$pid, $finalSize, $finalColor] = cart_parse_key((string)$cKey);
            $product = $productsById[$pid];
            $item = $product;
            $item['cart_key'] = $cKey;
            $item['size'] = $finalSize;
            $item['color'] = $finalColor;
            $item['available_sizes'] = parse_product_sizes($product['sizes'] ?? '');
            $item['available_colors'] = parse_product_colors($product['colors'] ?? '');
            $item['quantity'] = $quantity;
            $item['subtotal'] = $quantity * (float)$product['gia'];
            $total += $item['subtotal'];
            $items[] = $item;
        }
    }
}
$cartCount = cart_count();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng | AnAn Shop</title>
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
        <a class="cart-link" href="giohang.php">
            <span class="cart-icon">🛒</span>
            <span>Giỏ hàng</span>
            <b><?= $cartCount ?></b>
        </a>
    </div>
</header>

<main class="page-shell">
    <div class="container">
        <div class="breadcrumbs">
            <a href="../index.php">Trang chủ</a>
            <span>/</span>
            <span>Giỏ hàng</span>
        </div>
        <div class="cart-title-row">
            <div>
                <div class="eyebrow">ĐƠN HÀNG CỦA BẠN</div>
                <h1>Giỏ hàng <em>của tôi</em></h1>
            </div>
            <a class="text-link" href="../index.php#san-pham">← Tiếp tục mua sắm</a>
        </div>

        <?php if ($message): ?>
            <div class="notice <?= $isSuccess ? '' : 'notice-error' ?>"><?= e($message) ?></div>
        <?php endif; ?>

        <?php if ($items): ?>
        <div class="cart-layout">
            <form class="cart-items" method="post" action="giohang.php">
                <input type="hidden" name="action" value="update">
                <?php foreach ($items as $idx => $item): ?>
                <div class="cart-item">
                    <div class="cart-item-emoji">👕</div>
                    <div class="cart-item-name">
                        <strong><?= e($item['ten_sanpham']) ?></strong>
                        <select class="cart-size-select" name="sizes[<?= e($item['cart_key']) ?>]" aria-label="Kích cỡ <?= e($item['ten_sanpham']) ?>">
                            <?php foreach ($item['available_sizes'] as $sz): ?>
                                <option value="<?= e($sz) ?>" <?= $sz === $item['size'] ? 'selected' : '' ?>>Size <?= e($sz) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select class="cart-size-select" name="colors[<?= e($item['cart_key']) ?>]" aria-label="Màu sắc <?= e($item['ten_sanpham']) ?>">
                            <?php foreach ($item['available_colors'] as $cl): ?>
                                <option value="<?= e($cl) ?>" <?= $cl === $item['color'] ? 'selected' : '' ?>>Màu <?= e($cl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <br><small><?= money($item['gia']) ?> / sản phẩm (Kho: <?= (int)$item['so_luong'] ?>)</small>
                    </div>
                    <input class="cart-quantity" type="number" name="quantities[<?= e($item['cart_key']) ?>]" min="0" max="<?= (int)$item['so_luong'] ?>" value="<?= (int)$item['quantity'] ?>" aria-label="Số lượng <?= e($item['ten_sanpham']) ?>">
                    <strong class="cart-subtotal"><?= money($item['subtotal']) ?></strong>
                    <button class="remove-button" type="submit" form="remove-item-<?= $idx ?>" title="Xóa sản phẩm">×</button>
                </div>
                <?php endforeach; ?>
                <div class="cart-actions">
                    <button class="btn btn-primary" type="submit">Cập nhật giỏ hàng</button>
                </div>
            </form>

            <aside class="cart-summary">
                <h2>Tóm tắt đơn hàng</h2>
                <div class="summary-row">
                    <span>Số lượng sản phẩm</span>
                    <strong><?= $cartCount ?></strong>
                </div>
                <div class="summary-row total-row">
                    <span>Tổng cộng</span>
                    <strong><?= money($total) ?></strong>
                </div>
                <p>Miễn phí giao hàng cho đơn hàng nội thành từ 200.000₫.</p>
                <a class="btn btn-primary checkout-btn" href="dathang.php">Tiến hành đặt hàng <span>→</span></a>
            </aside>
        </div>

        <?php foreach ($items as $idx => $item): ?>
            <form id="remove-item-<?= $idx ?>" method="post" action="giohang.php">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="cart_key" value="<?= e($item['cart_key']) ?>">
            </form>
        <?php endforeach; ?>

        <form class="clear-cart-form" method="post" action="giohang.php" onsubmit="return confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?')">
            <input type="hidden" name="action" value="clear">
            <button type="submit">Xóa toàn bộ giỏ hàng</button>
        </form>

        <?php else: ?>
        <div class="empty-state cart-empty">
            <span>🛒</span>
            <strong>Giỏ hàng của bạn đang trống</strong>
            <p>Chọn thêm những món đồ bạn yêu thích nhé.</p>
            <a class="btn btn-primary" href="../index.php#san-pham">Khám phá sản phẩm <span>→</span></a>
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
        <span class="copyright">© <?= date('Y') ?> AnAn Shop. · <a href="../admin/index.php" style="color: #bcd4b7; text-decoration: underline;" title="Hệ thống quản trị">⚙ Quản trị Admin</a></span>
    </div>
</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
