CREATE DATABASE IF NOT EXISTS `ananshop_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ananshop_db`;

/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: ananshop_db
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `chitietdonhang`
--

DROP TABLE IF EXISTS `chitietdonhang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `chitietdonhang` (
  `id_chitiet` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_donhang` int(10) unsigned NOT NULL,
  `id_sanpham` int(10) unsigned NOT NULL,
  `ten_sanpham` varchar(150) NOT NULL,
  `size` varchar(30) NOT NULL DEFAULT '',
  `color` varchar(50) NOT NULL DEFAULT '',
  `so_luong` int(10) unsigned NOT NULL,
  `don_gia` decimal(12,2) NOT NULL,
  `thanh_tien` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id_chitiet`),
  KEY `idx_chitiet_donhang` (`id_donhang`),
  KEY `idx_chitiet_sanpham` (`id_sanpham`),
  CONSTRAINT `fk_chitiet_donhang` FOREIGN KEY (`id_donhang`) REFERENCES `donhang` (`id_donhang`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_chitiet_sanpham` FOREIGN KEY (`id_sanpham`) REFERENCES `sanpham` (`id_sanpham`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chitietdonhang`
--

LOCK TABLES `chitietdonhang` WRITE;
/*!40000 ALTER TABLE `chitietdonhang` DISABLE KEYS */;
INSERT INTO `chitietdonhang` VALUES
(6,4,30,'Áo khoác gió','M','',1,150000.00,150000.00);
/*!40000 ALTER TABLE `chitietdonhang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `danhmuc`
--

DROP TABLE IF EXISTS `danhmuc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `danhmuc` (
  `id_danhmuc` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ten_danhmuc` varchar(100) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_danhmuc`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `danhmuc`
--

LOCK TABLES `danhmuc` WRITE;
/*!40000 ALTER TABLE `danhmuc` DISABLE KEYS */;
INSERT INTO `danhmuc` VALUES
(1,'Áo ','Các mẫu áo trẻ trung, thời trang, phù hợp nhiều phong cách và thời tiết.',NULL,'2026-11-14 13:00:15'),
(2,'Váy','Những mẫu váy nữ thanh lịch, xinh xắn, phù hợp đi học, đi chơi và dự tiệc.',NULL,'2026-11-14 13:00:15'),
(3,'Quần','Các mẫu quần nam nữ hiện đại, form chuẩn, dễ phối đồ hằng ngày.',NULL,'2026-11-14 13:00:15'),
(4,'Giày Dép','Các mẫu giày dép thời trang đa dạng kiểu dáng, trẻ trung, dễ phối đồ.',NULL,'2026-11-14 13:00:15'),
(5,'Phụ kiện thời trang','Các phụ kiện thời trang giúp hoàn thiện phong cách và tạo điểm nhấn cho trang phục.',NULL,'2026-11-14 13:00:15');
/*!40000 ALTER TABLE `danhmuc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donhang`
--

DROP TABLE IF EXISTS `donhang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `donhang` (
  `id_donhang` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ten_khachhang` varchar(100) NOT NULL,
  `sodienthoai` varchar(20) NOT NULL,
  `diachi` text NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ngay_dat` datetime NOT NULL DEFAULT current_timestamp(),
  `tong_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `phuong_thuc_tt` varchar(30) NOT NULL DEFAULT 'COD',
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chờ xác nhận',
  PRIMARY KEY (`id_donhang`),
  KEY `idx_donhang_ngay_dat` (`ngay_dat`),
  KEY `idx_donhang_trang_thai` (`trang_thai`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donhang`
--

LOCK TABLES `donhang` WRITE;
/*!40000 ALTER TABLE `donhang` DISABLE KEYS */;
INSERT INTO `donhang` VALUES
(4,'Hin','0889911504','01 Chủ Văn An','Đầu đường cũ vào trường đại học Tây Bắc','2026-11-26 14:40:02',150000.00,'COD','Đã hoàn thành');
/*!40000 ALTER TABLE `donhang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sanpham`
--

DROP TABLE IF EXISTS `sanpham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sanpham` (
  `id_sanpham` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ten_sanpham` varchar(150) NOT NULL,
  `gia` decimal(12,2) NOT NULL DEFAULT 0.00,
  `so_luong` int(10) unsigned NOT NULL DEFAULT 0,
  `sizes` varchar(100) NOT NULL DEFAULT 'S,M,L,XL',
  `colors` varchar(150) NOT NULL DEFAULT 'Đen,Trắng,Xanh than,Be',
  `hinh_anh` varchar(255) DEFAULT NULL,
  `mo_ta` text DEFAULT NULL,
  `id_danhmuc` int(10) unsigned NOT NULL,
  `trang_thai` tinyint(1) NOT NULL DEFAULT 1,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_sanpham`),
  KEY `idx_sanpham_danhmuc` (`id_danhmuc`),
  KEY `idx_sanpham_ten` (`ten_sanpham`),
  CONSTRAINT `fk_sanpham_danhmuc` FOREIGN KEY (`id_danhmuc`) REFERENCES `danhmuc` (`id_danhmuc`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sanpham`
--

LOCK TABLES `sanpham` WRITE;
/*!40000 ALTER TABLE `sanpham` DISABLE KEYS */;
INSERT INTO `sanpham` VALUES
(21,'Giày thể thao',230000.00,30,'38,39,40,41,42','Trắng,Đen,Xám','','',4,1,'2026-11-14 13:21:05'),
(23,'Quần Jean Nam',250000.00,50,'S,M,L,XL','Xanh đậm,Xanh nhạt,Đen','','',3,1,'2026-11-14 13:21:05'),
(24,'Quần đùi nam',220000.00,35,'S,M,L,XL','Đen,Trắng,Xanh than,Be','','',3,1,'2026-11-14 13:21:05'),
(25,'Quần nỉ dài ống rộng',190000.00,40,'S,M,L,XL','Đen,Trắng,Xanh than,Be','','',3,1,'2026-11-14 13:21:05'),
(26,'Khăn choàng',120000.00,25,'Freesize','Đen,Be,Xanh than,Đỏ đô','','',5,1,'2026-11-14 13:21:05'),
(27,'Mũ lưỡi trai',35000.00,45,'Freesize','Đen,Be,Xanh than,Đỏ đô','','',5,1,'2026-11-14 13:21:05'),
(28,'Quần jean nữ',180000.00,32,'S,M,L,XL','Xanh đậm,Xanh nhạt,Đen','','',3,1,'2026-11-14 13:21:05'),
(29,'Áo thun',99000.00,18,'S,M,L,XL','Đen,Trắng,Xanh than,Be','ao_thun.jpg','',1,1,'2026-11-14 13:21:05'),
(30,'Áo khoác gió',150000.00,29,'S,M,L,XL','Đen,Trắng,Xanh than,Be','ao_khoac_gio.jpg','',1,1,'2026-11-14 13:21:05'),
(31,'Áo Polo Nam',250000.00,50,'S,M,L,XL','Đen,Trắng,Xanh than,Be','ao_polo_nam.jpg','',1,1,'2026-11-19 08:05:25'),
(32,'Áo Phao',259500.00,50,'S,M,L,XL','Đen,Trắng,Xanh than,Be','1795678929_ophao.jpg','',1,1,'2026-11-19 08:06:50');
/*!40000 ALTER TABLE `sanpham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `taikhoan`
--

DROP TABLE IF EXISTS `taikhoan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `taikhoan` (
  `id_taikhoan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ten_dang_nhap` varchar(50) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `vai_tro` varchar(20) NOT NULL DEFAULT 'admin',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_taikhoan`),
  UNIQUE KEY `ten_dang_nhap` (`ten_dang_nhap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taikhoan`
--

LOCK TABLES `taikhoan` WRITE;
/*!40000 ALTER TABLE `taikhoan` DISABLE KEYS */;
/*!40000 ALTER TABLE `taikhoan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'ananshop_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 15:20:14
