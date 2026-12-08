-- =====================================================================
--  Song Ka Edu – Quản lý học sinh và giáo viên
--  Cơ sở dữ liệu MySQL / MariaDB (XAMPP)
--  Import: phpMyAdmin > Import tệp này, hoặc
--          mysql -uroot < database/schema.sql
--  Sau đó import database/seed.sql để có dữ liệu mẫu.
-- =====================================================================

DROP DATABASE IF EXISTS songka_edu;
CREATE DATABASE songka_edu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE songka_edu;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ---------------------------------------------------------------------
-- 1. HỒ SƠ
-- ---------------------------------------------------------------------

-- BM01 Hồ sơ học sinh
CREATE TABLE hoc_sinh (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma              VARCHAR(20)  NOT NULL UNIQUE,            -- HS-0412
  ho_ten          VARCHAR(100) NOT NULL,
  ngay_sinh       DATE         NULL,
  dien_thoai      VARCHAR(20)  NOT NULL,
  email           VARCHAR(120) NULL,
  nguoi_lien_he   VARCHAR(100) NULL,                       -- "Mẹ", "Bố"... (học sinh nhỏ tuổi)
  sdt_lien_he     VARCHAR(20)  NULL,
  trang_thai      ENUM('dang_hoc','ngung_hoc','bao_luu') NOT NULL DEFAULT 'dang_hoc',
  ghi_chu         VARCHAR(255) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_hs_ten CHECK (ho_ten <> ''),
  CONSTRAINT chk_hs_dt  CHECK (dien_thoai <> ''),
  INDEX idx_hs_ten (ho_ten),
  INDEX idx_hs_dt (dien_thoai)                             -- đối chiếu hồ sơ nghi trùng
) ENGINE=InnoDB;

-- BM02 Hồ sơ giáo viên
CREATE TABLE giao_vien (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma              VARCHAR(20)  NOT NULL UNIQUE,            -- GV-007
  ho_ten          VARCHAR(100) NOT NULL,
  dien_thoai      VARCHAR(20)  NOT NULL,
  email           VARCHAR(120) NULL,
  chuyen_mon      VARCHAR(150) NULL,
  trang_thai      ENUM('dang_day','tam_nghi','nghi_viec') NOT NULL DEFAULT 'dang_day',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_gv_ten CHECK (ho_ten <> ''),
  CONSTRAINT chk_gv_dt  CHECK (dien_thoai <> '')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. TÀI KHOẢN & PHÂN QUYỀN
--    Mỗi tài khoản có đúng 1 vai trò. Giáo viên/học sinh phải gắn hồ sơ.
-- ---------------------------------------------------------------------
CREATE TABLE tai_khoan (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten_dang_nhap     VARCHAR(50)  NOT NULL UNIQUE,
  mat_khau          VARCHAR(255) NOT NULL,                  -- password_hash()
  ho_ten            VARCHAR(100) NOT NULL,
  vai_tro           ENUM('admin','giaovien','hocsinh') NOT NULL,
  hoc_sinh_id       INT UNSIGNED NULL UNIQUE,
  giao_vien_id      INT UNSIGNED NULL UNIQUE,
  trang_thai        ENUM('hoat_dong','bi_khoa') NOT NULL DEFAULT 'hoat_dong',
  so_lan_sai        TINYINT UNSIGNED NOT NULL DEFAULT 0,    -- chống dò mật khẩu
  tam_khoa_den      DATETIME NULL,
  dang_nhap_cuoi    DATETIME NULL,
  phien_ban_quyen   INT UNSIGNED NOT NULL DEFAULT 1,        -- tăng khi khóa/đổi vai trò -> phiên cũ bị đăng xuất
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (hoc_sinh_id)  REFERENCES hoc_sinh(id)  ON DELETE RESTRICT,
  FOREIGN KEY (giao_vien_id) REFERENCES giao_vien(id) ON DELETE RESTRICT,
  CONSTRAINT chk_tk_ho_so CHECK (
       (vai_tro = 'admin'    AND hoc_sinh_id IS NULL     AND giao_vien_id IS NULL)
    OR (vai_tro = 'giaovien' AND giao_vien_id IS NOT NULL AND hoc_sinh_id IS NULL)
    OR (vai_tro = 'hocsinh'  AND hoc_sinh_id IS NOT NULL  AND giao_vien_id IS NULL)
  )
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. DANH MỤC: KHÓA HỌC, PHÒNG HỌC
-- ---------------------------------------------------------------------
CREATE TABLE khoa_hoc (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma          VARCHAR(20)  NOT NULL UNIQUE,                -- KH-01
  ten         VARCHAR(120) NOT NULL,
  trinh_do    VARCHAR(50)  NULL,                           -- "5.0 – 5.5"
  so_buoi     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  hoc_phi     DECIMAL(12,0) NOT NULL DEFAULT 0,
  mo_ta       TEXT NULL,
  trang_thai  ENUM('dang_mo','tam_ngung') NOT NULL DEFAULT 'dang_mo',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE phong_hoc (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten         VARCHAR(30) NOT NULL UNIQUE,                 -- P.201
  suc_chua    SMALLINT UNSIGNED NOT NULL,
  trang_thai  ENUM('san_sang','bao_tri') NOT NULL DEFAULT 'san_sang',
  CONSTRAINT chk_phong_sc CHECK (suc_chua > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. LỚP HỌC (chính khóa + phụ đạo)
--    Lớp phụ đạo: loai='phu_dao', lop_chinh_id trỏ về lớp chính khóa.
--    Trạng thái "Chưa đủ sĩ số" là giá trị suy ra (sĩ số < tối thiểu), không lưu.
-- ---------------------------------------------------------------------
CREATE TABLE lop_hoc (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma              VARCHAR(20)  NOT NULL UNIQUE,            -- L-101
  ten             VARCHAR(120) NOT NULL,
  loai            ENUM('chinh_khoa','phu_dao') NOT NULL DEFAULT 'chinh_khoa',
  khoa_hoc_id     INT UNSIGNED NOT NULL,
  lop_chinh_id    INT UNSIGNED NULL,
  giao_vien_id    INT UNSIGNED NULL,                       -- giáo viên phụ trách (phân công)
  si_so_toi_thieu SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  si_so_toi_da    SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  ngay_bat_dau    DATE NULL,
  ngay_ket_thuc   DATE NULL,
  trang_thai      ENUM('cho_lich','dang_hoc','ket_thuc','da_huy') NOT NULL DEFAULT 'cho_lich',
  ly_do_huy       VARCHAR(255) NULL,
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (khoa_hoc_id)  REFERENCES khoa_hoc(id),
  FOREIGN KEY (lop_chinh_id) REFERENCES lop_hoc(id),
  FOREIGN KEY (giao_vien_id) REFERENCES giao_vien(id),
  FOREIGN KEY (created_by)   REFERENCES tai_khoan(id) ON DELETE SET NULL,
  CONSTRAINT chk_lop_si_so CHECK (si_so_toi_thieu <= si_so_toi_da AND si_so_toi_da > 0),
  CONSTRAINT chk_lop_ngay  CHECK (ngay_ket_thuc IS NULL OR ngay_bat_dau IS NULL OR ngay_bat_dau <= ngay_ket_thuc),
  CONSTRAINT chk_lop_loai  CHECK ((loai = 'chinh_khoa' AND lop_chinh_id IS NULL) OR (loai = 'phu_dao' AND lop_chinh_id IS NOT NULL)),
  INDEX idx_lop_gv (giao_vien_id, trang_thai)
) ENGINE=InnoDB;

-- BM03 Đăng ký (học sinh trong lớp) – có hiệu lực theo ngày, giữ lịch sử
--    Chuyển lớp = kết thúc đăng ký cũ (trang_thai='da_chuyen', ngay_ket_thuc)
--    + tạo đăng ký mới, trong cùng một giao dịch.
CREATE TABLE dang_ky (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hoc_sinh_id     INT UNSIGNED NOT NULL,
  lop_hoc_id      INT UNSIGNED NOT NULL,
  ngay_hieu_luc   DATE NOT NULL,
  ngay_ket_thuc   DATE NULL,                               -- NULL = còn hiệu lực
  trang_thai      ENUM('hieu_luc','da_chuyen','ngung_hoc','ket_thuc','da_huy') NOT NULL DEFAULT 'hieu_luc',
  chuyen_tu_id    INT UNSIGNED NULL,                       -- đăng ký cũ nếu đến từ chuyển lớp
  ghi_chu         VARCHAR(255) NULL,
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- chỉ một đăng ký đang hiệu lực cho mỗi cặp học sinh – lớp
  khoa_hieu_luc   TINYINT AS (IF(trang_thai = 'hieu_luc', 1, NULL)) PERSISTENT,
  FOREIGN KEY (hoc_sinh_id)  REFERENCES hoc_sinh(id),
  FOREIGN KEY (lop_hoc_id)   REFERENCES lop_hoc(id),
  FOREIGN KEY (chuyen_tu_id) REFERENCES dang_ky(id),
  FOREIGN KEY (created_by)   REFERENCES tai_khoan(id) ON DELETE SET NULL,
  CONSTRAINT chk_dk_ngay CHECK (ngay_ket_thuc IS NULL OR ngay_hieu_luc <= ngay_ket_thuc),
  UNIQUE KEY uq_dk_hieu_luc (hoc_sinh_id, lop_hoc_id, khoa_hieu_luc),
  INDEX idx_dk_lop (lop_hoc_id, trang_thai)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. LỊCH HỌC (BM04) – mỗi dòng là một buổi học cụ thể
--    giao_vien_id trên buổi cho phép dạy thay mà không đổi phân công lớp.
--    Kiểm tra trùng phòng / giáo viên / học sinh được thực hiện ở tầng PHP
--    (khoảng thời gian chồng lấn: a.bat_dau < b.ket_thuc AND b.bat_dau < a.ket_thuc).
-- ---------------------------------------------------------------------
CREATE TABLE buoi_hoc (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lop_hoc_id        INT UNSIGNED NOT NULL,
  giao_vien_id      INT UNSIGNED NOT NULL,
  phong_hoc_id      INT UNSIGNED NOT NULL,
  ngay              DATE NOT NULL,
  gio_bat_dau       TIME NOT NULL,
  gio_ket_thuc      TIME NOT NULL,
  noi_dung          VARCHAR(255) NULL,                     -- chủ đề buổi học
  trang_thai        ENUM('da_len_lich','hoan_tat','da_huy') NOT NULL DEFAULT 'da_len_lich',
  diem_danh_chot    TINYINT(1) NOT NULL DEFAULT 0,          -- buổi chưa chốt không tính báo cáo
  chot_luc          DATETIME NULL,
  ly_do_doi         VARCHAR(255) NULL,
  created_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (lop_hoc_id)   REFERENCES lop_hoc(id),
  FOREIGN KEY (giao_vien_id) REFERENCES giao_vien(id),
  FOREIGN KEY (phong_hoc_id) REFERENCES phong_hoc(id),
  FOREIGN KEY (created_by)   REFERENCES tai_khoan(id) ON DELETE SET NULL,
  CONSTRAINT chk_buoi_gio CHECK (gio_bat_dau < gio_ket_thuc),
  INDEX idx_buoi_phong (phong_hoc_id, ngay),
  INDEX idx_buoi_gv (giao_vien_id, ngay),
  INDEX idx_buoi_lop (lop_hoc_id, ngay)
) ENGINE=InnoDB;

-- BM05 Điểm danh – một dòng cho mỗi đăng ký hợp lệ của buổi
CREATE TABLE diem_danh (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buoi_hoc_id   INT UNSIGNED NOT NULL,
  dang_ky_id    INT UNSIGNED NOT NULL,
  trang_thai    ENUM('co_mat','di_muon','vang_co_phep','vang_khong_phep') NOT NULL,
  ghi_chu       VARCHAR(255) NULL,
  nguoi_ghi_id  INT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (buoi_hoc_id)  REFERENCES buoi_hoc(id),
  FOREIGN KEY (dang_ky_id)   REFERENCES dang_ky(id),
  FOREIGN KEY (nguoi_ghi_id) REFERENCES tai_khoan(id) ON DELETE SET NULL,
  UNIQUE KEY uq_dd (buoi_hoc_id, dang_ky_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. KẾT QUẢ HỌC TẬP (BM06) – 4 kỹ năng, thang 1.0 – 9.0
-- ---------------------------------------------------------------------
CREATE TABLE dot_kiem_tra (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lop_hoc_id    INT UNSIGNED NOT NULL,
  ten           VARCHAR(100) NOT NULL,                     -- "Kiểm tra giữa kỳ"
  ngay          DATE NULL,
  trang_thai    ENUM('nhap','cong_bo') NOT NULL DEFAULT 'nhap',
  cong_bo_luc   DATETIME NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lop_hoc_id) REFERENCES lop_hoc(id),
  FOREIGN KEY (created_by) REFERENCES tai_khoan(id) ON DELETE SET NULL,
  UNIQUE KEY uq_dot (lop_hoc_id, ten)
) ENGINE=InnoDB;

CREATE TABLE ket_qua (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dot_kiem_tra_id INT UNSIGNED NOT NULL,
  dang_ky_id      INT UNSIGNED NOT NULL,
  nghe            DECIMAL(2,1) NULL,
  noi             DECIMAL(2,1) NULL,
  doc             DECIMAL(2,1) NULL,
  viet            DECIMAL(2,1) NULL,
  -- trung bình tính từ điểm gốc; NULL khi còn thiếu kỹ năng (bản nháp)
  trung_binh      DECIMAL(3,2) AS ((nghe + noi + doc + viet) / 4) PERSISTENT,
  nhan_xet        VARCHAR(500) NULL,
  nguoi_nhap_id   INT UNSIGNED NULL,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (dot_kiem_tra_id) REFERENCES dot_kiem_tra(id) ON DELETE CASCADE,
  FOREIGN KEY (dang_ky_id)      REFERENCES dang_ky(id),
  FOREIGN KEY (nguoi_nhap_id)   REFERENCES tai_khoan(id) ON DELETE SET NULL,
  UNIQUE KEY uq_kq (dot_kiem_tra_id, dang_ky_id),
  CONSTRAINT chk_kq_nghe CHECK (nghe IS NULL OR nghe BETWEEN 1.0 AND 9.0),
  CONSTRAINT chk_kq_noi  CHECK (noi  IS NULL OR noi  BETWEEN 1.0 AND 9.0),
  CONSTRAINT chk_kq_doc  CHECK (doc  IS NULL OR doc  BETWEEN 1.0 AND 9.0),
  CONSTRAINT chk_kq_viet CHECK (viet IS NULL OR viet BETWEEN 1.0 AND 9.0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. BÀI GIẢNG & BÀI TẬP
-- ---------------------------------------------------------------------
CREATE TABLE bai_giang (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buoi_hoc_id   INT UNSIGNED NOT NULL,
  tieu_de       VARCHAR(200) NOT NULL,
  duong_dan     VARCHAR(500) NOT NULL,                     -- link video / tài liệu
  mo_ta         TEXT NULL,
  giao_vien_id  INT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (buoi_hoc_id)  REFERENCES buoi_hoc(id),
  FOREIGN KEY (giao_vien_id) REFERENCES giao_vien(id)
) ENGINE=InnoDB;

CREATE TABLE bai_tap (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lop_hoc_id    INT UNSIGNED NOT NULL,
  buoi_hoc_id   INT UNSIGNED NULL,
  tieu_de       VARCHAR(200) NOT NULL,
  mo_ta         TEXT NULL,
  han_nop       DATETIME NOT NULL,
  giao_vien_id  INT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lop_hoc_id)   REFERENCES lop_hoc(id),
  FOREIGN KEY (buoi_hoc_id)  REFERENCES buoi_hoc(id) ON DELETE SET NULL,
  FOREIGN KEY (giao_vien_id) REFERENCES giao_vien(id)
) ENGINE=InnoDB;

CREATE TABLE bai_nop (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bai_tap_id    INT UNSIGNED NOT NULL,
  hoc_sinh_id   INT UNSIGNED NOT NULL,
  tep_luu       VARCHAR(255) NOT NULL,                     -- tên tệp đã đổi trong uploads/
  ten_tep_goc   VARCHAR(255) NOT NULL,
  kich_thuoc    INT UNSIGNED NOT NULL,
  nop_luc       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diem          DECIMAL(3,1) NULL,
  nhan_xet      VARCHAR(500) NULL,
  cham_luc      DATETIME NULL,
  FOREIGN KEY (bai_tap_id)  REFERENCES bai_tap(id) ON DELETE CASCADE,
  FOREIGN KEY (hoc_sinh_id) REFERENCES hoc_sinh(id),
  UNIQUE KEY uq_nop (bai_tap_id, hoc_sinh_id),
  CONSTRAINT chk_nop_diem CHECK (diem IS NULL OR diem BETWEEN 0 AND 10)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. ĐỀ NGHỊ (học sinh: chuyển lớp / ngừng học; giáo viên: báo nghỉ)
-- ---------------------------------------------------------------------
CREATE TABLE de_nghi (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tai_khoan_id    INT UNSIGNED NOT NULL,                   -- người gửi
  loai            ENUM('chuyen_lop','ngung_hoc','bao_nghi') NOT NULL,
  dang_ky_id      INT UNSIGNED NULL,                       -- đăng ký liên quan (chuyển lớp / ngừng học)
  lop_dich_id     INT UNSIGNED NULL,                       -- lớp muốn chuyển sang
  buoi_hoc_id     INT UNSIGNED NULL,                       -- buổi báo nghỉ
  noi_dung        VARCHAR(500) NULL,
  trang_thai      ENUM('cho_xu_ly','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_xu_ly',
  nguoi_xu_ly_id  INT UNSIGNED NULL,
  xu_ly_luc       DATETIME NULL,
  phan_hoi        VARCHAR(500) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tai_khoan_id)   REFERENCES tai_khoan(id),
  FOREIGN KEY (dang_ky_id)     REFERENCES dang_ky(id),
  FOREIGN KEY (lop_dich_id)    REFERENCES lop_hoc(id),
  FOREIGN KEY (buoi_hoc_id)    REFERENCES buoi_hoc(id),
  FOREIGN KEY (nguoi_xu_ly_id) REFERENCES tai_khoan(id) ON DELETE SET NULL,
  CONSTRAINT chk_dn_chuyen CHECK (loai <> 'chuyen_lop' OR (dang_ky_id IS NOT NULL AND lop_dich_id IS NOT NULL)),
  CONSTRAINT chk_dn_ngung  CHECK (loai <> 'ngung_hoc'  OR dang_ky_id IS NOT NULL),
  CONSTRAINT chk_dn_nghi   CHECK (loai <> 'bao_nghi'   OR buoi_hoc_id IS NOT NULL),
  INDEX idx_dn_tt (trang_thai, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. VẬN HÀNH: NHẬT KÝ, LỊCH SỬ XUẤT EXCEL
--    Ứng dụng chỉ INSERT vào nhat_ky, không có chức năng sửa/xóa.
-- ---------------------------------------------------------------------
CREATE TABLE nhat_ky (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tai_khoan_id    INT UNSIGNED NULL,
  ten_dang_nhap   VARCHAR(50) NULL,                        -- lưu kèm, phòng khi tài khoản đổi tên
  hanh_dong       VARCHAR(80) NOT NULL,                    -- "Đăng nhập", "Khóa tài khoản"...
  doi_tuong       VARCHAR(120) NULL,                       -- "hs0412", "L-104"
  chi_tiet        TEXT NULL,
  ip              VARCHAR(45) NULL,
  thoi_gian       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tai_khoan_id) REFERENCES tai_khoan(id) ON DELETE SET NULL,
  INDEX idx_nk_tg (thoi_gian),
  INDEX idx_nk_tk (tai_khoan_id, thoi_gian)
) ENGINE=InnoDB;

CREATE TABLE lich_su_xuat (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tai_khoan_id  INT UNSIGNED NULL,
  du_lieu       VARCHAR(255) NOT NULL,                     -- "Học sinh, Giáo viên"
  ten_tep       VARCHAR(255) NOT NULL,
  thoi_gian     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tai_khoan_id) REFERENCES tai_khoan(id) ON DELETE SET NULL
) ENGINE=InnoDB;
