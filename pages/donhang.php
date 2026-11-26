<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

function statusStepIndex(string $status): int {
    return match ($status) {
        'Chờ xử lý'     => 1,
        'Đang giao hàng' => 2,
        'Đã hoàn thành'  => 3,
        'Đã hủy'         => -1,
        default          => 1,
    };
}

function statusBadgeClass(string $status): string {
    return match ($status) {
        'Chờ xử lý'     => 'status-pill-pending',
        'Đang giao hàng' => 'status-pill-shipping',
        'Đã hoàn thành'  => 'status-pill-completed',
        'Đã hủy'         => 'status-pill-cancelled',
        default          => 'status-pill-pending',
    };
}

$cartCount = cart_count();
$query = trim((string)($_GET['q'] ?? ''));
$orders = [];
$searchMode = false;

if ($query !== '') {
    $searchMode = true;
    $cleanDigits = preg_replace('/[^0-9]/', '', $query);
    if ($cleanDigits !== '' && strlen($cleanDigits) <= 6) {
        // Search by Order ID or matching phone
        $stmt = $pdo->prepare("SELECT * FROM donhang WHERE id_donhang = :id OR sodienthoai LIKE :phone ORDER BY id_donhang DESC LIMIT 20");
        $stmt->execute([
            ':id'    => (int)$cleanDigits,
            ':phone' => '%' . $query . '%',
        ]);
    } else {
        // Search by phone number
        $stmt = $pdo->prepare("SELECT * FROM donhang WHERE sodienthoai LIKE :phone ORDER BY id_donhang DESC LIMIT 20");
        $stmt->execute([':phone' => '%' . $query . '%']);
    }
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (!empty($_SESSION['recent_orders']) && is_array($_SESSION['recent_orders'])) {
    $recentIds = array_values(array_unique(array_filter(array_map('intval', $_SESSION['recent_orders']), fn($v) => $v > 0)));
    if ($recentIds) {
        $placeholders = implode(',', array_fill(0, count($recentIds), '?'));
        $stmt = $pdo->prepare("SELECT * FROM donhang WHERE id_donhang IN ($placeholders) ORDER BY id_donhang DESC");
        $stmt->execute($recentIds);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Fetch order items for all displayed orders
$itemsByOrder = [];
if ($orders) {
    $orderIds = array_map(fn($o) => (int)$o['id_donhang'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmtItems = $pdo->prepare("SELECT * FROM chitietdonhang WHERE id_donhang IN ($placeholders) ORDER BY id_chitiet ASC");
    $stmtItems->execute($orderIds);
    foreach ($stmtItems->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $itemsByOrder[(int)$row['id_donhang']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theo dõi đơn hàng | AnAn Shop</title>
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
            <a href="../index.php#san-pham">Sản phẩm</a>
            <a class="active" href="donhang.php">Đơn hàng</a>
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
            <span>Theo dõi đơn hàng</span>
        </div>

        <div class="cart-title-row">
            <div>
                <div class="eyebrow">TRA CỨU TRẠNG THÁI</div>
                <h1>Đơn hàng <em>của tôi</em></h1>
            </div>
            <a class="text-link" href="../index.php#san-pham">← Tiếp tục mua sắm</a>
        </div>

        <!-- Lookup Form -->
        <div class="checkout-box" style="margin-bottom: 24px;">
            <form method="get" action="donhang.php" class="order-lookup-form">
                <input class="form-control" type="text" name="q" value="<?= e($query) ?>" placeholder="Nhập số điện thoại hoặc mã đơn hàng (ví dụ: 0912345678 hoặc 5)...">
                <button class="btn btn-primary" type="submit">Tra cứu <span>⌕</span></button>
                <?php if ($searchMode): ?>
                    <a class="btn" style="background: var(--green-soft); color: var(--green-dark);" href="donhang.php">Đơn gần đây</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($orders): ?>
            <p class="result-note" style="margin-bottom: 16px;">
                <?= $searchMode
                    ? 'Tìm thấy <strong>' . count($orders) . '</strong> đơn hàng cho từ khóa "<strong>' . e($query) . '</strong>"'
                    : 'Đơn hàng bạn vừa đặt trên trình duyệt này (<strong>' . count($orders) . '</strong> đơn):' ?>
            </p>

            <div class="order-track-list">
                <?php foreach ($orders as $order): ?>
                    <?php
                    $oid = (int)$order['id_donhang'];
                    $status = (string)$order['trang_thai'];
                    $step = statusStepIndex($status);
                    $orderItems = $itemsByOrder[$oid] ?? [];
                    ?>
                    <article class="checkout-box order-track-card">
                        <div class="order-track-header">
                            <div>
                                <h2 style="margin: 0; border: 0; padding: 0;">Đơn hàng #<?= $oid ?></h2>
                                <small style="color: var(--muted);">Đặt lúc: <?= e($order['ngay_dat']) ?> · <?= e($order['phuong_thuc_tt']) ?></small>
                            </div>
                            <span class="status-pill <?= statusBadgeClass($status) ?>"><?= e($status) ?></span>
                        </div>

                        <!-- Progress Stepper -->
                        <?php if ($step > 0): ?>
                        <div class="order-stepper" aria-label="Tiến trình đơn hàng">
                            <div class="step-item <?= $step >= 1 ? 'done' : '' ?>">
                                <span class="step-dot">1</span>
                                <span class="step-label">Chờ xử lý</span>
                            </div>
                            <div class="step-line <?= $step >= 2 ? 'done' : '' ?>"></div>
                            <div class="step-item <?= $step >= 2 ? 'done' : '' ?>">
                                <span class="step-dot">2</span>
                                <span class="step-label">Đang giao hàng</span>
                            </div>
                            <div class="step-line <?= $step >= 3 ? 'done' : '' ?>"></div>
                            <div class="step-item <?= $step >= 3 ? 'done' : '' ?>">
                                <span class="step-dot">3</span>
                                <span class="step-label">Đã hoàn thành</span>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="notice notice-error" style="margin: 14px 0;">
                            Đơn hàng này đã bị hủy. Số lượng sản phẩm đã được hoàn lại kho.
                        </div>
                        <?php endif; ?>

                        <div class="info-summary-grid" style="margin-top: 14px;">
                            <div><strong>Người nhận:</strong> <span><?= e($order['ten_khachhang']) ?></span></div>
                            <div><strong>Số điện thoại:</strong> <span><?= e($order['sodienthoai']) ?></span></div>
                            <div style="grid-column: 1 / -1;"><strong>Địa chỉ:</strong> <span><?= e($order['diachi']) ?></span></div>
                        </div>

                        <?php if ($orderItems): ?>
                        <table class="order-details-table" style="margin-top: 14px;">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th style="text-align: center;">SL</th>
                                    <th style="text-align: right;">Đơn giá</th>
                                    <th style="text-align: right;">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $it): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($it['ten_sanpham']) ?></strong>
                                        <?php if (!empty($it['size'])): ?>
                                            <span class="size-badge">Size <?= e($it['size']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($it['color'])): ?>
                                            <span class="color-badge"><span class="color-dot" style="background: <?= e(color_swatch_hex($it['color'])) ?>;"></span><?= e($it['color']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;"><?= (int)$it['so_luong'] ?></td>
                                    <td style="text-align: right;"><?= money($it['don_gia']) ?></td>
                                    <td style="text-align: right; font-weight: 700; color: var(--green);"><?= money($it['thanh_tien']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: 800;">Tổng cộng:</td>
                                    <td style="text-align: right; font-weight: 800; color: var(--green);"><?= money($order['tong_tien']) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span>📦</span>
                <strong><?= $searchMode ? 'Không tìm thấy đơn hàng phù hợp' : 'Bạn chưa có đơn hàng nào gần đây' ?></strong>
                <p><?= $searchMode ? 'Hãy kiểm tra lại số điện thoại hoặc mã đơn hàng của bạn.' : 'Hãy đặt hàng hoặc nhập số điện thoại vào ô phía trên để tra cứu đơn đã đặt.' ?></p>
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
        <span class="copyright">© <?= date('Y') ?> AnAn Shop.</span>
    </div>
</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
