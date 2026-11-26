> 🌐 **ภาษา / Ngôn ngữ:** **ภาษาไทย (TH)** | [Tiếng Việt (README_VN.md)](README_VN.md)

# AnAn Shop — เว็บไซต์ร้านค้าเสื้อผ้า (PHP + MySQL / XAMPP)

โปรเจกต์ร้านขายเสื้อผ้าออนไลน์พร้อมระบบจัดการหลังบ้าน (Admin), ตะกร้าสินค้า, เลือกไซส์/สี, สต็อกเรียลไทม์ และหน้าติดตามสถานะคำสั่งซื้อ

## ฟีเจอร์หลัก
- **หน้าร้านค้า (`index.php`):** กรองหมวดหมู่และค้นหาแบบ AJAX (ไม่เด้งรีโหลดหน้า), แสดงจำนวนสต็อกคงเหลือจริง, เลือก **Size** และ **สี (Màu sắc)** พร้อมปุ่ม **Thêm giỏ** และ **Mua ngay**
- **หน้าสินค้า & ตะกร้า (`pages/chitiet.php`, `pages/giohang.php`):** สั่งสินค้าตัวเดียวกันหลายไซส์/หลายสีได้ และเปลี่ยน Size/สี ในตะกร้าก่อนชำระเงินได้
- **ระบบชำระเงิน & ตัดสต็อก (`pages/dathang.php`, `pages/thanhcong.php`):** ตรวจสอบและล็อกสต็อกแบบ Transaction (`FOR UPDATE`) ป้องกันซื้อเกินสต็อก
- **ติดตามสถานะคำสั่งซื้อ (`pages/donhang.php`):** ลูกค้าดูสถานะออเดอร์ของตัวเองได้ทันที หรือค้นหาด้วยเบอร์โทร/รหัสออเดอร์
- **ฝั่งแอดมิน (`admin/index.php`, `admin/sanpham.php`):** จัดการสินค้า/รูป/Size/สี, ปรับสต็อกด่วน (`-` / `+` / `+10`), เปลี่ยนสถานะออเดอร์พร้อมคืนสต็อกอัตโนมัติเมื่อยกเลิก

---

## วิธีติดตั้งและรันบนเครื่องตัวเอง (XAMPP)

### 1. ดาวน์โหลดโปรเจกต์ไปวางใน `htdocs`
- **Windows:** วางโฟลเดอร์นี้ไว้ที่ `C:\xampp\htdocs\ANAN_SHOP`
- **Linux:** วางโฟลเดอร์นี้ไว้ที่ `/opt/lampp/htdocs/ANAN_SHOP`
  *(บน Linux ให้ตั้งสิทธิ์โฟลเดอร์รูปภาพและ session เพิ่มเติม)*:
  ```bash
  sudo chmod -R 777 /opt/lampp/htdocs/ANAN_SHOP/assets
  sudo chmod 1777 /opt/lampp/temp
  ```

### 2. เปิด Apache และ MySQL ใน XAMPP
- **Windows:** เปิด **XAMPP Control Panel** → กด **Start** ที่ **Apache** และ **MySQL**
- **Linux:** รัน `sudo /opt/lampp/lampp start`

### 3. นำเข้าฐานข้อมูล (`database/ananshop_db.sql`)
1. เปิดเบราว์เซอร์ไปที่ **http://localhost/phpmyadmin**
2. กดแท็บ **Import** (ด้านบน)
3. เลือกไฟล์ **`database/ananshop_db.sql`**
4. เลื่อนลงล่างสุดแล้วกด **Import** *(ไฟล์จะสร้างฐานข้อมูล `ananshop_db` และตารางทั้งหมดให้อัตโนมัติ)*

### 4. ตั้งค่าการเชื่อมต่อฐานข้อมูล (กรณี MySQL มีรหัสผ่าน)
ค่าเริ่มต้นของ XAMPP ไม่ต้องตั้งรหัสผ่าน (`root` / รหัสว่าง) สามารถเข้าใช้งานได้ทันที  
หากเครื่องของคุณตั้งรหัสผ่าน MySQL ไว้ ให้แก้ค่า `DB_USER` และ `DB_PASS` ในไฟล์ `config/database.php` (มีไฟล์ตัวอย่างอยู่ที่ `config/database.example.php`)

### 5. เปิดใช้งานเว็บไซต์
- **หน้าร้านค้า:** http://localhost/ANAN_SHOP/
- **ติดตามสถานะออเดอร์:** http://localhost/ANAN_SHOP/pages/donhang.php
- **หน้าแอดมิน (ออเดอร์):** http://localhost/ANAN_SHOP/admin/
- **หน้าแอดมิน (จัดการสินค้า/สต็อก/ไซส์/สี):** http://localhost/ANAN_SHOP/admin/sanpham.php
