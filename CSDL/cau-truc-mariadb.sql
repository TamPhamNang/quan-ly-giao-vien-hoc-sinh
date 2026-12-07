-- SongKEdu v0.3 - MySQL 8.4 LTS
-- Import only into an EMPTY selected database. No DROP or TRUNCATE.
-- PHP must enforce roles, effective dates, scheduling, capacity, deadlines and publication rules.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+07:00';
SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ÄÄƒng nháº­p vÃ  má»™t vai trÃ² duy nháº¥t cho má»—i tÃ i khoáº£n.
CREATE TABLE `tai_khoan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ten_dang_nhap` VARCHAR(50) NOT NULL,
  `mat_khau_bam` VARCHAR(255) NOT NULL,
  `can_doi_mat_khau` TINYINT(1) NOT NULL DEFAULT 0,
  `ten_hien_thi` VARCHAR(100) NOT NULL,
  `vai_tro` ENUM('QUAN_TRI','GIAO_VU','GIAO_VIEN','HOC_SINH') NOT NULL,
  `trang_thai` ENUM('HOAT_DONG','BI_KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `hoc_sinh_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `giao_vien_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_tai_khoan_1` UNIQUE (`ten_dang_nhap`),
  CONSTRAINT `uq_tai_khoan_2` UNIQUE (`hoc_sinh_id`),
  CONSTRAINT `uq_tai_khoan_3` UNIQUE (`giao_vien_id`),
  CONSTRAINT `ck_tai_khoan_1` CHECK ((vai_tro='HOC_SINH' AND hoc_sinh_id IS NOT NULL AND giao_vien_id IS NULL) OR (vai_tro='GIAO_VIEN' AND giao_vien_id IS NOT NULL AND hoc_sinh_id IS NULL) OR (vai_tro IN ('QUAN_TRI','GIAO_VU') AND hoc_sinh_id IS NULL AND giao_vien_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Há»“ sÆ¡ ngÆ°á»i há»c vÃ  ngÆ°á»i Ä‘áº¡i diá»‡n, Ä‘á»™c láº­p tÃ i khoáº£n.
CREATE TABLE `hoc_sinh` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_hoc_sinh` VARCHAR(30) NOT NULL,
  `ho_ten` VARCHAR(100) NOT NULL,
  `ngay_sinh` DATE NOT NULL,
  `dien_thoai` VARCHAR(20) NOT NULL,
  `email` VARCHAR(254) NULL DEFAULT NULL,
  `dia_chi` VARCHAR(255) NULL DEFAULT NULL,
  `ten_dai_dien` VARCHAR(100) NULL DEFAULT NULL,
  `sdt_dai_dien` VARCHAR(20) NULL DEFAULT NULL,
  `trang_thai` ENUM('DANG_THEO_HOC','NGUNG_HOC') NOT NULL DEFAULT 'DANG_THEO_HOC',
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_hoc_sinh_1` UNIQUE (`ma_hoc_sinh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Há»“ sÆ¡ giÃ¡o viÃªn vÃ  chuyÃªn mÃ´n giáº£ng dáº¡y.
CREATE TABLE `giao_vien` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_giao_vien` VARCHAR(30) NOT NULL,
  `ho_ten` VARCHAR(100) NOT NULL,
  `dien_thoai` VARCHAR(20) NOT NULL,
  `email` VARCHAR(254) NULL DEFAULT NULL,
  `chuyen_mon` VARCHAR(255) NULL DEFAULT NULL,
  `trang_thai` ENUM('DANG_LAM_VIEC','NGUNG_LAM_VIEC') NOT NULL DEFAULT 'DANG_LAM_VIEC',
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_giao_vien_1` UNIQUE (`ma_giao_vien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ChÆ°Æ¡ng trÃ¬nh Ä‘Ã o táº¡o, khÃ´ng pháº£i má»™t lá»›p cá»¥ thá»ƒ.
CREATE TABLE `khoa_hoc` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_khoa_hoc` VARCHAR(30) NOT NULL,
  `ten_khoa_hoc` VARCHAR(150) NOT NULL,
  `trinh_do` VARCHAR(100) NULL DEFAULT NULL,
  `so_buoi_du_kien` SMALLINT UNSIGNED NOT NULL,
  `hoc_phi_tham_khao` DECIMAL(12,0) NULL DEFAULT NULL,
  `mo_ta` TEXT NULL DEFAULT NULL,
  `trang_thai` ENUM('DANG_SU_DUNG','NGUNG_SU_DUNG') NOT NULL DEFAULT 'DANG_SU_DUNG',
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_khoa_hoc_1` UNIQUE (`ma_khoa_hoc`),
  CONSTRAINT `ck_khoa_hoc_1` CHECK (so_buoi_du_kien > 0),
  CONSTRAINT `ck_khoa_hoc_2` CHECK (hoc_phi_tham_khao IS NULL OR hoc_phi_tham_khao >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Danh má»¥c phÃ²ng vÃ  sá»©c chá»©a.
CREATE TABLE `phong_hoc` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_phong` VARCHAR(30) NOT NULL,
  `ten_phong` VARCHAR(100) NOT NULL,
  `suc_chua` SMALLINT UNSIGNED NOT NULL,
  `vi_tri` VARCHAR(150) NULL DEFAULT NULL,
  `trang_thai` ENUM('SAN_SANG','TAM_NGUNG') NOT NULL DEFAULT 'SAN_SANG',
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_phong_hoc_1` UNIQUE (`ma_phong`),
  CONSTRAINT `ck_phong_hoc_1` CHECK (suc_chua > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DÃ¹ng chung cho lá»›p chÃ­nh vÃ  phá»¥ Ä‘áº¡o cÃ³ liÃªn káº¿t lá»›p chÃ­nh.
CREATE TABLE `lop_hoc` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_lop` VARCHAR(30) NOT NULL,
  `ten_lop` VARCHAR(150) NOT NULL,
  `khoa_hoc_id` BIGINT UNSIGNED NOT NULL,
  `loai_lop` ENUM('CHINH','PHU_DAO') NOT NULL,
  `lop_chinh_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `si_so_toi_da` SMALLINT UNSIGNED NOT NULL,
  `si_so_toi_thieu` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `gv_tong_hop_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `trang_thai` ENUM('CHUAN_BI','DANG_HOC','KET_THUC','DA_HUY') NOT NULL DEFAULT 'CHUAN_BI',
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_lop_hoc_1` UNIQUE (`ma_lop`),
  CONSTRAINT `ck_lop_hoc_1` CHECK (si_so_toi_da > 0),
  CONSTRAINT `ck_lop_hoc_2` CHECK (si_so_toi_thieu IS NULL OR (si_so_toi_thieu > 0 AND si_so_toi_thieu <= si_so_toi_da)),
  CONSTRAINT `ck_lop_hoc_3` CHECK ((loai_lop='CHINH' AND lop_chinh_id IS NULL) OR (loai_lop='PHU_DAO' AND lop_chinh_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Báº£ng ná»‘i giÃ¡o viÃªnâ€“lá»›p, lÆ°u ná»™i dung vÃ  hiá»‡u lá»±c phÃ¢n cÃ´ng.
CREATE TABLE `phan_cong_giang_day` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `giao_vien_id` BIGINT UNSIGNED NOT NULL,
  `noi_dung_phu_trach` VARCHAR(150) NULL DEFAULT NULL,
  `tu_ngay` DATE NOT NULL,
  `den_ngay` DATE NULL DEFAULT NULL,
  `nguoi_phan_cong_id` BIGINT UNSIGNED NOT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_phan_cong_giang_day_1` UNIQUE (`id`,`lop_hoc_id`),
  CONSTRAINT `uq_phan_cong_giang_day_2` UNIQUE (`lop_hoc_id`,`giao_vien_id`,`tu_ngay`),
  CONSTRAINT `ck_phan_cong_giang_day_1` CHECK (den_ngay IS NULL OR den_ngay > tu_ngay)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tá»«ng láº§n há»c thá»±c táº¿, bao gá»“m buá»•i bÃ¹.
CREATE TABLE `buoi_hoc` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `phan_cong_id` BIGINT UNSIGNED NOT NULL,
  `phong_hoc_id` BIGINT UNSIGNED NOT NULL,
  `bat_dau_luc` DATETIME NOT NULL,
  `ket_thuc_luc` DATETIME NOT NULL,
  `noi_dung` VARCHAR(255) NULL DEFAULT NULL,
  `trang_thai` ENUM('DA_LEN_LICH','HOAN_TAT','DA_HUY') NOT NULL DEFAULT 'DA_LEN_LICH',
  `buoi_goc_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `ly_do_huy` VARCHAR(255) NULL DEFAULT NULL,
  `chot_diem_danh_luc` DATETIME NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_buoi_hoc_1` UNIQUE (`id`,`lop_hoc_id`),
  CONSTRAINT `ck_buoi_hoc_1` CHECK (bat_dau_luc < ket_thuc_luc),
  CONSTRAINT `ck_buoi_hoc_2` CHECK (chot_diem_danh_luc IS NULL OR trang_thai='HOAN_TAT')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Má»™t liÃªn káº¿t duy nháº¥t giá»¯a há»c sinh vÃ  lá»›p, dÃ¹ng lÃ m gá»‘c cho lá»‹ch sá»­ há»c táº­p.
CREATE TABLE `dang_ky_lop` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hoc_sinh_id` BIGINT UNSIGNED NOT NULL,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `nguoi_xep_lop_id` BIGINT UNSIGNED NOT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_dang_ky_lop_1` UNIQUE (`hoc_sinh_id`,`lop_hoc_id`),
  CONSTRAINT `uq_dang_ky_lop_2` UNIQUE (`id`,`lop_hoc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CÃ¡c khoáº£ng ngÃ y tham gia cá»§a má»™t Ä‘Äƒng kÃ½; giá»¯ Ä‘Æ°á»£c lá»‹ch sá»­ vÃ  khoáº£ng nghá»‰.
CREATE TABLE `hieu_luc_dang_ky` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dang_ky_id` BIGINT UNSIGNED NOT NULL,
  `tu_ngay` DATE NOT NULL,
  `den_ngay` DATE NULL DEFAULT NULL,
  `ly_do_ket_thuc` ENUM('CHUYEN_LOP','NGUNG_HOC','KET_THUC_LOP','HUY_DANG_KY') NULL DEFAULT NULL,
  `yeu_cau_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_hieu_luc_dang_ky_1` UNIQUE (`dang_ky_id`,`tu_ngay`),
  CONSTRAINT `ck_hieu_luc_dang_ky_1` CHECK (den_ngay IS NULL OR den_ngay >= tu_ngay),
  CONSTRAINT `ck_hieu_luc_dang_ky_2` CHECK ((den_ngay IS NULL AND ly_do_ket_thuc IS NULL) OR (den_ngay IS NOT NULL AND ly_do_ket_thuc IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Káº¿t quáº£ cá»§a má»™t Ä‘Äƒng kÃ½ táº¡i má»™t buá»•i há»c, khÃ´ng ghi Ä‘Ã¨ lá»‹ch sá»­ theo lá»›p hiá»‡n táº¡i.
CREATE TABLE `diem_danh` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `buoi_hoc_id` BIGINT UNSIGNED NOT NULL,
  `dang_ky_id` BIGINT UNSIGNED NOT NULL,
  `trang_thai` ENUM('CO_MAT','DI_MUON','NGHI_CO_PHEP','NGHI_KHONG_PHEP') NOT NULL,
  `ghi_chu` VARCHAR(255) NULL DEFAULT NULL,
  `nguoi_ghi_id` BIGINT UNSIGNED NOT NULL,
  `ghi_luc` DATETIME NOT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_diem_danh_1` UNIQUE (`buoi_hoc_id`,`dang_ky_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tráº¡ng thÃ¡i chung cá»§a báº£ng Ä‘iá»ƒm cuá»‘i má»™t lá»›p.
CREATE TABLE `bang_diem` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `trang_thai` ENUM('NHAP','DA_CONG_BO','DANG_SUA') NOT NULL DEFAULT 'NHAP',
  `cong_bo_luc` DATETIME NULL DEFAULT NULL,
  `nguoi_cong_bo_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_bang_diem_1` UNIQUE (`lop_hoc_id`),
  CONSTRAINT `uq_bang_diem_2` UNIQUE (`id`,`lop_hoc_id`),
  CONSTRAINT `ck_bang_diem_1` CHECK (trang_thai <> 'DA_CONG_BO' OR (cong_bo_luc IS NOT NULL AND nguoi_cong_bo_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Má»™t káº¿t quáº£ cuá»‘i lá»›p cho má»—i Ä‘Äƒng kÃ½ há»c sinhâ€“lá»›p.
CREATE TABLE `ket_qua_hoc_tap` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bang_diem_id` BIGINT UNSIGNED NOT NULL,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `dang_ky_id` BIGINT UNSIGNED NOT NULL,
  `nghe` DECIMAL(3,1) NULL DEFAULT NULL,
  `noi` DECIMAL(3,1) NULL DEFAULT NULL,
  `doc` DECIMAL(3,1) NULL DEFAULT NULL,
  `viet` DECIMAL(3,1) NULL DEFAULT NULL,
  `nhan_xet` TEXT NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_ket_qua_hoc_tap_1` UNIQUE (`dang_ky_id`),
  CONSTRAINT `ck_ket_qua_hoc_tap_1` CHECK (nghe IS NULL OR nghe BETWEEN 1.0 AND 9.0),
  CONSTRAINT `ck_ket_qua_hoc_tap_2` CHECK (noi IS NULL OR noi BETWEEN 1.0 AND 9.0),
  CONSTRAINT `ck_ket_qua_hoc_tap_3` CHECK (doc IS NULL OR doc BETWEEN 1.0 AND 9.0),
  CONSTRAINT `ck_ket_qua_hoc_tap_4` CHECK (viet IS NULL OR viet BETWEEN 1.0 AND 9.0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Há»c liá»‡u cá»§a má»™t buá»•i: tá»‡p tÃ i liá»‡u hoáº·c liÃªn káº¿t video.
CREATE TABLE `bai_giang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `buoi_hoc_id` BIGINT UNSIGNED NOT NULL,
  `nguoi_dang_id` BIGINT UNSIGNED NOT NULL,
  `tieu_de` VARCHAR(200) NOT NULL,
  `mo_ta` TEXT NULL DEFAULT NULL,
  `duong_dan_tep` VARCHAR(500) NULL DEFAULT NULL,
  `ten_tep_goc` VARCHAR(255) NULL DEFAULT NULL,
  `lien_ket_video` VARCHAR(2048) NULL DEFAULT NULL,
  `dang_luc` DATETIME NOT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `ck_bai_giang_1` CHECK (NULLIF(TRIM(duong_dan_tep),'') IS NOT NULL OR NULLIF(TRIM(lien_ket_video),'') IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- BÃ i Ä‘Æ°á»£c giao bá»Ÿi giÃ¡o viÃªn trong má»™t lá»›p.
CREATE TABLE `bai_tap` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `phan_cong_id` BIGINT UNSIGNED NOT NULL,
  `tieu_de` VARCHAR(200) NOT NULL,
  `noi_dung` TEXT NOT NULL,
  `duong_dan_tep` VARCHAR(500) NULL DEFAULT NULL,
  `giao_luc` DATETIME NOT NULL,
  `han_nop_luc` DATETIME NOT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_bai_tap_1` UNIQUE (`id`,`lop_hoc_id`),
  CONSTRAINT `ck_bai_tap_1` CHECK (han_nop_luc > giao_luc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- BÃ i lÃ m hiá»‡n táº¡i cá»§a há»c sinh cho má»™t bÃ i táº­p.
CREATE TABLE `bai_nop` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lop_hoc_id` BIGINT UNSIGNED NOT NULL,
  `bai_tap_id` BIGINT UNSIGNED NOT NULL,
  `dang_ky_id` BIGINT UNSIGNED NOT NULL,
  `duong_dan_tep` VARCHAR(500) NOT NULL,
  `ten_tep_goc` VARCHAR(255) NOT NULL,
  `nop_luc` DATETIME NOT NULL,
  `nhan_xet` TEXT NULL DEFAULT NULL,
  `diem_bai_tap` DECIMAL(5,2) NULL DEFAULT NULL,
  `cham_luc` DATETIME NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_bai_nop_1` UNIQUE (`bai_tap_id`,`dang_ky_id`),
  CONSTRAINT `ck_bai_nop_1` CHECK (diem_bai_tap IS NULL OR diem_bai_tap BETWEEN 0 AND 10),
  CONSTRAINT `ck_bai_nop_2` CHECK (diem_bai_tap IS NULL OR cham_luc IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Theo dÃµi cáº¥p tÃ i khoáº£n, sá»­a há»“ sÆ¡, thay Ä‘á»•i Ä‘Äƒng kÃ½ vÃ  má»Ÿ láº¡i dá»¯ liá»‡u.
CREATE TABLE `yeu_cau` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `loai` ENUM('CAP_TAI_KHOAN','SUA_HO_SO','DANG_KY_LOP','CHUYEN_LOP','NGUNG_HOC','MO_DIEM_DANH','MO_BANG_DIEM','DOI_LICH_DAY') NOT NULL,
  `nguoi_gui_id` BIGINT UNSIGNED NOT NULL,
  `hoc_sinh_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `giao_vien_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `dang_ky_cu_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `lop_dich_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `buoi_hoc_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `bang_diem_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `noi_dung` JSON NOT NULL,
  `trang_thai` ENUM('CHO_XU_LY','DA_DUYET','TU_CHOI') NOT NULL DEFAULT 'CHO_XU_LY',
  `nguoi_xu_ly_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `xu_ly_luc` DATETIME NULL DEFAULT NULL,
  `phan_hoi` VARCHAR(500) NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `ck_yeu_cau_1` CHECK ((trang_thai='CHO_XU_LY' AND nguoi_xu_ly_id IS NULL AND xu_ly_luc IS NULL) OR (trang_thai IN ('DA_DUYET','TU_CHOI') AND nguoi_xu_ly_id IS NOT NULL AND xu_ly_luc IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quyá»n sá»­a táº¡m thá»i Ä‘Æ°á»£c cáº¥p tá»« má»™t yÃªu cáº§u Ä‘Ã£ duyá»‡t.
CREATE TABLE `dot_mo_lai` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `yeu_cau_id` BIGINT UNSIGNED NOT NULL,
  `buoi_hoc_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `bang_diem_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `nguoi_duoc_sua_id` BIGINT UNSIGNED NOT NULL,
  `mo_luc` DATETIME NOT NULL,
  `het_han_luc` DATETIME GENERATED ALWAYS AS (DATE_ADD(mo_luc, INTERVAL 24 HOUR)) STORED,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `uq_dot_mo_lai_1` UNIQUE (`yeu_cau_id`),
  CONSTRAINT `ck_dot_mo_lai_1` CHECK ((buoi_hoc_id IS NOT NULL AND bang_diem_id IS NULL) OR (buoi_hoc_id IS NULL AND bang_diem_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nháº­t kÃ½ cÃ¡c thao tÃ¡c quan trá»ng, phá»¥c vá»¥ tra cá»©u á»Ÿ lÆ°á»£t hoÃ n thiá»‡n.
CREATE TABLE `nhat_ky_thay_doi` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_thuc_hien_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `hanh_dong` VARCHAR(80) NOT NULL,
  `bang_doi_tuong` VARCHAR(80) NOT NULL,
  `doi_tuong_id` BIGINT UNSIGNED NOT NULL,
  `du_lieu_truoc` JSON NULL DEFAULT NULL,
  `du_lieu_sau` JSON NULL DEFAULT NULL,
  `ly_do` VARCHAR(500) NULL DEFAULT NULL,
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ThÃ´ng tin tá»‡p sao lÆ°u, khÃ´ng chá»©a trá»±c tiáº¿p toÃ n bá»™ dá»¯ liá»‡u sao lÆ°u.
CREATE TABLE `ban_sao_luu` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_tao_id` BIGINT UNSIGNED NOT NULL,
  `duong_dan_tep` VARCHAR(500) NOT NULL,
  `ghi_chu` VARCHAR(500) NULL DEFAULT NULL,
  `kich_thuoc_byte` BIGINT UNSIGNED NOT NULL,
  `trang_thai` ENUM('DANG_TAO','THANH_CONG','THAT_BAI') NOT NULL DEFAULT 'DANG_TAO',
  `tao_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cap_nhat_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `tai_khoan` ADD CONSTRAINT `fk_01_tai_khoan` FOREIGN KEY (`hoc_sinh_id`) REFERENCES `hoc_sinh` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `tai_khoan` ADD CONSTRAINT `fk_02_tai_khoan` FOREIGN KEY (`giao_vien_id`) REFERENCES `giao_vien` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `lop_hoc` ADD CONSTRAINT `fk_03_lop_hoc` FOREIGN KEY (`khoa_hoc_id`) REFERENCES `khoa_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `lop_hoc` ADD CONSTRAINT `fk_04_lop_hoc` FOREIGN KEY (`lop_chinh_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `lop_hoc` ADD CONSTRAINT `fk_05_lop_hoc` FOREIGN KEY (`gv_tong_hop_id`) REFERENCES `giao_vien` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `phan_cong_giang_day` ADD CONSTRAINT `fk_06_phan_cong_giang_day` FOREIGN KEY (`lop_hoc_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `phan_cong_giang_day` ADD CONSTRAINT `fk_07_phan_cong_giang_day` FOREIGN KEY (`giao_vien_id`) REFERENCES `giao_vien` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `phan_cong_giang_day` ADD CONSTRAINT `fk_08_phan_cong_giang_day` FOREIGN KEY (`nguoi_phan_cong_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `buoi_hoc` ADD CONSTRAINT `fk_09_buoi_hoc` FOREIGN KEY (`lop_hoc_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `buoi_hoc` ADD CONSTRAINT `fk_10_buoi_hoc` FOREIGN KEY (`phan_cong_id`,`lop_hoc_id`) REFERENCES `phan_cong_giang_day` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `buoi_hoc` ADD CONSTRAINT `fk_11_buoi_hoc` FOREIGN KEY (`phong_hoc_id`) REFERENCES `phong_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `buoi_hoc` ADD CONSTRAINT `fk_12_buoi_hoc` FOREIGN KEY (`buoi_goc_id`) REFERENCES `buoi_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dang_ky_lop` ADD CONSTRAINT `fk_13_dang_ky_lop` FOREIGN KEY (`hoc_sinh_id`) REFERENCES `hoc_sinh` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dang_ky_lop` ADD CONSTRAINT `fk_14_dang_ky_lop` FOREIGN KEY (`lop_hoc_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dang_ky_lop` ADD CONSTRAINT `fk_15_dang_ky_lop` FOREIGN KEY (`nguoi_xep_lop_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `hieu_luc_dang_ky` ADD CONSTRAINT `fk_16_hieu_luc_dang_ky` FOREIGN KEY (`dang_ky_id`) REFERENCES `dang_ky_lop` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `hieu_luc_dang_ky` ADD CONSTRAINT `fk_17_hieu_luc_dang_ky` FOREIGN KEY (`yeu_cau_id`) REFERENCES `yeu_cau` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `diem_danh` ADD CONSTRAINT `fk_18_diem_danh` FOREIGN KEY (`buoi_hoc_id`,`lop_hoc_id`) REFERENCES `buoi_hoc` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `diem_danh` ADD CONSTRAINT `fk_19_diem_danh` FOREIGN KEY (`dang_ky_id`,`lop_hoc_id`) REFERENCES `dang_ky_lop` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `diem_danh` ADD CONSTRAINT `fk_20_diem_danh` FOREIGN KEY (`nguoi_ghi_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bang_diem` ADD CONSTRAINT `fk_21_bang_diem` FOREIGN KEY (`lop_hoc_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bang_diem` ADD CONSTRAINT `fk_22_bang_diem` FOREIGN KEY (`nguoi_cong_bo_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `ket_qua_hoc_tap` ADD CONSTRAINT `fk_23_ket_qua_hoc_tap` FOREIGN KEY (`bang_diem_id`,`lop_hoc_id`) REFERENCES `bang_diem` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `ket_qua_hoc_tap` ADD CONSTRAINT `fk_24_ket_qua_hoc_tap` FOREIGN KEY (`dang_ky_id`,`lop_hoc_id`) REFERENCES `dang_ky_lop` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bai_giang` ADD CONSTRAINT `fk_25_bai_giang` FOREIGN KEY (`buoi_hoc_id`) REFERENCES `buoi_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bai_giang` ADD CONSTRAINT `fk_26_bai_giang` FOREIGN KEY (`nguoi_dang_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bai_tap` ADD CONSTRAINT `fk_27_bai_tap` FOREIGN KEY (`lop_hoc_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bai_tap` ADD CONSTRAINT `fk_28_bai_tap` FOREIGN KEY (`phan_cong_id`,`lop_hoc_id`) REFERENCES `phan_cong_giang_day` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bai_nop` ADD CONSTRAINT `fk_29_bai_nop` FOREIGN KEY (`bai_tap_id`,`lop_hoc_id`) REFERENCES `bai_tap` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `bai_nop` ADD CONSTRAINT `fk_30_bai_nop` FOREIGN KEY (`dang_ky_id`,`lop_hoc_id`) REFERENCES `dang_ky_lop` (`id`,`lop_hoc_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_31_yeu_cau` FOREIGN KEY (`nguoi_gui_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_32_yeu_cau` FOREIGN KEY (`hoc_sinh_id`) REFERENCES `hoc_sinh` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_33_yeu_cau` FOREIGN KEY (`giao_vien_id`) REFERENCES `giao_vien` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_34_yeu_cau` FOREIGN KEY (`dang_ky_cu_id`) REFERENCES `dang_ky_lop` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_35_yeu_cau` FOREIGN KEY (`lop_dich_id`) REFERENCES `lop_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_36_yeu_cau` FOREIGN KEY (`buoi_hoc_id`) REFERENCES `buoi_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_37_yeu_cau` FOREIGN KEY (`bang_diem_id`) REFERENCES `bang_diem` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `yeu_cau` ADD CONSTRAINT `fk_38_yeu_cau` FOREIGN KEY (`nguoi_xu_ly_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dot_mo_lai` ADD CONSTRAINT `fk_39_dot_mo_lai` FOREIGN KEY (`yeu_cau_id`) REFERENCES `yeu_cau` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dot_mo_lai` ADD CONSTRAINT `fk_40_dot_mo_lai` FOREIGN KEY (`buoi_hoc_id`) REFERENCES `buoi_hoc` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dot_mo_lai` ADD CONSTRAINT `fk_41_dot_mo_lai` FOREIGN KEY (`bang_diem_id`) REFERENCES `bang_diem` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `dot_mo_lai` ADD CONSTRAINT `fk_42_dot_mo_lai` FOREIGN KEY (`nguoi_duoc_sua_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `nhat_ky_thay_doi` ADD CONSTRAINT `fk_43_nhat_ky_thay_doi` FOREIGN KEY (`nguoi_thuc_hien_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `ban_sao_luu` ADD CONSTRAINT `fk_44_ban_sao_luu` FOREIGN KEY (`nguoi_tao_id`) REFERENCES `tai_khoan` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

CREATE VIEW v_dang_ky_dang_hieu_luc AS
SELECT d.id AS dang_ky_id,d.hoc_sinh_id,d.lop_hoc_id,h.id AS hieu_luc_id,h.tu_ngay,h.den_ngay
FROM dang_ky_lop d JOIN hieu_luc_dang_ky h ON h.dang_ky_id=d.id
WHERE h.tu_ngay <= DATE(CONVERT_TZ(UTC_TIMESTAMP(),'+00:00','+07:00'))
AND (h.den_ngay IS NULL OR DATE(CONVERT_TZ(UTC_TIMESTAMP(),'+00:00','+07:00')) < h.den_ngay);
CREATE VIEW v_chuyen_can AS
SELECT d.id AS dang_ky_id,d.hoc_sinh_id,d.lop_hoc_id,
COUNT(b.id) AS so_buoi_phai_hoc,
SUM(CASE WHEN dd.trang_thai='CO_MAT' THEN 1 ELSE 0 END) AS co_mat,
SUM(CASE WHEN dd.trang_thai='DI_MUON' THEN 1 ELSE 0 END) AS di_muon,
SUM(CASE WHEN dd.trang_thai='NGHI_CO_PHEP' THEN 1 ELSE 0 END) AS nghi_co_phep,
SUM(CASE WHEN dd.trang_thai='NGHI_KHONG_PHEP' THEN 1 ELSE 0 END) AS nghi_khong_phep,
ROUND(100.0*SUM(CASE WHEN dd.trang_thai IN ('CO_MAT','DI_MUON') THEN 1 ELSE 0 END)/NULLIF(COUNT(b.id),0),2) AS ty_le_chuyen_can
FROM dang_ky_lop d
LEFT JOIN buoi_hoc b ON b.lop_hoc_id=d.lop_hoc_id AND b.trang_thai='HOAN_TAT' AND b.chot_diem_danh_luc IS NOT NULL
AND EXISTS(SELECT 1 FROM hieu_luc_dang_ky h WHERE h.dang_ky_id=d.id AND h.tu_ngay<=DATE(b.bat_dau_luc) AND (h.den_ngay IS NULL OR DATE(b.bat_dau_luc)<h.den_ngay))
LEFT JOIN diem_danh dd ON dd.buoi_hoc_id=b.id AND dd.dang_ky_id=d.id
GROUP BY d.id,d.hoc_sinh_id,d.lop_hoc_id;
CREATE VIEW v_diem_da_cong_bo AS
SELECT k.id,k.dang_ky_id,d.hoc_sinh_id,k.lop_hoc_id,k.nghe,k.noi,k.doc,k.viet,
ROUND((k.nghe+k.noi+k.doc+k.viet)/4,2) AS trung_binh,k.nhan_xet,b.cong_bo_luc
FROM ket_qua_hoc_tap k JOIN bang_diem b ON b.id=k.bang_diem_id
JOIN dang_ky_lop d ON d.id=k.dang_ky_id
WHERE b.trang_thai='DA_CONG_BO';
CREATE VIEW v_dot_mo_lai_con_han AS
SELECT m.* FROM dot_mo_lai m JOIN yeu_cau y ON y.id=m.yeu_cau_id
WHERE y.trang_thai='DA_DUYET'
AND CONVERT_TZ(UTC_TIMESTAMP(),'+00:00','+07:00') >= m.mo_luc
AND CONVERT_TZ(UTC_TIMESTAMP(),'+00:00','+07:00') < m.het_han_luc;
