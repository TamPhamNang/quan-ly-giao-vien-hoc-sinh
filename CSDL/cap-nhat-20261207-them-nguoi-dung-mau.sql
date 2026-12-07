-- Add usable demo profiles and class relationships for student/teacher screens.
-- Safe to re-run: every row is guarded by its unique demo code or login.
SET NAMES utf8mb4;

INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS006','Nguyễn Minh Anh','2009-02-14','0900000020','minhanh@example.test','Quận 1, TP. Hồ Chí Minh','Nguyễn Thị Lan','0900001020'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS006');
INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS007','Trần Gia Bảo','2008-11-03','0900000021','giabao@example.test','Quận 3, TP. Hồ Chí Minh','Trần Văn Nam','0900001021'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS007');
INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS008','Lê Ngọc Mai','2009-07-26','0900000022','ngocmai@example.test','Thủ Đức, TP. Hồ Chí Minh','Lê Thị Hoa','0900001022'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS008');
INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS009','Phạm Đức Minh','2008-05-19','0900000023','ducminh@example.test','Quận 7, TP. Hồ Chí Minh','Phạm Thị Hạnh','0900001023'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS009');
INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS010','Võ Khánh Linh','2009-12-08','0900000024','khanhlinh@example.test','Bình Thạnh, TP. Hồ Chí Minh','Võ Minh Tuấn','0900001024'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS010');

INSERT INTO giao_vien(ma_giao_vien,ho_ten,dien_thoai,email,chuyen_mon)
SELECT 'GV004','Nguyễn Hoàng Yến','0910000004','yen.nguyen@example.test','Ngữ pháp và kỹ năng viết'
WHERE NOT EXISTS (SELECT 1 FROM giao_vien WHERE ma_giao_vien='GV004');
INSERT INTO giao_vien(ma_giao_vien,ho_ten,dien_thoai,email,chuyen_mon)
SELECT 'GV005','Trần Quốc Bảo','0910000005','bao.tran@example.test','Giao tiếp và luyện thi IELTS'
WHERE NOT EXISTS (SELECT 1 FROM giao_vien WHERE ma_giao_vien='GV005');

INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id)
SELECT 'hocsinh6',a.mat_khau_bam,h.ho_ten,'HOC_SINH',h.id FROM hoc_sinh h JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS006' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='hocsinh6');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id)
SELECT 'hocsinh7',a.mat_khau_bam,h.ho_ten,'HOC_SINH',h.id FROM hoc_sinh h JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS007' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='hocsinh7');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id)
SELECT 'hocsinh8',a.mat_khau_bam,h.ho_ten,'HOC_SINH',h.id FROM hoc_sinh h JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS008' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='hocsinh8');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id)
SELECT 'hocsinh9',a.mat_khau_bam,h.ho_ten,'HOC_SINH',h.id FROM hoc_sinh h JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS009' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='hocsinh9');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id)
SELECT 'hocsinh10',a.mat_khau_bam,h.ho_ten,'HOC_SINH',h.id FROM hoc_sinh h JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS010' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='hocsinh10');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,giao_vien_id)
SELECT 'giaovien4',a.mat_khau_bam,g.ho_ten,'GIAO_VIEN',g.id FROM giao_vien g JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE g.ma_giao_vien='GV004' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='giaovien4');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,giao_vien_id)
SELECT 'giaovien5',a.mat_khau_bam,g.ho_ten,'GIAO_VIEN',g.id FROM giao_vien g JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE g.ma_giao_vien='GV005' AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='giaovien5');

INSERT INTO dang_ky_lop(hoc_sinh_id,lop_hoc_id,nguoi_xep_lop_id)
SELECT h.id,l.id,a.id FROM hoc_sinh h JOIN lop_hoc l ON l.ma_lop='L-B' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh IN ('HS006','HS007','HS008')
AND NOT EXISTS (SELECT 1 FROM dang_ky_lop d WHERE d.hoc_sinh_id=h.id AND d.lop_hoc_id=l.id);
INSERT INTO hieu_luc_dang_ky(dang_ky_id,tu_ngay)
SELECT d.id,CURDATE()-INTERVAL 7 DAY FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=d.lop_hoc_id
WHERE h.ma_hoc_sinh IN ('HS006','HS007','HS008') AND l.ma_lop='L-B'
AND NOT EXISTS (SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id AND e.den_ngay IS NULL);
INSERT INTO dang_ky_lop(hoc_sinh_id,lop_hoc_id,nguoi_xep_lop_id)
SELECT h.id,l.id,a.id FROM hoc_sinh h JOIN lop_hoc l ON l.ma_lop='L-C' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh IN ('HS009','HS010')
AND NOT EXISTS (SELECT 1 FROM dang_ky_lop d WHERE d.hoc_sinh_id=h.id AND d.lop_hoc_id=l.id);
INSERT INTO hieu_luc_dang_ky(dang_ky_id,tu_ngay)
SELECT d.id,CURDATE()-INTERVAL 7 DAY FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=d.lop_hoc_id
WHERE h.ma_hoc_sinh IN ('HS009','HS010') AND l.ma_lop='L-C'
AND NOT EXISTS (SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id AND e.den_ngay IS NULL);

INSERT INTO phan_cong_giang_day(lop_hoc_id,giao_vien_id,noi_dung_phu_trach,tu_ngay,nguoi_phan_cong_id)
SELECT l.id,g.id,g.chuyen_mon,CURDATE()-INTERVAL 7 DAY,a.id
FROM lop_hoc l JOIN giao_vien g ON g.ma_giao_vien='GV004' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE l.ma_lop='L-B' AND NOT EXISTS (SELECT 1 FROM phan_cong_giang_day p WHERE p.lop_hoc_id=l.id AND p.giao_vien_id=g.id);
INSERT INTO phan_cong_giang_day(lop_hoc_id,giao_vien_id,noi_dung_phu_trach,tu_ngay,nguoi_phan_cong_id)
SELECT l.id,g.id,g.chuyen_mon,CURDATE()-INTERVAL 7 DAY,a.id
FROM lop_hoc l JOIN giao_vien g ON g.ma_giao_vien='GV005' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE l.ma_lop='L-C' AND NOT EXISTS (SELECT 1 FROM phan_cong_giang_day p WHERE p.lop_hoc_id=l.id AND p.giao_vien_id=g.id);
