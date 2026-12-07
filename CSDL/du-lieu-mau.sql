-- SongKEdu v0.3: fictitious demo data, not real student records.
-- Run once after cau-truc.sql in an empty schema. All demo accounts use SongKEdu@123.
SET NAMES utf8mb4;
SET time_zone='+07:00';
START TRANSACTION;
INSERT INTO hoc_sinh(id,ma_hoc_sinh,ho_ten,ngay_sinh,dien_thoai,email,dia_chi) VALUES
(1,'HS001','Học sinh Demo An','2006-03-12','0900000001','an@example.test','Địa chỉ demo 1'),
(2,'HS002','Học sinh Demo Bình','2006-07-15','0900000002','binh@example.test','Địa chỉ demo 2'),
(3,'HS003','Học sinh Demo Chi','2005-11-20','0900000003','chi@example.test','Địa chỉ demo 3');
INSERT INTO giao_vien(id,ma_giao_vien,ho_ten,dien_thoai,email,chuyen_mon) VALUES
(1,'GV001','Giáo viên Demo Phát âm','0910000001','gv1@example.test','Phát âm, nghe, nói'),
(2,'GV002','Giáo viên Demo Ngữ pháp','0910000002','gv2@example.test','Ngữ pháp, đọc, viết');
INSERT INTO tai_khoan(id,ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,hoc_sinh_id,giao_vien_id) VALUES
(1,'admin','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Quản trị Demo','QUAN_TRI',NULL,NULL),
(2,'giaovu','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Giáo vụ Demo','GIAO_VU',NULL,NULL),
(3,'giaovien1','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Giáo viên Demo 1','GIAO_VIEN',NULL,1),
(4,'giaovien2','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Giáo viên Demo 2','GIAO_VIEN',NULL,2),
(5,'hocsinh1','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Học sinh Demo An','HOC_SINH',1,NULL),
(6,'hocsinh2','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Học sinh Demo Bình','HOC_SINH',2,NULL),
(7,'hocsinh3','$2y$12$AdmyyVBb3D2MxOUoHdFineCmkZ95tuXMdhcWY3eDtrsI/cf778Cza','Học sinh Demo Chi','HOC_SINH',3,NULL);
INSERT INTO khoa_hoc(id,ma_khoa_hoc,ten_khoa_hoc,trinh_do,so_buoi_du_kien) VALUES(1,'IELTS-DEMO','IELTS nền tảng Demo','Nền tảng',12);
INSERT INTO phong_hoc(id,ma_phong,ten_phong,suc_chua) VALUES(1,'P01','Phòng Demo 1',20),(2,'P02','Phòng Demo 2',15);
INSERT INTO lop_hoc(id,ma_lop,ten_lop,khoa_hoc_id,loai_lop,lop_chinh_id,si_so_toi_da,si_so_toi_thieu,gv_tong_hop_id,trang_thai) VALUES
(1,'L-A','IELTS Demo A',1,'CHINH',NULL,10,1,1,'DANG_HOC'),
(2,'L-B','IELTS Demo B',1,'CHINH',NULL,10,1,2,'DANG_HOC');
INSERT INTO lop_hoc(id,ma_lop,ten_lop,khoa_hoc_id,loai_lop,lop_chinh_id,si_so_toi_da,gv_tong_hop_id,trang_thai) VALUES
(3,'L-A-PD','Phụ đạo Demo A',1,'PHU_DAO',1,5,2,'DANG_HOC');
INSERT INTO phan_cong_giang_day(id,lop_hoc_id,giao_vien_id,noi_dung_phu_trach,tu_ngay,nguoi_phan_cong_id) VALUES
(1,1,1,'Phát âm và tổng hợp điểm',CURDATE()-INTERVAL 30 DAY,2),
(2,1,2,'Ngữ pháp',CURDATE()-INTERVAL 30 DAY,2),
(3,2,2,'Ngữ pháp và tổng hợp điểm',CURDATE()-INTERVAL 30 DAY,2),
(4,3,2,'Phụ đạo',CURDATE()-INTERVAL 30 DAY,2);
INSERT INTO buoi_hoc(id,lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,trang_thai,chot_diem_danh_luc) VALUES
(1,1,1,1,TIMESTAMP(CURDATE()-INTERVAL 2 DAY,'18:00:00'),TIMESTAMP(CURDATE()-INTERVAL 2 DAY,'19:30:00'),'Phát âm Demo','HOAN_TAT',TIMESTAMP(CURDATE()-INTERVAL 2 DAY,'20:00:00')),
(2,1,2,1,TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'18:00:00'),TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'19:30:00'),'Ngữ pháp Demo','HOAN_TAT',TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'20:00:00')),
(3,1,1,1,TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'18:00:00'),TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'19:30:00'),'Lịch sắp tới','DA_LEN_LICH',NULL),
(4,1,2,1,TIMESTAMP(CURDATE()+INTERVAL 2 DAY,'18:00:00'),TIMESTAMP(CURDATE()+INTERVAL 2 DAY,'19:30:00'),'Buổi bị hủy','DA_HUY',NULL),
(6,2,3,2,TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'09:00:00'),TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'10:30:00'),'Lớp B','DA_LEN_LICH',NULL),
(7,3,4,2,TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'16:00:00'),TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'17:30:00'),'Phụ đạo','DA_LEN_LICH',NULL);
UPDATE buoi_hoc SET ly_do_huy='Đổi lịch demo' WHERE id=4;
INSERT INTO buoi_hoc(id,lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,buoi_goc_id) VALUES
(5,1,2,1,TIMESTAMP(CURDATE()+INTERVAL 3 DAY,'18:00:00'),TIMESTAMP(CURDATE()+INTERVAL 3 DAY,'19:30:00'),'Học bù buổi 4',4);
INSERT INTO dang_ky_lop(id,hoc_sinh_id,lop_hoc_id,nguoi_xep_lop_id) VALUES(1,1,1,2),(2,2,1,2),(3,3,2,2),(4,1,3,2);
INSERT INTO hieu_luc_dang_ky(id,dang_ky_id,tu_ngay) VALUES(1,1,CURDATE()-INTERVAL 7 DAY),(2,2,CURDATE()-INTERVAL 7 DAY),(3,3,CURDATE()-INTERVAL 7 DAY),(4,4,CURDATE()-INTERVAL 7 DAY);
INSERT INTO diem_danh(lop_hoc_id,buoi_hoc_id,dang_ky_id,trang_thai,nguoi_ghi_id,ghi_luc) VALUES
(1,1,1,'CO_MAT',3,TIMESTAMP(CURDATE()-INTERVAL 2 DAY,'18:15:00')),
(1,1,2,'NGHI_CO_PHEP',3,TIMESTAMP(CURDATE()-INTERVAL 2 DAY,'18:15:00')),
(1,2,1,'DI_MUON',4,TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'18:15:00')),
(1,2,2,'CO_MAT',4,TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'18:15:00'));
INSERT INTO bang_diem(id,lop_hoc_id,trang_thai,cong_bo_luc,nguoi_cong_bo_id) VALUES(1,1,'DA_CONG_BO',NOW(),3),(2,2,'NHAP',NULL,NULL);
INSERT INTO ket_qua_hoc_tap(bang_diem_id,lop_hoc_id,dang_ky_id,nghe,noi,doc,viet,nhan_xet) VALUES
(1,1,1,6.0,6.5,7.0,7.5,'Demo: trung bình 6,75'),(1,1,2,5.0,5.5,6.0,6.5,'Demo: cần luyện nghe'),(2,2,3,6.0,NULL,NULL,NULL,'Bản nháp Demo');
INSERT INTO bai_tap(id,lop_hoc_id,phan_cong_id,tieu_de,noi_dung,giao_luc,han_nop_luc) VALUES
(1,1,1,'Bài tập phát âm Demo','Luyện tập và nộp tệp tài liệu.',NOW()-INTERVAL 1 DAY,NOW()+INTERVAL 3 DAY),
(2,1,2,'Bài tập đã hết hạn Demo','Dữ liệu để kiểm tra hiển thị hết hạn.',NOW()-INTERVAL 5 DAY,NOW()-INTERVAL 1 DAY);
INSERT INTO yeu_cau(id,loai,nguoi_gui_id,buoi_hoc_id,noi_dung,trang_thai,nguoi_xu_ly_id,xu_ly_luc) VALUES
(1,'MO_DIEM_DANH',3,1,JSON_OBJECT('ly_do','Điều chỉnh điểm danh demo'),'DA_DUYET',2,NOW()-INTERVAL 1 HOUR);
INSERT INTO dot_mo_lai(yeu_cau_id,buoi_hoc_id,nguoi_duoc_sua_id,mo_luc) VALUES(1,1,3,NOW()-INTERVAL 1 HOUR);
COMMIT;
