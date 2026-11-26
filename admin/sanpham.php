<?php
require_once __DIR__ . '/../config/database.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, ',', '.') . '₫'; }

function categoryIcon(string $name): string {
    $n = mb_strtolower($name, 'UTF-8');
    if (str_contains($n, 'áo')) return '👕';
    if (str_contains($n, 'váy') || str_contains($n, 'đầm')) return '👗';
    if (str_contains($n, 'quần')) return '👖';
    if (str_contains($n, 'khoác')) return '🧥';
    if (str_contains($n, 'phụ kiện')) return '👜';
    return '👚';
}

$message = '';
$messageType = 'success';

// Handle Success redirects
if (isset($_GET['success'])) {
    if ($_GET['success'] == '1') $message = 'Thêm sản phẩm mới thành công!';
    elseif ($_GET['success'] == '2') $message = 'Cập nhật thông tin sản phẩm thành công!';
    elseif ($_GET['success'] == '3') $message = 'Đã xóa sản phẩm thành công!';
    elseif ($_GET['success'] == '4') {
        $message = 'Sản phẩm đã từng có người đặt hàng nên hệ thống đã tự động chuyển sang trạng thái "Tạm ẩn" để bảo toàn lịch sử đơn hàng.';
        $messageType = 'info';
    }
}

// 1. Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $delId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($delId) {
        // Check if referenced in chitietdonhang
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM chitietdonhang WHERE id_sanpham = :id");
        $checkStmt->execute([':id' => $delId]);
        $orderCount = (int)$checkStmt->fetchColumn();

        if ($orderCount > 0) {
            // Soft delete by hiding it
            $stmt = $pdo->prepare("UPDATE sanpham SET trang_thai = 0 WHERE id_sanpham = :id");
            $stmt->execute([':id' => $delId]);
            header('Location: sanpham.php?success=4');
            exit;
        } else {
            // Delete product completely
            $stmt = $pdo->prepare("DELETE FROM sanpham WHERE id_sanpham = :id");
            $stmt->execute([':id' => $delId]);
            header('Location: sanpham.php?success=3');
            exit;
        }
    }
}

// 1.5 Handle Quick Stock Adjustment (AJAX or standard POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_stock') {
    $id = filter_input(INPUT_POST, 'id_sanpham', FILTER_VALIDATE_INT);
    $delta = filter_input(INPUT_POST, 'delta', FILTER_VALIDATE_INT);
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
              || isset($_POST['ajax']);

    $ok = false;
    $newStock = 0;
    if ($id && $delta !== false && $delta !== null) {
        $stmt = $pdo->prepare("UPDATE sanpham SET so_luong = GREATEST(0, so_luong + :delta) WHERE id_sanpham = :id");
        $stmt->execute([':delta' => $delta, ':id' => $id]);
        $sel = $pdo->prepare("SELECT so_luong FROM sanpham WHERE id_sanpham = :id");
        $sel->execute([':id' => $id]);
        $val = $sel->fetchColumn();
        if ($val !== false) {
            $ok = true;
            $newStock = (int)$val;
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $ok, 'id_sanpham' => (int)$id, 'so_luong' => $newStock]);
        exit;
    }
    header('Location: sanpham.php?success=2');
    exit;
}

// 2. Handle Add / Edit Action via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = filter_input(INPUT_POST, 'id_sanpham', FILTER_VALIDATE_INT);
    $name = trim($_POST['ten_sanpham'] ?? '');
    $categoryId = filter_input(INPUT_POST, 'id_danhmuc', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'gia', FILTER_VALIDATE_FLOAT);
    $stock = filter_input(INPUT_POST, 'so_luong', FILTER_VALIDATE_INT);
    $sizes = trim($_POST['sizes'] ?? 'S,M,L,XL');
    if ($sizes === '') $sizes = 'Freesize';
    $colors = trim($_POST['colors'] ?? 'Đen,Trắng,Xanh than,Be');
    if ($colors === '') $colors = 'Đen,Trắng';
    $description = trim($_POST['mo_ta'] ?? '');
    $status = isset($_POST['trang_thai']) ? (int)$_POST['trang_thai'] : 1;

    if ($name === '' || $categoryId === false || $price === false || $stock === false) {
        $message = 'Vui lòng điền đầy đủ các thông tin bắt buộc (Tên, Danh mục, Giá, Số lượng).';
        $messageType = 'error';
    } else {
        // Handle image upload
        $imageName = $_POST['current_image'] ?? '';
        if (isset($_FILES['hinh_anh']) && $_FILES['hinh_anh']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['hinh_anh'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($ext, $allowedExts, true)) {
                $targetDir = __DIR__ . '/../assets/images/products/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($file['name']));
                $targetFile = $targetDir . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $imageName = $newFileName;
                }
            } else {
                $message = 'Định dạng ảnh không hợp lệ! Chỉ chấp nhận file JPG, PNG, WEBP, GIF.';
                $messageType = 'error';
            }
        }

        if ($messageType !== 'error') {
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO sanpham (ten_sanpham, gia, so_luong, sizes, colors, hinh_anh, mo_ta, id_danhmuc, trang_thai)
                    VALUES (:name, :price, :stock, :sizes, :colors, :image, :mota, :category, :status)
                ");
                $stmt->execute([
                    ':name'     => $name,
                    ':price'    => $price,
                    ':stock'    => $stock,
                    ':sizes'    => $sizes,
                    ':colors'   => $colors,
                    ':image'    => $imageName,
                    ':mota'     => $description,
                    ':category' => $categoryId,
                    ':status'   => $status
                ]);
                header('Location: sanpham.php?success=1');
                exit;
            } elseif ($action === 'edit' && $id) {
                $stmt = $pdo->prepare("
                    UPDATE sanpham 
                    SET ten_sanpham = :name, 
                        gia = :price, 
                        so_luong = :stock, 
                        sizes = :sizes,
                        colors = :colors,
                        hinh_anh = :image, 
                        mo_ta = :mota, 
                        id_danhmuc = :category, 
                        trang_thai = :status
                    WHERE id_sanpham = :id
                ");
                $stmt->execute([
                    ':name'     => $name,
                    ':price'    => $price,
                    ':stock'    => $stock,
                    ':sizes'    => $sizes,
                    ':colors'   => $colors,
                    ':image'    => $imageName,
                    ':mota'     => $description,
                    ':category' => $categoryId,
                    ':status'   => $status,
                    ':id'       => $id
                ]);
                header('Location: sanpham.php?success=2');
                exit;
            }
        }
    }
}

// Fetch all categories for select options
$categories = $pdo->query("SELECT id_danhmuc, ten_danhmuc FROM danhmuc ORDER BY id_danhmuc ASC")->fetchAll(PDO::FETCH_ASSOC);

// If editing a product, fetch its details
$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId) {
        $stmt = $pdo->prepare("SELECT * FROM sanpham WHERE id_sanpham = :id");
        $stmt->execute([':id' => $editId]);
        $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Fetch all products joined with categories
$products = $pdo->query("
    SELECT s.*, d.ten_danhmuc 
    FROM sanpham s 
    LEFT JOIN danhmuc d ON s.id_danhmuc = d.id_danhmuc 
    ORDER BY s.id_sanpham DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Sản phẩm | AnAn Shop Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 15px; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,.02); }
        .admin-table th, .admin-table td { padding: 14px 16px; border-bottom: 1px solid #eff3ec; text-align: left; font-size: 14px; }
        .admin-table th { background: #eaf1e7; color: var(--green-dark); font-weight: 700; }
        .product-thumb { width: 44px; height: 44px; border-radius: 6px; object-fit: cover; background: #eef3eb; display: grid; place-items: center; font-size: 24px; border: 1px solid #dfe7dc; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-hidden { background: #f3f4f6; color: #6b7280; }
        .badge-low { background: #fef3c7; color: #92400e; }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .file-upload-box { border: 2px dashed #d1ded0; border-radius: 8px; padding: 14px; background: #fafcf8; }
        .current-image-preview { display: flex; align-items: center; gap: 12px; margin-top: 8px; }
        .current-image-preview img { width: 50px; height: 50px; border-radius: 6px; object-fit: cover; border: 1px solid #d0ded0; }
        .btn-danger { background: #fce8e6; color: #ba2818; }
        .btn-danger:hover { background: #f8cfcb; }
        .btn-edit { background: #eef5ea; color: var(--green); }
        .btn-edit:hover { background: #dfecda; }
        @media (max-width: 760px) {
            .form-grid-2 { grid-template-columns: 1fr; }
        }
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
            <a href="index.php">Quản lý Đơn hàng</a>
            <a class="active" href="sanpham.php">Quản lý Sản phẩm</a>
            <a href="../index.php" target="_blank">Xem Cửa hàng ↗</a>
        </nav>
    </div>
</header>

<main class="page-shell">
    <div class="container">
        <div class="cart-title-row">
            <div>
                <div class="eyebrow">HỆ THỐNG QUẢN TRỊ</div>
                <h1>Quản lý <em>Sản phẩm</em></h1>
            </div>
            <a class="btn btn-primary" href="#productForm" onclick="document.getElementById('productForm').scrollIntoView({behavior: 'smooth'})">
                ＋ Thêm sản phẩm mới
            </a>
        </div>

        <?php if ($message): ?>
            <div class="notice <?= $messageType === 'error' ? 'notice-error' : '' ?>">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <!-- Form Thêm / Chỉnh sửa sản phẩm -->
        <div class="checkout-box" id="productForm" style="margin-bottom: 35px; border: 2px solid <?= $editProduct ? '#7ba573' : '#d2dfd0' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; border-bottom: 1px solid #edf2ea; padding-bottom: 12px;">
                <h2 style="margin: 0; border: 0; padding: 0;">
                    <?= $editProduct ? '✏️ Chỉnh sửa sản phẩm #' . (int)$editProduct['id_sanpham'] : '➕ Thêm sản phẩm mới' ?>
                </h2>
                <?php if ($editProduct): ?>
                    <a class="btn" style="background: #eef3ec; color: var(--green-dark); padding: 7px 14px; font-size: 13px;" href="sanpham.php">
                        ✕ Hủy chế độ sửa
                    </a>
                <?php endif; ?>
            </div>

            <form action="sanpham.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="id_sanpham" value="<?= (int)$editProduct['id_sanpham'] ?>">
                    <input type="hidden" name="current_image" value="<?= e($editProduct['hinh_anh']) ?>">
                <?php endif; ?>

                <div class="form-grid-2">
                    <!-- Left Column -->
                    <div>
                        <div class="form-group">
                            <label for="ten_sanpham">Tên sản phẩm <span class="req">*</span></label>
                            <input class="form-control" type="text" id="ten_sanpham" name="ten_sanpham" 
                                   value="<?= e($editProduct['ten_sanpham'] ?? '') ?>" 
                                   placeholder="Ví dụ: Áo thun cotton, Quần jeans..." required>
                        </div>

                        <div class="form-group">
                            <label for="id_danhmuc">Danh mục sản phẩm <span class="req">*</span></label>
                            <select class="form-control" id="id_danhmuc" name="id_danhmuc" required>
                                <option value="">-- Chọn danh mục --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id_danhmuc'] ?>" 
                                        <?= (isset($editProduct['id_danhmuc']) && $editProduct['id_danhmuc'] == $cat['id_danhmuc']) ? 'selected' : '' ?>>
                                        <?= e($cat['ten_danhmuc']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="gia">Giá bán (₫) <span class="req">*</span></label>
                                <input class="form-control" type="number" id="gia" name="gia" step="500" min="0" 
                                       value="<?= e($editProduct['gia'] ?? '') ?>" 
                                       placeholder="Ví dụ: 25000" required>
                            </div>
                            <div class="form-group">
                                <label for="so_luong">Số lượng tồn kho <span class="req">*</span></label>
                                <input class="form-control" type="number" id="so_luong" name="so_luong" min="0" 
                                       value="<?= e($editProduct['so_luong'] ?? '50') ?>" 
                                       placeholder="Ví dụ: 40" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="sizes">Kích cỡ / Size (cách nhau bằng dấu phẩy)</label>
                            <input class="form-control" type="text" id="sizes" name="sizes"
                                   value="<?= e($editProduct['sizes'] ?? 'S,M,L,XL') ?>"
                                   placeholder="Ví dụ: S,M,L,XL hoặc 38,39,40,41,42 hoặc Freesize">
                        </div>

                        <div class="form-group">
                            <label for="colors">Màu sắc (cách nhau bằng dấu phẩy)</label>
                            <input class="form-control" type="text" id="colors" name="colors"
                                   value="<?= e($editProduct['colors'] ?? 'Đen,Trắng,Xanh than,Be') ?>"
                                   placeholder="Ví dụ: Đen,Trắng,Xanh than,Be">
                        </div>

                        <div class="form-group">
                            <label for="trang_thai">Trạng thái bán</label>
                            <select class="form-control" id="trang_thai" name="trang_thai">
                                <option value="1" <?= (!isset($editProduct['trang_thai']) || $editProduct['trang_thai'] == 1) ? 'selected' : '' ?>>
                                    ✓ Đang bán (Hiển thị ngoài shop)
                                </option>
                                <option value="0" <?= (isset($editProduct['trang_thai']) && $editProduct['trang_thai'] == 0) ? 'selected' : '' ?>>
                                    ✕ Tạm ẩn (Ngừng kinh doanh)
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div>
                        <div class="form-group">
                            <label for="hinh_anh">Hình ảnh sản phẩm</label>
                            <div class="file-upload-box">
                                <input class="form-control" type="file" id="hinh_anh" name="hinh_anh" accept="image/*">
                                <small style="display: block; margin-top: 6px; color: #738072;">
                                    Hỗ trợ: JPG, PNG, WEBP, GIF. File sẽ được lưu vào <code>assets/images/products/</code>
                                </small>

                                <?php if ($editProduct && !empty($editProduct['hinh_anh'])): ?>
                                    <?php 
                                    $imgFile = $editProduct['hinh_anh'];
                                    $imgPath = __DIR__ . '/../assets/images/products/' . basename($imgFile);
                                    ?>
                                    <div class="current-image-preview">
                                        <?php if (is_file($imgPath)): ?>
                                            <img src="../assets/images/products/<?= e(basename($imgFile)) ?>" alt="Ảnh hiện tại">
                                        <?php else: ?>
                                            <div class="product-thumb">👕</div>
                                        <?php endif; ?>
                                        <span style="font-size: 13px; color: #526050;">
                                            Ảnh hiện tại: <strong><?= e($imgFile) ?></strong><br>
                                            <small>(Nếu không chọn file mới, ảnh này sẽ được giữ nguyên)</small>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="mo_ta">Mô tả chi tiết sản phẩm</label>
                            <textarea class="form-control" id="mo_ta" name="mo_ta" rows="4" 
                                      placeholder="Chất liệu, kiểu dáng, màu sắc và hướng dẫn bảo quản..."><?= e($editProduct['mo_ta'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 15px; display: flex; gap: 12px; align-items: center;">
                    <button class="btn btn-primary" type="submit" style="padding: 12px 28px;">
                        <?= $editProduct ? 'Cập nhật sản phẩm ✓' : 'Lưu sản phẩm vào shop ＋' ?>
                    </button>
                    <?php if ($editProduct): ?>
                        <a class="btn" style="background: #eef3ec; color: var(--green-dark);" href="sanpham.php">Hủy bỏ</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Product List Table -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h2 style="margin: 0; font-size: 20px; color: var(--green-dark);">
                Danh sách sản phẩm hiện có (<?= count($products) ?> món)
            </h2>
        </div>

        <?php if ($products): ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">Ảnh</th>
                        <th>Tên sản phẩm</th>
                        <th>Danh mục</th>
                        <th style="text-align: right;">Giá bán</th>
                        <th style="text-align: center;">Tồn kho</th>
                        <th style="text-align: center;">Trạng thái</th>
                        <th style="text-align: center; width: 150px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                    <?php
                    $img = trim((string)($p['hinh_anh'] ?? ''));
                    $imgPath = __DIR__ . '/../assets/images/products/' . basename($img);
                    $hasImg = ($img !== '' && is_file($imgPath));
                    ?>
                    <tr>
                        <td style="text-align: center;">
                            <?php if ($hasImg): ?>
                                <img class="product-thumb" src="../assets/images/products/<?= e(basename($img)) ?>" alt="<?= e($p['ten_sanpham']) ?>">
                            <?php else: ?>
                                <div class="product-thumb"><?= categoryIcon($p['ten_danhmuc'] ?? '') ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e($p['ten_sanpham']) ?></strong>
                            <br><small style="color: #8c9889;">Mã #<?= (int)$p['id_sanpham'] ?> · Size: <?= e($p['sizes'] ?? 'S,M,L,XL') ?> · Màu: <?= e($p['colors'] ?? 'Đen,Trắng') ?></small>
                        </td>
                        <td><?= e($p['ten_danhmuc'] ?? 'Chưa phân loại') ?></td>
                        <td style="text-align: right; font-weight: 700; color: var(--green);">
                            <?= money($p['gia']) ?>
                        </td>
                        <td style="text-align: center;">
                            <div class="stock-control" data-product-id="<?= (int)$p['id_sanpham'] ?>" style="display: inline-flex; align-items: center; gap: 6px;">
                                <button type="button" class="btn-stock-adj" data-delta="-1" title="Giảm 1" style="padding: 2px 8px; border: 1px solid var(--line); background: #fff; color: var(--green-dark); border-radius: 4px; cursor: pointer;">-</button>
                                <span class="stock-badge-val">
                                <?php if ((int)$p['so_luong'] > 10): ?>
                                    <span class="badge badge-active"><?= (int)$p['so_luong'] ?></span>
                                <?php elseif ((int)$p['so_luong'] > 0): ?>
                                    <span class="badge badge-low">Còn <?= (int)$p['so_luong'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-hidden">Hết hàng</span>
                                <?php endif; ?>
                                </span>
                                <button type="button" class="btn-stock-adj" data-delta="1" title="Tăng 1" style="padding: 2px 8px; border: 1px solid var(--line); background: #fff; color: var(--green-dark); border-radius: 4px; cursor: pointer;">+</button>
                                <button type="button" class="btn-stock-adj" data-delta="10" title="Nhập thêm 10" style="padding: 2px 6px; border: 1px solid var(--line); background: var(--green-soft); color: var(--green-dark); border-radius: 4px; cursor: pointer; font-size: 11px; font-weight: 700;">+10</button>
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <?php if ((int)$p['trang_thai'] === 1): ?>
                                <span class="badge badge-active">Đang bán</span>
                            <?php else: ?>
                                <span class="badge badge-hidden">Tạm ẩn</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <div style="display: inline-flex; gap: 8px;">
                                <a class="btn btn-edit" style="padding: 6px 12px; font-size: 13px;" 
                                   href="sanpham.php?edit=<?= (int)$p['id_sanpham'] ?>#productForm">
                                    Sửa
                                </a>
                                <a class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;" 
                                   href="sanpham.php?action=delete&id=<?= (int)$p['id_sanpham'] ?>" 
                                   onclick="return confirm('Bạn có chắc muốn xóa hoặc ẩn sản phẩm: <?= addslashes(e($p['ten_sanpham'])) ?>?')">
                                    Xóa
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <span>👚</span>
            <strong>Chưa có sản phẩm nào</strong>
            <p>Hãy thêm sản phẩm đầu tiên bằng biểu mẫu ở trên.</p>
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
<script>
document.querySelectorAll('.btn-stock-adj').forEach((btn) => {
    btn.addEventListener('click', async () => {
        const wrap = btn.closest('.stock-control');
        if (!wrap) return;
        const productId = wrap.dataset.productId;
        const delta = btn.dataset.delta;
        btn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('action', 'quick_stock');
            fd.append('id_sanpham', productId);
            fd.append('delta', delta);
            fd.append('ajax', '1');
            const res = await fetch('sanpham.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await res.json();
            if (data.success) {
                const badgeWrap = wrap.querySelector('.stock-badge-val');
                const qty = parseInt(data.so_luong, 10);
                if (qty > 10) {
                    badgeWrap.innerHTML = `<span class="badge badge-active">${qty}</span>`;
                } else if (qty > 0) {
                    badgeWrap.innerHTML = `<span class="badge badge-low">Còn ${qty}</span>`;
                } else {
                    badgeWrap.innerHTML = `<span class="badge badge-hidden">Hết hàng</span>`;
                }
            }
        } catch (err) {
            console.error('Lỗi cập nhật tồn kho:', err);
        } finally {
            btn.disabled = false;
        }
    });
});
</script>
</body>
</html>
