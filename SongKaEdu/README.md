# Song Ka Edu – Quản lý học sinh và giáo viên

PHP thuần + MySQL (MariaDB của XAMPP). Giao diện theo bản mẫu `Song Ka Edu – Quản lý học sinh và giáo viên.html`.

## Chạy trên XAMPP

1. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
2. Tạo CSDL: phpMyAdmin → Import `database/schema.sql`, rồi Import `database/seed.sql`.
   Hoặc dùng dòng lệnh:
   ```
   C:\xampp\mysql\bin\mysql.exe -uroot < database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -uroot < database\seed.sql
   ```
   (Chạy lại `schema.sql` sẽ **xóa và tạo lại** CSDL `songka_edu`.)
3. Mở `http://localhost/WEB%20SONGKAEDU/` (Apache máy này đang trỏ DocumentRoot về `D:/WEB`).
   Nếu đặt thư mục ở chỗ khác, sửa `BASE_URL` trong `config/config.php`, hoặc để trống cho tự nhận.

## Tài khoản mẫu (mật khẩu chung `songka@123`)

| Tên đăng nhập | Vai trò | Ghi chú |
|---|---|---|
| admin | Quản trị viên | |
| gv_chau, gv_nam, gv_trang | Giáo viên | gv_chau dạy L-101 và L-201 |
| hs0412, hs0301, hs0420 | Học sinh | |
| hs0388 | Học sinh | đang **bị khóa** để thử chức năng khóa |

## Cấu trúc

```
config/config.php      thông số CSDL, BASE_URL, giới hạn đăng nhập
includes/bootstrap.php nạp ở đầu mọi trang (phiên, header bảo mật)
includes/db.php        PDO + hàm q(), q_all(), q_one(), q_val()
includes/auth.php      đăng nhập, khóa tạm, kiểm tra quyền mỗi yêu cầu, require_role()
includes/helpers.php   e(), url(), CSRF, flash, nhật ký, nhãn trạng thái, lưới lịch tuần
includes/layout.php    thanh bên + thanh trên, menu theo vai trò, panel/table/stats
includes/form.php      ô nhập, kiểm tra dữ liệu, thanh lọc, phân trang
includes/lop.php       nghiệp vụ lớp: đăng ký, chuyển lớp, kiểm tra trùng phòng/giáo viên/học sinh
includes/xlsx.php      bộ ghi .xlsx thuần PHP (cần extension zip, XAMPP có sẵn)
includes/backup.php    sao lưu / phục hồi CSDL thuần PHP
admin/ giaovien/ hocsinh/   trang theo vai trò
matkhau.php            đổi mật khẩu (mọi vai trò, bấm vào tên ở thanh trên)
tainop.php             tải tệp bài nộp (chỉ học sinh nộp và giáo viên phụ trách)
database/schema.sql, seed.sql
uploads/ backups/ exports/   tệp nộp bài, bản sao lưu, tệp Excel (chặn truy cập trực tiếp)
```

Mục menu nào chưa có tệp `.php` tương ứng sẽ hiện mờ; tạo tệp là mục tự bật.

## Chức năng theo vai trò

| Vai trò | Trang |
|---|---|
| Quản trị viên | Tổng quan · Hồ sơ HS/GV (đối chiếu nghi trùng) · Khóa học & phòng · Lớp học (mở lớp kèm danh sách, phân công, hủy, kết thúc) · Xếp lớp & đề nghị (thêm lẻ, chuyển lớp, duyệt) · Tài khoản · Nhật ký · Xuất Excel · Sao lưu & phục hồi |
| Giáo viên | Lịch dạy + báo nghỉ · Lập/đổi lịch (lặp theo tuần, kiểm tra trùng) · Lớp phụ đạo · Điểm danh (nháp/chốt) · Điểm 4 kỹ năng (nháp/công bố) · Bài giảng, bài tập, chấm bài |
| Học sinh | Tổng quan · Lịch học · Điểm danh & điểm · Bài giảng & nộp bài · Gửi đề nghị chuyển lớp/ngừng học |

## Sao lưu

- Tệp `.sql` do trang Sao lưu tạo có dòng nhận dạng đầu tệp; trang Phục hồi chỉ nhận đúng định dạng này.
- Trước mỗi lần phục hồi, hệ thống tự sao lưu dữ liệu hiện tại (`..._truoc_phuc_hoi.sql`); nếu phục hồi lỗi giữa chừng sẽ tự quay về bản này.
- Thư mục `uploads/` (bài nộp) không nằm trong tệp `.sql` – sao chép riêng khi sao lưu máy chủ.

## Quy tắc bảo mật đã áp dụng

- Mật khẩu `password_hash`; sai 5 lần liên tiếp → tạm khóa 15 phút.
- Đổi ID phiên khi đăng nhập; cookie HttpOnly + SameSite; hết phiên sau 60 phút không thao tác.
- Mỗi yêu cầu đọc lại tài khoản: bị khóa hoặc đổi vai trò (`phien_ban_quyen` tăng) → đăng xuất ngay.
- Mọi form POST có CSRF; truy cập sai vai trò → 403 và ghi nhật ký.
- Mọi truy vấn dùng prepared statement; mọi dữ liệu in ra qua `e()`.

## Ghi chú thiết kế CSDL

- `dang_ky` giữ lịch sử theo ngày hiệu lực; chuyển lớp = kết thúc đăng ký cũ + tạo đăng ký mới.
  Một học sinh chỉ có **một** đăng ký `hieu_luc` trong một lớp (khóa duy nhất trên cột sinh).
- `lop_hoc.loai = 'phu_dao'` cho lớp phụ đạo, trỏ về lớp chính khóa qua `lop_chinh_id`.
- `buoi_hoc.giao_vien_id` cho phép dạy thay từng buổi mà không đổi phân công lớp.
- `ket_qua.trung_binh` là cột tính tự động, NULL khi còn thiếu kỹ năng; CHECK điểm 1.0–9.0 (giao diện nhận bước 0.5).
- Điểm danh lấy danh sách theo đăng ký có hiệu lực tại ngày học (`ngay_hieu_luc <= ngày < ngay_ket_thuc`).
- "Chưa đủ sĩ số" không lưu mà tính từ số đăng ký hiệu lực so với `si_so_toi_thieu`.
