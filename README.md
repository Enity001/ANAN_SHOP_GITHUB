> 🌐 **Ngôn ngữ / ภาษา:** **Tiếng Việt** ([README_VN.md](README_VN.md)) | **ภาษาไทย** ([README_TH.md](README_TH.md))

# AnAn Shop — Website Bán Quần Áo (PHP + MySQL / XAMPP)

Dự án website bán thời trang trực tuyến tích hợp đầy đủ giỏ hàng, chọn kích cỡ (Size) & màu sắc, quản lý tồn kho theo thời gian thực, theo dõi trạng thái đơn hàng và trang quản trị (Admin).

## Tính năng chính
- **Trang cửa hàng (`index.php`):** Lọc danh mục và tìm kiếm bằng AJAX (không tải lại trang), hiển thị số lượng tồn kho thực tế, chọn **Size** và **Màu sắc** ngay trên thẻ sản phẩm, hỗ trợ **Thêm giỏ** và **Mua ngay**.
- **Chi tiết sản phẩm & Giỏ hàng (`pages/chitiet.php`, `pages/giohang.php`):** Cho phép mua cùng một sản phẩm với nhiều Size/Màu khác nhau và **đổi Size/Màu trực tiếp trong giỏ hàng** trước khi đặt mua.
- **Đặt hàng & Trừ kho an toàn (`pages/dathang.php`, `pages/thanhcong.php`):** Kiểm tra và khóa dòng tồn kho bằng Transaction (`FOR UPDATE`) để tránh bán vượt số lượng trong kho.
- **Theo dõi trạng thái đơn hàng (`pages/donhang.php`):** Tự động hiển thị đơn hàng khách vừa đặt và cho phép tra cứu bằng số điện thoại hoặc mã đơn hàng với thanh tiến trình trực quan (`Chờ xử lý` → `Đang giao hàng` → `Đã hoàn thành`).
- **Trang quản trị Admin (`admin/index.php`, `admin/sanpham.php`):** Thêm/sửa/xóa sản phẩm, hình ảnh, Size, Màu sắc; điều chỉnh tồn kho nhanh (`-` / `+` / `+10`) bằng AJAX; cập nhật trạng thái đơn hàng và **tự động hoàn lại tồn kho** khi hủy đơn.

---

## Hướng dẫn cài đặt và chạy trên máy cá nhân (XAMPP)

### 1. Đặt mã nguồn vào thư mục `htdocs`
- **Windows:** Sao chép thư mục dự án vào `C:\xampp\htdocs\ANAN_SHOP`
- **Linux:** Sao chép thư mục dự án vào `/opt/lampp/htdocs/ANAN_SHOP`
  *(Trên Linux, cấp quyền ghi cho thư mục ảnh và session)*:
  ```bash
  sudo chmod -R 777 /opt/lampp/htdocs/ANAN_SHOP/assets
  sudo chmod 1777 /opt/lampp/temp
  ```

### 2. Khởi động Apache và MySQL trong XAMPP
- **Windows:** Mở **XAMPP Control Panel** → nhấn **Start** tại **Apache** và **MySQL**.
- **Linux:** Chạy lệnh `sudo /opt/lampp/lampp start`

### 3. Import cơ sở dữ liệu (`database/ananshop_db.sql`)
1. Mở trình duyệt và truy cập **http://localhost/phpmyadmin**
2. Chọn tab **Import** (Nhập) trên thanh công cụ.
3. Chọn tệp **`database/ananshop_db.sql`**.
4. Cuộn xuống cuối trang và nhấn **Import** *(tệp SQL đã bao gồm lệnh tự tạo database `ananshop_db` và toàn bộ dữ liệu mẫu)*.

### 4. Cấu hình kết nối cơ sở dữ liệu (nếu MySQL có mật khẩu)
Mặc định của XAMPP dùng tài khoản `root` và mật khẩu trống nên có thể chạy ngay.  
Nếu máy bạn có đặt mật khẩu cho MySQL, hãy cập nhật `DB_USER` và `DB_PASS` trong tệp `config/database.php` (tham khảo mẫu tại `config/database.example.php`).

### 5. Truy cập website
- **Trang cửa hàng:** http://localhost/ANAN_SHOP/
- **Theo dõi đơn hàng:** http://localhost/ANAN_SHOP/pages/donhang.php
- **Quản trị đơn hàng (Admin):** http://localhost/ANAN_SHOP/admin/
- **Quản trị sản phẩm / tồn kho / size / màu:** http://localhost/ANAN_SHOP/admin/sanpham.php
