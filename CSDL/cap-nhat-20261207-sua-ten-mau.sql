-- Repair Vietnamese demo names that were imported with a non-UTF-8 client encoding.
SET NAMES utf8mb4;
START TRANSACTION;

UPDATE tai_khoan SET ten_hien_thi = CASE id
    WHEN 1 THEN 'Quản trị Demo'
    WHEN 2 THEN 'Giáo vụ Demo'
    WHEN 3 THEN 'Giáo viên Demo 1'
    WHEN 4 THEN 'Giáo viên Demo 2'
    WHEN 5 THEN 'Học sinh Demo An'
    WHEN 6 THEN 'Học sinh Demo Bình'
    WHEN 7 THEN 'Học sinh Demo Chi'
END
WHERE id BETWEEN 1 AND 7 AND ten_dang_nhap IN ('admin','giaovu','giaovien1','giaovien2','hocsinh1','hocsinh2','hocsinh3')
  AND ten_hien_thi LIKE '%?%';

UPDATE hoc_sinh SET ho_ten = CASE id
    WHEN 1 THEN 'Học sinh Demo An'
    WHEN 2 THEN 'Học sinh Demo Bình'
    WHEN 3 THEN 'Học sinh Demo Chi'
END
WHERE id BETWEEN 1 AND 3 AND ho_ten LIKE '%?%';

UPDATE giao_vien SET ho_ten = CASE id
    WHEN 1 THEN 'Giáo viên Demo Phát âm'
    WHEN 2 THEN 'Giáo viên Demo Ngữ pháp'
END,
chuyen_mon = CASE id
    WHEN 1 THEN 'Phát âm, nghe, nói'
    WHEN 2 THEN 'Ngữ pháp, đọc, viết'
END
WHERE id BETWEEN 1 AND 2 AND (ho_ten LIKE '%?%' OR chuyen_mon LIKE '%?%');

UPDATE hoc_sinh SET dia_chi = CONCAT('Địa chỉ demo ', id)
WHERE id BETWEEN 1 AND 3 AND dia_chi LIKE '%?%';

UPDATE khoa_hoc SET ten_khoa_hoc = 'IELTS nền tảng Demo'
WHERE id = 1 AND ten_khoa_hoc LIKE '%?%';
UPDATE khoa_hoc SET trinh_do = 'Nền tảng'
WHERE id = 1 AND trinh_do LIKE '%?%';

UPDATE lop_hoc SET ten_lop = 'Phụ đạo Demo A'
WHERE id = 3 AND ten_lop LIKE '%?%';

UPDATE phong_hoc SET ten_phong = CONCAT('Phòng Demo ', id)
WHERE id IN (1,2) AND ten_phong LIKE '%?%';

UPDATE phan_cong_giang_day SET noi_dung_phu_trach = CASE id
    WHEN 1 THEN 'Phát âm và tổng hợp điểm'
    WHEN 2 THEN 'Ngữ pháp'
    WHEN 3 THEN 'Ngữ pháp và tổng hợp điểm'
    WHEN 4 THEN 'Phụ đạo'
END
WHERE id BETWEEN 1 AND 4 AND noi_dung_phu_trach LIKE '%?%';

UPDATE buoi_hoc SET noi_dung = CASE id
    WHEN 1 THEN 'Phát âm Demo'
    WHEN 2 THEN 'Ngữ pháp Demo'
    WHEN 3 THEN 'Lịch sắp tới'
    WHEN 4 THEN 'Buổi bị hủy'
    WHEN 5 THEN 'Học bù buổi 4'
    WHEN 6 THEN 'Lớp B'
    WHEN 7 THEN 'Phụ đạo'
END
WHERE id IN (1,2,3,4,5,6,7) AND noi_dung LIKE '%?%';
UPDATE buoi_hoc SET ly_do_huy = 'Đổi lịch demo'
WHERE id = 4 AND ly_do_huy LIKE '%?%';

UPDATE bai_tap SET tieu_de = CASE id
    WHEN 1 THEN 'Bài tập phát âm Demo'
    WHEN 2 THEN 'Bài tập đã hết hạn Demo'
END,
noi_dung = CASE id
    WHEN 1 THEN 'Luyện tập và nộp tệp tài liệu.'
    WHEN 2 THEN 'Dữ liệu để kiểm tra hiển thị hết hạn.'
END
WHERE id IN (1,2) AND (tieu_de LIKE '%?%' OR noi_dung LIKE '%?%');

UPDATE ket_qua_hoc_tap SET nhan_xet = CASE id
    WHEN 1 THEN 'Demo: trung bình 6,75'
    WHEN 2 THEN 'Demo: cần luyện nghe'
    WHEN 3 THEN 'Bản nháp Demo'
END
WHERE id IN (1,2,3) AND nhan_xet LIKE '%?%';

UPDATE yeu_cau SET noi_dung = JSON_OBJECT('ly_do', 'Điều chỉnh điểm danh demo')
WHERE id = 1 AND CAST(noi_dung AS CHAR) LIKE '%?%';

COMMIT;
