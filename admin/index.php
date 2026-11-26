<?php
require_once __DIR__ . '/../config/database.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

$message = '';
// Handle status update (with automatic stock restoration on cancel)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $status = trim($_POST['trang_thai'] ?? '');
    $allowed = ['Chờ xử lý', 'Đang giao hàng', 'Đã hoàn thành', 'Đã hủy'];
    if ($orderId && in_array($status, $allowed, true)) {
        try {
            $pdo->beginTransaction();
            $curStmt = $pdo->prepare("SELECT trang_thai FROM donhang WHERE id_donhang = :id FOR UPDATE");
            $curStmt->execute([':id' => $orderId]);
            $prevStatus = $curStmt->fetchColumn();

            if ($prevStatus !== false && $prevStatus !== $status) {
                $itemsStmt = $pdo->prepare("SELECT id_sanpham, so_luong FROM chitietdonhang WHERE id_donhang = :id");
                $itemsStmt->execute([':id' => $orderId]);
                $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

                if ($status === 'Đã hủy' && $prevStatus !== 'Đã hủy') {
                    // Restore stock back to inventory
                    $restoreStmt = $pdo->prepare("UPDATE sanpham SET so_luong = so_luong + :qty WHERE id_sanpham = :id");
                    foreach ($orderItems as $oi) {
                        $restoreStmt->execute([':qty' => (int)$oi['so_luong'], ':id' => (int)$oi['id_sanpham']]);
                    }
                    $message = 'Đã hủy đơn hàng #' . $orderId . ' và hoàn lại tồn kho tự động.';
                } elseif ($prevStatus === 'Đã hủy' && $status !== 'Đã hủy') {
                    // Re-deduct stock when re-opening a cancelled order
                    $deductStmt = $pdo->prepare("UPDATE sanpham SET so_luong = so_luong - :qty WHERE id_sanpham = :id AND so_luong >= :qty_check");
                    foreach ($orderItems as $oi) {
                        $qty = (int)$oi['so_luong'];
                        $deductStmt->execute([':qty' => $qty, ':qty_check' => $qty, ':id' => (int)$oi['id_sanpham']]);
                        if ($deductStmt->rowCount() === 0) {
                            throw new RuntimeException('Không đủ tồn kho để mở lại đơn hàng #' . $orderId . '.');
                        }
                    }
                    $message = 'Đã mở lại đơn hàng #' . $orderId . ' (' . $status . ') và trừ lại tồn kho.';
                } else {
                    $message = 'Đã cập nhật trạng thái đơn hàng #' . $orderId . ' thành: ' . $status;
                }

                $stmt = $pdo->prepare("UPDATE donhang SET trang_thai = :status WHERE id_donhang = :id");
                $stmt->execute([':status' => $status, ':id' => $orderId]);
            }
            $pdo->commit();
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Lỗi cập nhật trạng thái: ' . $ex->getMessage();
        }
    }
}

// Fetch all orders
$orders = $pdo->query("SELECT * FROM donhang ORDER BY id_donhang DESC")->fetchAll(PDO::FETCH_ASSOC);

// If viewing details for a specific order
$selectedOrder = null;
$orderDetails = [];
$viewId = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT);
if ($viewId) {
    $stmt = $pdo->prepare("SELECT * FROM donhang WHERE id_donhang = :id");
    $stmt->execute([':id' => $viewId]);
    $selectedOrder = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($selectedOrder) {
        $stmtItems = $pdo->prepare("SELECT * FROM chitietdonhang WHERE id_donhang = :id ORDER BY id_chitiet ASC");
        $stmtItems->execute([':id' => $viewId]);
        $orderDetails = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng | AnAn Shop Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 15px; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,.02); }
        .admin-table th, .admin-table td { padding: 14px 16px; border-bottom: 1px solid #eff3ec; text-align: left; font-size: 14px; }
        .admin-table th { background: #eaf1e7; color: var(--green-dark); font-weight: 700; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-shipping { background: #dbeafe; color: #1e40af; }
        .badge-completed { background: #dcfce7; color: #166534; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
        .status-select { padding: 6px 10px; border: 1px solid #d4dfd0; border-radius: 4px; font-size: 13px; font-family: var(--font); background: white; }
    </style>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark">A</span>
            <span>AnAn <span class="brand-light">Shop</span></span>
        </a>
        <nav class="main-nav detail-nav">
            <a class="active" href="index.php">Quản lý Đơn hàng</a>
            <a href="sanpham.php">Quản lý Sản phẩm</a>
            <a href="../index.php" target="_blank">Xem Cửa hàng ↗</a>
        </nav>
    </div>
</header>

<main class="page-shell">
    <div class="container">
        <div class="cart-title-row">
            <div>
                <div class="eyebrow">HỆ THỐNG QUẢN TRỊ</div>
                <h1>Danh sách <em>Đơn hàng</em></h1>
            </div>
            <a class="text-link" href="../index.php">← Về trang mua hàng</a>
        </div>

        <?php if ($message): ?>
            <div class="notice"><?= e($message) ?></div>
        <?php endif; ?>

        <!-- Selected order detail modal/card -->
        <?php if ($selectedOrder): ?>
        <div class="checkout-box" style="margin-bottom: 30px; border: 2px solid #bcd4b7;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2 style="margin: 0; border: 0; padding: 0;">Chi tiết đơn hàng #<?= (int)$selectedOrder['id_donhang'] ?></h2>
                <a class="btn" style="background: #eef3ec; color: var(--green-dark); padding: 8px 14px;" href="index.php">Đóng xem chi tiết ✕</a>
            </div>

            <div class="info-summary-grid">
                <div><strong>Khách hàng:</strong> <span><?= e($selectedOrder['ten_khachhang']) ?></span></div>
                <div><strong>Số điện thoại:</strong> <span><?= e($selectedOrder['sodienthoai']) ?></span></div>
                <div style="grid-column: 1 / -1;"><strong>Địa chỉ:</strong> <span><?= e($selectedOrder['diachi']) ?></span></div>
                <?php if (!empty($selectedOrder['ghi_chu'])): ?>
                    <div style="grid-column: 1 / -1;"><strong>Ghi chú:</strong> <span><?= e($selectedOrder['ghi_chu']) ?></span></div>
                <?php endif; ?>
                <div><strong>Ngày đặt:</strong> <span><?= e($selectedOrder['ngay_dat']) ?></span></div>
                <div><strong>Phương thức thanh toán:</strong> <span><?= e($selectedOrder['phuong_thuc_tt']) ?></span></div>
            </div>

            <h3 style="margin-top: 20px; font-size: 15px; color: var(--green-dark);">Các sản phẩm trong đơn:</h3>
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
                    <?php foreach ($orderDetails as $d): ?>
                    <tr>
                        <td>
                            <strong><?= e($d['ten_sanpham']) ?></strong>
                            <?php if (!empty($d['size'])): ?>
                                <span class="size-badge">Size <?= e($d['size']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($d['color'])): ?>
                                <span class="color-badge">Màu <?= e($d['color']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;"><?= (int)$d['so_luong'] ?></td>
                        <td style="text-align: right;"><?= money($d['don_gia']) ?></td>
                        <td style="text-align: right; font-weight: 700; color: var(--green);"><?= money($d['thanh_tien']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right; font-weight: 800; font-size: 16px;">Tổng cộng:</td>
                        <td style="text-align: right; font-weight: 800; font-size: 18px; color: var(--green);"><?= money($selectedOrder['tong_tien']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>

        <!-- Orders Table -->
        <?php if ($orders): ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã ĐH</th>
                        <th>Khách hàng</th>
                        <th>Điện thoại</th>
                        <th>Ngày đặt</th>
                        <th style="text-align: right;">Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th style="text-align: center;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td><strong>#<?= (int)$ord['id_donhang'] ?></strong></td>
                        <td><?= e($ord['ten_khachhang']) ?></td>
                        <td><?= e($ord['sodienthoai']) ?></td>
                        <td><small style="color: #6d7b69;"><?= date('d/m/Y H:i', strtotime($ord['ngay_dat'])) ?></small></td>
                        <td style="text-align: right; font-weight: 700; color: var(--green);"><?= money($ord['tong_tien']) ?></td>
                        <td><small><?= e($ord['phuong_thuc_tt']) ?></small></td>
                        <td>
                            <form method="post" action="index.php" style="display: inline-block;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= (int)$ord['id_donhang'] ?>">
                                <select class="status-select" name="trang_thai" onchange="this.form.submit()">
                                    <option value="Chờ xử lý" <?= $ord['trang_thai'] === 'Chờ xử lý' ? 'selected' : '' ?>>Chờ xử lý</option>
                                    <option value="Đang giao hàng" <?= $ord['trang_thai'] === 'Đang giao hàng' ? 'selected' : '' ?>>Đang giao hàng</option>
                                    <option value="Đã hoàn thành" <?= $ord['trang_thai'] === 'Đã hoàn thành' ? 'selected' : '' ?>>Đã hoàn thành</option>
                                    <option value="Đã hủy" <?= $ord['trang_thai'] === 'Đã hủy' ? 'selected' : '' ?>>Đã hủy</option>
                                </select>
                            </form>
                        </td>
                        <td style="text-align: center;">
                            <a class="btn btn-primary" style="padding: 6px 12px; font-size: 12px;" href="index.php?view=<?= (int)$ord['id_donhang'] ?>">Chi tiết</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <span>📦</span>
            <strong>Chưa có đơn hàng nào</strong>
            <p>Khi khách hàng đặt hàng qua website, thông tin đơn hàng sẽ hiển thị tại đây.</p>
            <a class="btn btn-primary" href="../index.php">Xem trang mua sắm</a>
        </div>
        <?php endif; ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <a class="brand footer-brand" href="index.php">
            <span class="brand-mark">A</span>
            <span>AnAn <span class="brand-light">Shop</span></span>
        </a>
        <p>Hệ thống quản trị bán hàng AnAn Shop.</p>
        <span class="copyright">© <?= date('Y') ?> AnAn Shop Admin.</span>
    </div>
</footer>
</body>
</html>
