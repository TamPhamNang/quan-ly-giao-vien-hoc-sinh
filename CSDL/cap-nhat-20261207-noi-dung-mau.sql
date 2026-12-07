-- Idempotent demo-data expansion for screens that were empty in the starter seed.
-- Adds records only; it does not alter or delete existing user data.
SET NAMES utf8mb4;

INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS004','Học sinh Demo Dung','2008-04-12','0900000014','dung@example.test','Địa chỉ demo 4','Phụ huynh Demo Dung','0900001014'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS004');
INSERT INTO hoc_sinh(ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi,ten_dai_dien,sdt_dai_dien)
SELECT 'HS005','Học sinh Demo Hà','2008-09-23','0900000015','ha@example.test','Địa chỉ demo 5','Phụ huynh Demo Hà','0900001015'
WHERE NOT EXISTS (SELECT 1 FROM hoc_sinh WHERE ma_hoc_sinh='HS005');
INSERT INTO giao_vien(ma_giao_vien,ho_ten,dien_thoai,email,chuyen_mon)
SELECT 'GV003','Giáo viên Demo Minh','0910000003','gv3@example.test','Giao tiếp và phát âm'
WHERE NOT EXISTS (SELECT 1 FROM giao_vien WHERE ma_giao_vien='GV003');

INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id)
SELECT 'hocsinh5',(SELECT mat_khau_bam FROM tai_khoan WHERE ten_dang_nhap='admin'),'Học sinh Demo Hà','HOC_SINH',h.id
FROM hoc_sinh h WHERE h.ma_hoc_sinh='HS005'
AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='hocsinh5');
INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,giao_vien_id)
SELECT 'giaovien3',(SELECT mat_khau_bam FROM tai_khoan WHERE ten_dang_nhap='admin'),'Giáo viên Demo Minh','GIAO_VIEN',g.id
FROM giao_vien g WHERE g.ma_giao_vien='GV003'
AND NOT EXISTS (SELECT 1 FROM tai_khoan WHERE ten_dang_nhap='giaovien3');

INSERT INTO lop_hoc(ma_lop,ten_lop,khoa_hoc_id,loai_lop,si_so_toi_da,si_so_toi_thieu,gv_tong_hop_id,trang_thai)
SELECT 'L-C','Giao tiếp Demo C',k.id,'CHINH',12,2,g.id,'DANG_HOC'
FROM khoa_hoc k JOIN giao_vien g ON g.ma_giao_vien='GV003'
WHERE k.ma_khoa_hoc='IELTS-DEMO' AND NOT EXISTS (SELECT 1 FROM lop_hoc WHERE ma_lop='L-C');
INSERT INTO phong_hoc(ma_phong,ten_phong,suc_chua,vi_tri)
SELECT 'P03','Phòng Demo 3',18,'Tầng 2'
WHERE NOT EXISTS (SELECT 1 FROM phong_hoc WHERE ma_phong='P03');

INSERT INTO phan_cong_giang_day(lop_hoc_id,giao_vien_id,noi_dung_phu_trach,tu_ngay,nguoi_phan_cong_id)
SELECT l.id,g.id,'Giao tiếp và phát âm',CURDATE()-INTERVAL 30 DAY,a.id
FROM lop_hoc l JOIN giao_vien g ON g.ma_giao_vien='GV003' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE l.ma_lop='L-C' AND NOT EXISTS (SELECT 1 FROM phan_cong_giang_day p WHERE p.lop_hoc_id=l.id AND p.giao_vien_id=g.id);

INSERT INTO dang_ky_lop(hoc_sinh_id,lop_hoc_id,nguoi_xep_lop_id)
SELECT h.id,l.id,a.id FROM hoc_sinh h JOIN lop_hoc l ON l.ma_lop='L-C' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS005' AND NOT EXISTS (SELECT 1 FROM dang_ky_lop d WHERE d.hoc_sinh_id=h.id AND d.lop_hoc_id=l.id);
INSERT INTO hieu_luc_dang_ky(dang_ky_id,tu_ngay)
SELECT d.id,CURDATE()-INTERVAL 14 DAY FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=d.lop_hoc_id
WHERE h.ma_hoc_sinh='HS005' AND l.ma_lop='L-C' AND NOT EXISTS (SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id AND e.den_ngay IS NULL);
INSERT INTO dang_ky_lop(hoc_sinh_id,lop_hoc_id,nguoi_xep_lop_id)
SELECT h.id,l.id,a.id FROM hoc_sinh h JOIN lop_hoc l ON l.ma_lop='L-A' JOIN tai_khoan a ON a.ten_dang_nhap='admin'
WHERE h.ma_hoc_sinh='HS004' AND NOT EXISTS (SELECT 1 FROM dang_ky_lop d WHERE d.hoc_sinh_id=h.id AND d.lop_hoc_id=l.id);
INSERT INTO hieu_luc_dang_ky(dang_ky_id,tu_ngay)
SELECT d.id,CURDATE()-INTERVAL 7 DAY FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=d.lop_hoc_id
WHERE h.ma_hoc_sinh='HS004' AND l.ma_lop='L-A' AND NOT EXISTS (SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id AND e.den_ngay IS NULL);

INSERT INTO bang_diem(lop_hoc_id,trang_thai)
SELECT l.id,'NHAP' FROM lop_hoc l WHERE l.ma_lop='L-C'
AND NOT EXISTS (SELECT 1 FROM bang_diem b WHERE b.lop_hoc_id=l.id);
INSERT INTO ket_qua_hoc_tap(bang_diem_id,lop_hoc_id,dang_ky_id,nghe,noi,doc,viet,nhan_xet)
SELECT b.id,d.lop_hoc_id,d.id,7.0,7.5,7.0,7.5,'Bài làm mẫu; tiếp tục luyện nghe chủ động.'
FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=d.lop_hoc_id JOIN bang_diem b ON b.lop_hoc_id=l.id
WHERE h.ma_hoc_sinh='HS005' AND l.ma_lop='L-C' AND NOT EXISTS (SELECT 1 FROM ket_qua_hoc_tap k WHERE k.dang_ky_id=d.id);

-- A completed session with attendance and several future sessions keep schedules active over time.
INSERT INTO buoi_hoc(lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,trang_thai,chot_diem_danh_luc)
SELECT l.id,p.id,r.id,TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'18:00:00'),TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'19:30:00'),
       'Luyện phát âm Demo','HOAN_TAT',TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'19:40:00')
FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id AND p.giao_vien_id=(SELECT id FROM giao_vien WHERE ma_giao_vien='GV001')
JOIN phong_hoc r ON r.ma_phong='P01' WHERE l.ma_lop='L-A'
AND NOT EXISTS (SELECT 1 FROM buoi_hoc b WHERE b.lop_hoc_id=l.id AND DATE(b.bat_dau_luc)=CURDATE()-INTERVAL 1 DAY AND b.noi_dung='Luyện phát âm Demo');
INSERT INTO buoi_hoc(lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,trang_thai)
SELECT l.id,p.id,r.id,TIMESTAMP(CURDATE()+INTERVAL 2 DAY,'18:00:00'),TIMESTAMP(CURDATE()+INTERVAL 2 DAY,'19:30:00'),'Ngữ pháp ứng dụng Demo','DA_LEN_LICH'
FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id AND p.giao_vien_id=(SELECT id FROM giao_vien WHERE ma_giao_vien='GV001')
JOIN phong_hoc r ON r.ma_phong='P01' WHERE l.ma_lop='L-A'
AND NOT EXISTS (SELECT 1 FROM buoi_hoc b WHERE b.lop_hoc_id=l.id AND DATE(b.bat_dau_luc)=CURDATE()+INTERVAL 2 DAY AND b.noi_dung='Ngữ pháp ứng dụng Demo');
INSERT INTO buoi_hoc(lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,trang_thai)
SELECT l.id,p.id,r.id,TIMESTAMP(CURDATE()+INTERVAL 3 DAY,'09:00:00'),TIMESTAMP(CURDATE()+INTERVAL 3 DAY,'10:30:00'),'Thực hành giao tiếp Demo','DA_LEN_LICH'
FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id AND p.giao_vien_id=(SELECT id FROM giao_vien WHERE ma_giao_vien='GV002')
JOIN phong_hoc r ON r.ma_phong='P02' WHERE l.ma_lop='L-B'
AND NOT EXISTS (SELECT 1 FROM buoi_hoc b WHERE b.lop_hoc_id=l.id AND DATE(b.bat_dau_luc)=CURDATE()+INTERVAL 3 DAY AND b.noi_dung='Thực hành giao tiếp Demo');
INSERT INTO buoi_hoc(lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,trang_thai)
SELECT l.id,p.id,r.id,TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'16:00:00'),TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'17:30:00'),'Giao tiếp theo tình huống Demo','DA_LEN_LICH'
FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id JOIN giao_vien g ON g.id=p.giao_vien_id AND g.ma_giao_vien='GV003'
JOIN phong_hoc r ON r.ma_phong='P03' WHERE l.ma_lop='L-C'
AND NOT EXISTS (SELECT 1 FROM buoi_hoc b WHERE b.lop_hoc_id=l.id AND DATE(b.bat_dau_luc)=CURDATE()+INTERVAL 1 DAY AND b.noi_dung='Giao tiếp theo tình huống Demo');
INSERT INTO diem_danh(lop_hoc_id,buoi_hoc_id,dang_ky_id,trang_thai,nguoi_ghi_id,ghi_luc)
SELECT l.id,b.id,d.id,CASE WHEN h.ma_hoc_sinh IN ('HS001','HS005') THEN 'CO_MAT' ELSE 'DI_MUON' END,
       (SELECT id FROM tai_khoan WHERE ten_dang_nhap='giaovien1'),b.ket_thuc_luc
FROM buoi_hoc b JOIN lop_hoc l ON l.id=b.lop_hoc_id JOIN dang_ky_lop d ON d.lop_hoc_id=l.id
JOIN hoc_sinh h ON h.id=d.hoc_sinh_id
WHERE l.ma_lop='L-A' AND b.noi_dung='Luyện phát âm Demo'
AND NOT EXISTS (SELECT 1 FROM diem_danh x WHERE x.buoi_hoc_id=b.id AND x.dang_ky_id=d.id);

-- Active assignment with submitted and reviewed work, backed by files in DuLieuChay/uploads.
INSERT INTO bai_tap(lop_hoc_id,phan_cong_id,tieu_de,noi_dung,giao_luc,han_nop_luc)
SELECT l.id,p.id,'Bài tập phát âm tuần này','Ghi âm bài luyện tập và nộp tệp PDF mô tả phần tự đánh giá. Đây là dữ liệu minh họa.',NOW()-INTERVAL 1 DAY,NOW()+INTERVAL 7 DAY
FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id AND p.giao_vien_id=(SELECT id FROM giao_vien WHERE ma_giao_vien='GV001')
WHERE l.ma_lop='L-A' AND NOT EXISTS (SELECT 1 FROM bai_tap a WHERE a.lop_hoc_id=l.id AND a.tieu_de='Bài tập phát âm tuần này');
INSERT INTO bai_nop(lop_hoc_id,bai_tap_id,dang_ky_id,duong_dan_tep,ten_tep_goc,nop_luc,nhan_xet,diem_bai_tap,cham_luc)
SELECT a.lop_hoc_id,a.id,d.id,'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.pdf','Bai-lam-An.pdf',NOW()-INTERVAL 2 HOUR,
       'Bài làm đã được nhận xét mẫu.',8.5,NOW()-INTERVAL 1 HOUR
FROM bai_tap a JOIN lop_hoc l ON l.id=a.lop_hoc_id JOIN hoc_sinh h ON h.ma_hoc_sinh='HS001'
JOIN dang_ky_lop d ON d.hoc_sinh_id=h.id AND d.lop_hoc_id=l.id
WHERE l.ma_lop='L-A' AND a.tieu_de='Bài tập phát âm tuần này'
AND NOT EXISTS (SELECT 1 FROM bai_nop n WHERE n.bai_tap_id=a.id AND n.dang_ky_id=d.id);
INSERT INTO bai_nop(lop_hoc_id,bai_tap_id,dang_ky_id,duong_dan_tep,ten_tep_goc,nop_luc)
SELECT a.lop_hoc_id,a.id,d.id,'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb.pdf','Bai-lam-Binh.pdf',NOW()-INTERVAL 30 MINUTE
FROM bai_tap a JOIN lop_hoc l ON l.id=a.lop_hoc_id JOIN hoc_sinh h ON h.ma_hoc_sinh='HS002'
JOIN dang_ky_lop d ON d.hoc_sinh_id=h.id AND d.lop_hoc_id=l.id
WHERE l.ma_lop='L-A' AND a.tieu_de='Bài tập phát âm tuần này'
AND NOT EXISTS (SELECT 1 FROM bai_nop n WHERE n.bai_tap_id=a.id AND n.dang_ky_id=d.id);

INSERT INTO bai_giang(buoi_hoc_id,nguoi_dang_id,tieu_de,mo_ta,duong_dan_tep,ten_tep_goc,dang_luc)
SELECT b.id,(SELECT id FROM tai_khoan WHERE ten_dang_nhap='giaovien1'),'Phiếu luyện phát âm Demo',
       'Tài liệu minh họa để học sinh xem và tải xuống.',
       'cccccccccccccccccccccccccccccccccccccccccccccccc.pdf','Phieu-luyen-phat-am.pdf',NOW()
FROM buoi_hoc b JOIN lop_hoc l ON l.id=b.lop_hoc_id
WHERE l.ma_lop='L-A' AND b.noi_dung='Luyện phát âm Demo'
AND NOT EXISTS (SELECT 1 FROM bai_giang m WHERE m.buoi_hoc_id=b.id AND m.tieu_de='Phiếu luyện phát âm Demo');
INSERT INTO bai_giang(buoi_hoc_id,nguoi_dang_id,tieu_de,mo_ta,duong_dan_tep,ten_tep_goc,dang_luc)
SELECT b.id,(SELECT id FROM tai_khoan WHERE ten_dang_nhap='giaovien3'),'Tài liệu giao tiếp Demo',
       'Phiếu học liệu minh họa dành cho lớp giao tiếp.',
       'cccccccccccccccccccccccccccccccccccccccccccccccc.pdf','Tai-lieu-giao-tiep.pdf',NOW()
FROM buoi_hoc b JOIN lop_hoc l ON l.id=b.lop_hoc_id
WHERE l.ma_lop='L-C' AND b.noi_dung='Giao tiếp theo tình huống Demo'
AND NOT EXISTS (SELECT 1 FROM bai_giang m WHERE m.buoi_hoc_id=b.id AND m.tieu_de='Tài liệu giao tiếp Demo');
INSERT INTO bai_tap(lop_hoc_id,phan_cong_id,tieu_de,noi_dung,giao_luc,han_nop_luc)
SELECT l.id,p.id,'Hội thoại tình huống Demo','Soạn một đoạn hội thoại ngắn theo chủ đề đã học. Đây là dữ liệu minh họa.',NOW(),NOW()+INTERVAL 10 DAY
FROM lop_hoc l JOIN phan_cong_giang_day p ON p.lop_hoc_id=l.id JOIN giao_vien g ON g.id=p.giao_vien_id AND g.ma_giao_vien='GV003'
WHERE l.ma_lop='L-C' AND NOT EXISTS (SELECT 1 FROM bai_tap a WHERE a.lop_hoc_id=l.id AND a.tieu_de='Hội thoại tình huống Demo');

-- Pending examples for the administrator, the student portal and the teacher schedule view.
INSERT INTO yeu_cau(loai,nguoi_gui_id,hoc_sinh_id,noi_dung)
SELECT 'CAP_TAI_KHOAN',(SELECT id FROM tai_khoan WHERE ten_dang_nhap='admin'),h.id,JSON_OBJECT('vai_tro','HOC_SINH')
FROM hoc_sinh h WHERE h.ma_hoc_sinh='HS004'
AND NOT EXISTS (SELECT 1 FROM yeu_cau y WHERE y.loai='CAP_TAI_KHOAN' AND y.hoc_sinh_id=h.id);
INSERT INTO yeu_cau(loai,nguoi_gui_id,hoc_sinh_id,dang_ky_cu_id,lop_dich_id,noi_dung)
SELECT 'CHUYEN_LOP',a.id,h.id,d.id,l2.id,JSON_OBJECT('date',DATE_FORMAT(CURDATE()+INTERVAL 7 DAY,'%Y-%m-%d'),'note','Yêu cầu minh họa chuyển lớp')
FROM tai_khoan a JOIN hoc_sinh h ON h.id=a.hoc_sinh_id JOIN dang_ky_lop d ON d.hoc_sinh_id=h.id
JOIN lop_hoc l1 ON l1.id=d.lop_hoc_id JOIN lop_hoc l2 ON l2.ma_lop='L-C'
WHERE a.ten_dang_nhap='hocsinh1' AND l1.ma_lop='L-A'
AND NOT EXISTS (SELECT 1 FROM yeu_cau y WHERE y.loai='CHUYEN_LOP' AND y.hoc_sinh_id=h.id AND y.dang_ky_cu_id=d.id AND y.lop_dich_id=l2.id AND y.trang_thai='CHO_XU_LY');
INSERT INTO yeu_cau(loai,nguoi_gui_id,giao_vien_id,buoi_hoc_id,noi_dung)
SELECT 'DOI_LICH_DAY',a.id,g.id,b.id,JSON_OBJECT(
       'type','move','note','Đề nghị lịch mẫu để minh họa trạng thái chờ xử lý',
       'proposed',DATE_FORMAT(TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'18:00:00'),'%Y-%m-%d %H:%i:%s'),
       'original',JSON_OBJECT('teacher',g.id,'assignment',p.id,'room',r.id,'start',b.bat_dau_luc,'end',b.ket_thuc_luc,'state',b.trang_thai))
FROM buoi_hoc b JOIN lop_hoc l ON l.id=b.lop_hoc_id JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
JOIN giao_vien g ON g.id=p.giao_vien_id JOIN phong_hoc r ON r.id=b.phong_hoc_id
JOIN tai_khoan a ON a.giao_vien_id=g.id
WHERE l.ma_lop='L-A' AND b.noi_dung='Ngữ pháp ứng dụng Demo' AND a.ten_dang_nhap='giaovien1'
AND NOT EXISTS (SELECT 1 FROM yeu_cau y WHERE y.loai='DOI_LICH_DAY' AND y.buoi_hoc_id=b.id AND y.trang_thai='CHO_XU_LY');

INSERT INTO nhat_ky_thay_doi(nguoi_thuc_hien_id,hanh_dong,bang_doi_tuong,doi_tuong_id,ly_do)
SELECT a.id,'TAO_DU_LIEU_DEMO','bai_tap',bt.id,'Dữ liệu minh họa để kiểm tra bài tập và chấm bài'
FROM tai_khoan a JOIN bai_tap bt ON bt.tieu_de='Bài tập phát âm tuần này'
WHERE a.ten_dang_nhap='admin' AND NOT EXISTS (SELECT 1 FROM nhat_ky_thay_doi n WHERE n.hanh_dong='TAO_DU_LIEU_DEMO' AND n.bang_doi_tuong='bai_tap' AND n.doi_tuong_id=bt.id);
