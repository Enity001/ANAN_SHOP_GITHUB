<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId) {
    header('Location: ../index.php');
    exit;
}

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM donhang WHERE id_donhang = :id");
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: ../index.php');
    exit;
}

// Fetch order details
$itemStmt = $pdo->prepare("SELECT * FROM chitietdonhang WHERE id_donhang = :id ORDER BY id_chitiet ASC");
$itemStmt->execute([':id' => $orderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$cartCount = cart_count();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt hàng thành công #<?= $orderId ?> | AnAn Shop</title>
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
        <div class="success-card">
            <div class="success-icon">✓</div>
            <h1>Đặt hàng thành công!</h1>
            <p>Cảm ơn bạn đã mua sắm tại <strong>AnAn Shop</strong>. Chúng tôi đã nhận được đơn hàng và đang chuẩn bị đóng gói.</p>
            
            <div class="order-code-badge">
                Mã đơn hàng: #<?= (int)$order['id_donhang'] ?>
            </div>

            <div class="info-summary-grid">
                <div>
                    <strong>Khách hàng:</strong>
                    <span><?= e($order['ten_khachhang']) ?></span>
                </div>
                <div>
                    <strong>Số điện thoại:</strong>
                    <span><?= e($order['sodienthoai']) ?></span>
                </div>
                <div style="grid-column: 1 / -1;">
                    <strong>Địa chỉ giao hàng:</strong>
                    <span><?= e($order['diachi']) ?></span>
                </div>
                <?php if (!empty($order['ghi_chu'])): ?>
                <div style="grid-column: 1 / -1;">
                    <strong>Ghi chú:</strong>
                    <span style="font-weight: normal; color: #556254;"><?= e($order['ghi_chu']) ?></span>
                </div>
                <?php endif; ?>
                <div>
                    <strong>Phương thức thanh toán:</strong>
                    <span><?= e($order['phuong_thuc_tt']) ?></span>
                </div>
                <div>
                    <strong>Trạng thái:</strong>
                    <span style="color: #2b7a4b; font-weight: 700;"><?= e($order['trang_thai']) ?></span>
                </div>
            </div>

            <h3 style="text-align: left; margin: 25px 0 12px; color: var(--green-dark); font-size: 16px;">Chi tiết sản phẩm đã đặt:</h3>
            <table class="order-details-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th style="text-align: center;">Số lượng</th>
                        <th style="text-align: right;">Đơn giá</th>
                        <th style="text-align: right;">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e($item['ten_sanpham']) ?></strong>
                            <?php if (!empty($item['size'])): ?>
                                <span class="size-badge">Size <?= e($item['size']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($item['color'])): ?>
                                <span class="color-badge">Màu <?= e($item['color']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;"><?= (int)$item['so_luong'] ?></td>
                        <td style="text-align: right;"><?= money($item['don_gia']) ?></td>
                        <td style="text-align: right; font-weight: 700; color: var(--green);"><?= money($item['thanh_tien']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right; font-weight: 800; font-size: 16px; padding-top: 16px;">Tổng thanh toán:</td>
                        <td style="text-align: right; font-weight: 800; font-size: 18px; color: var(--green); padding-top: 16px;"><?= money($order['tong_tien']) ?></td>
                    </tr>
                </tfoot>
            </table>

            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin-top: 25px;">
                <a class="btn btn-primary" href="donhang.php?q=<?= (int)$order['id_donhang'] ?>">Theo dõi đơn hàng <span>📦</span></a>
                <a class="btn btn-buy-now" href="../index.php">Tiếp tục mua sắm <span>→</span></a>
                <a class="btn" style="background: var(--green-soft); color: var(--green-dark);" href="javascript:window.print()">In đơn hàng 🖨</a>
            </div>
        </div>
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
