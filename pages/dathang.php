<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

$cartCount = cart_count();
if ($cartCount === 0) {
    header('Location: giohang.php');
    exit;
}

// Fetch products currently in cart (supporting composite product_id:size keys)
$productIds = [];
foreach (array_keys($_SESSION['cart']) as $k) {
    [$pid] = cart_parse_key((string)$k);
    if ($pid > 0) $productIds[$pid] = $pid;
}
$items = [];
$total = 0;
if ($productIds) {
    $ids = array_values($productIds);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id_sanpham, ten_sanpham, gia, so_luong, sizes, colors FROM sanpham WHERE id_sanpham IN ($placeholders) AND trang_thai=1");
    $stmt->execute($ids);
    $productsById = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $productsById[(int)$p['id_sanpham']] = $p;
    }

    $usedByProduct = [];
    foreach ($_SESSION['cart'] as $rawKey => $qty) {
        [$pid, $size, $color] = cart_parse_key((string)$rawKey);
        if (!isset($productsById[$pid])) continue;
        $product = $productsById[$pid];
        $allowedSizes = parse_product_sizes($product['sizes'] ?? '');
        $finalSize = in_array($size, $allowedSizes, true) ? $size : $allowedSizes[0];
        $allowedColors = parse_product_colors($product['colors'] ?? '');
        $finalColor = in_array($color, $allowedColors, true) ? $color : $allowedColors[0];

        $remaining = max(0, (int)$product['so_luong'] - ($usedByProduct[$pid] ?? 0));
        $finalQty = min((int)$qty, $remaining);
        if ($finalQty < 1) continue;

        $usedByProduct[$pid] = ($usedByProduct[$pid] ?? 0) + $finalQty;
        $row = $product;
        $row['size'] = $finalSize;
        $row['color'] = $finalColor;
        $row['quantity'] = $finalQty;
        $row['subtotal'] = $finalQty * (float)$product['gia'];
        $total += $row['subtotal'];
        $items[] = $row;
    }
}

if (empty($items)) {
    $_SESSION['flash_message'] = 'Các sản phẩm trong giỏ hàng hiện không khả dụng.';
    header('Location: giohang.php');
    exit;
}

$errors = [];
$fullname = '';
$phone = '';
$address = '';
$note = '';
$paymentMethod = 'COD';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['ten_khachhang'] ?? '');
    $phone = trim($_POST['sodienthoai'] ?? '');
    $address = trim($_POST['diachi'] ?? '');
    $note = trim($_POST['ghi_chu'] ?? '');
    $paymentMethod = trim($_POST['phuong_thuc_tt'] ?? 'COD');

    // Validation
    if ($fullname === '') {
        $errors['ten_khachhang'] = 'Vui lòng nhập họ và tên của bạn.';
    }
    if ($phone === '') {
        $errors['sodienthoai'] = 'Vui lòng nhập số điện thoại liên hệ.';
    } elseif (!preg_match('/^[0-9\+\-\.\s]{9,15}$/', $phone)) {
        $errors['sodienthoai'] = 'Số điện thoại không hợp lệ.';
    }
    if ($address === '') {
        $errors['diachi'] = 'Vui lòng nhập địa chỉ nhận hàng cụ thể.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Re-verify and lock stock rows to prevent overselling (aggregated across sizes per product)
            $lockStmt = $pdo->prepare("SELECT id_sanpham, ten_sanpham, gia, so_luong FROM sanpham WHERE id_sanpham = :id AND trang_thai = 1 FOR UPDATE");
            $lockedProducts = [];
            $requestedByProduct = [];
            foreach ($items as $item) {
                $pid = (int)$item['id_sanpham'];
                $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0) + (int)$item['quantity'];
            }
            foreach ($requestedByProduct as $pid => $totalReq) {
                $lockStmt->execute([':id' => $pid]);
                $fresh = $lockStmt->fetch(PDO::FETCH_ASSOC);
                if (!$fresh || (int)$fresh['so_luong'] < $totalReq) {
                    $avail = $fresh ? (int)$fresh['so_luong'] : 0;
                    $name = $fresh ? $fresh['ten_sanpham'] : ('#' . $pid);
                    throw new RuntimeException('Sản phẩm "' . $name . '" chỉ còn ' . $avail . ' sản phẩm trong kho.');
                }
                $lockedProducts[$pid] = $fresh;
            }

            $verifiedItems = [];
            $verifiedTotal = 0;
            foreach ($items as $item) {
                $pid = (int)$item['id_sanpham'];
                $fresh = $lockedProducts[$pid];
                $subtotal = (int)$item['quantity'] * (float)$fresh['gia'];
                $verifiedTotal += $subtotal;
                $verifiedItems[] = [
                    'id_sanpham' => $pid,
                    'ten_sanpham' => $fresh['ten_sanpham'],
                    'size' => $item['size'] ?? '',
                    'color' => $item['color'] ?? '',
                    'gia' => (float)$fresh['gia'],
                    'quantity' => (int)$item['quantity'],
                    'subtotal' => $subtotal,
                ];
            }

            // 1. Insert into `donhang`
            $orderStmt = $pdo->prepare("
                INSERT INTO donhang (ten_khachhang, sodienthoai, diachi, ghi_chu, ngay_dat, tong_tien, phuong_thuc_tt, trang_thai)
                VALUES (:ten_khachhang, :sodienthoai, :diachi, :ghi_chu, NOW(), :tong_tien, :phuong_thuc_tt, 'Chờ xử lý')
            ");
            $orderStmt->execute([
                ':ten_khachhang'  => $fullname,
                ':sodienthoai'    => $phone,
                ':diachi'         => $address,
                ':ghi_chu'        => $note,
                ':tong_tien'      => $verifiedTotal,
                ':phuong_thuc_tt' => $paymentMethod
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // 2. Insert into `chitietdonhang` & deduct stock from `sanpham`
            $itemStmt = $pdo->prepare("
                INSERT INTO chitietdonhang (id_donhang, id_sanpham, ten_sanpham, size, color, so_luong, don_gia, thanh_tien)
                VALUES (:id_donhang, :id_sanpham, :ten_sanpham, :size, :color, :so_luong, :don_gia, :thanh_tien)
            ");

            $stockStmt = $pdo->prepare("
                UPDATE sanpham 
                SET so_luong = so_luong - :qty
                WHERE id_sanpham = :id AND so_luong >= :qty_check
            ");

            foreach ($verifiedItems as $item) {
                $itemStmt->execute([
                    ':id_donhang'  => $orderId,
                    ':id_sanpham'  => $item['id_sanpham'],
                    ':ten_sanpham' => $item['ten_sanpham'],
                    ':size'        => $item['size'],
                    ':color'       => $item['color'],
                    ':so_luong'    => $item['quantity'],
                    ':don_gia'     => $item['gia'],
                    ':thanh_tien'  => $item['subtotal']
                ]);

                $stockStmt->execute([
                    ':qty'       => $item['quantity'],
                    ':qty_check' => $item['quantity'],
                    ':id'        => $item['id_sanpham']
                ]);
                if ($stockStmt->rowCount() === 0) {
                    throw new RuntimeException('Không đủ tồn kho cho sản phẩm "' . $item['ten_sanpham'] . '".');
                }
            }

            $pdo->commit();

            // Remember recent order IDs in session so user can view status immediately
            if (!isset($_SESSION['recent_orders']) || !is_array($_SESSION['recent_orders'])) {
                $_SESSION['recent_orders'] = [];
            }
            array_unshift($_SESSION['recent_orders'], $orderId);
            $_SESSION['recent_orders'] = array_slice(array_values(array_unique($_SESSION['recent_orders'])), 0, 20);

            // Clear shopping cart
            cart_clear();

            // Redirect to success confirmation page
            header("Location: thanhcong.php?id=" . $orderId);
            exit;

        } catch (Exception $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['general'] = 'Có lỗi xảy ra khi tạo đơn hàng: ' . $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt hàng & Thanh toán | AnAn Shop</title>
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
            <a href="giohang.php">Giỏ hàng</a>
            <span>/</span>
            <span>Đặt hàng</span>
        </div>

        <div class="cart-title-row">
            <div>
                <div class="eyebrow">XÁC NHẬN THÔNG TIN</div>
                <h1>Thanh toán <em>đơn hàng</em></h1>
            </div>
            <a class="text-link" href="giohang.php">← Quay lại giỏ hàng</a>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div class="notice notice-error"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form action="dathang.php" method="post">
            <div class="checkout-layout">
                <!-- Left: Customer & Delivery Info -->
                <div class="checkout-main">
                    <div class="checkout-box">
                        <h2>1. Thông tin người nhận hàng</h2>

                        <div class="form-group">
                            <label for="ten_khachhang">Họ và tên của bạn <span class="req">*</span></label>
                            <input class="form-control" type="text" id="ten_khachhang" name="ten_khachhang" value="<?= e($fullname) ?>" placeholder="Ví dụ: Nguyễn Văn A" required>
                            <?php if (!empty($errors['ten_khachhang'])): ?>
                                <small style="color: #c84332; font-weight: 600;"><?= e($errors['ten_khachhang']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="sodienthoai">Số điện thoại liên hệ <span class="req">*</span></label>
                            <input class="form-control" type="tel" id="sodienthoai" name="sodienthoai" value="<?= e($phone) ?>" placeholder="Ví dụ: 0912345678" required>
                            <?php if (!empty($errors['sodienthoai'])): ?>
                                <small style="color: #c84332; font-weight: 600;"><?= e($errors['sodienthoai']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="diachi">Địa chỉ nhận hàng chi tiết <span class="req">*</span></label>
                            <textarea class="form-control" id="diachi" name="diachi" rows="3" placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..." required><?= e($address) ?></textarea>
                            <?php if (!empty($errors['diachi'])): ?>
                                <small style="color: #c84332; font-weight: 600;"><?= e($errors['diachi']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="ghi_chu">Ghi chú thêm cho đơn hàng (tùy chọn)</label>
                            <textarea class="form-control" id="ghi_chu" name="ghi_chu" rows="2" placeholder="Ví dụ: Giao hàng giờ hành chính, gọi trước khi giao..."><?= e($note) ?></textarea>
                        </div>
                    </div>

                    <div class="checkout-box">
                        <h2>2. Phương thức thanh toán</h2>
                        <div class="payment-methods">
                            <label class="payment-option">
                                <input type="radio" name="phuong_thuc_tt" value="COD" <?= $paymentMethod === 'COD' ? 'checked' : '' ?>>
                                <div class="payment-info">
                                    <strong>Thanh toán khi nhận hàng (COD)</strong>
                                    <small>Bạn chỉ thanh toán khi đã nhận và kiểm tra hàng tận nơi.</small>
                                </div>
                            </label>

                            <label class="payment-option">
                                <input type="radio" name="phuong_thuc_tt" value="Chuyển khoản" <?= $paymentMethod === 'Chuyển khoản' ? 'checked' : '' ?>>
                                <div class="payment-info">
                                    <strong>Chuyển khoản ngân hàng (QR Code)</strong>
                                    <small>Chuyển khoản nhanh qua Internet Banking hoặc mã VietQR khi xác nhận đơn.</small>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right: Order Summary Sidebar -->
                <aside class="checkout-sidebar">
                    <div class="cart-summary">
                        <h2>Tóm tắt đơn hàng</h2>
                        <div class="order-mini-list" style="margin-bottom: 18px;">
                            <?php foreach ($items as $item): ?>
                                <div class="order-mini-item">
                                    <div>
                                        <span class="order-mini-name"><?= e($item['ten_sanpham']) ?></span>
                                        <?php if (!empty($item['size'])): ?>
                                            <span class="size-badge">Size <?= e($item['size']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['color'])): ?>
                                            <span class="color-badge"><span class="color-dot" style="background: <?= e(color_swatch_hex($item['color'])) ?>;"></span><?= e($item['color']) ?></span>
                                        <?php endif; ?>
                                        <span class="order-mini-qty">x<?= (int)$item['quantity'] ?></span>
                                    </div>
                                    <strong class="order-mini-price"><?= money($item['subtotal']) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="summary-row">
                            <span>Tổng số món</span>
                            <strong><?= $cartCount ?> sản phẩm</strong>
                        </div>
                        <div class="summary-row">
                            <span>Phí vận chuyển</span>
                            <strong style="color: #3b744e;">Miễn phí</strong>
                        </div>
                        <div class="summary-row total-row">
                            <span>Tổng thanh toán</span>
                            <strong><?= money($total) ?></strong>
                        </div>

                        <button class="btn btn-primary checkout-btn" type="submit" style="width: 100%; margin-top: 10px;">
                            Xác nhận đặt hàng <span>✓</span>
                        </button>
                        <p style="margin-top: 14px; text-align: center; font-size: 12px; color: #7f8c7d;">
                            🔒 Thông tin của bạn được bảo mật an toàn.
                        </p>
                    </div>
                </aside>
            </div>
        </form>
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
