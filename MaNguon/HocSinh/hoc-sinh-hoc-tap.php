<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Student\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Queries, WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\GiaoVienHocSinh\{Assignments\AssignmentService, LearningMaterials\MaterialService, Requests\LearningRequests};

final class LearningController extends WorkspaceController
{
    private const BASE='/student/learning';

    public function __construct(AuthService $auth,Queries $q,private LearningRequests $requests,
        private AssignmentService $assignments,private MaterialService $materials) { parent::__construct($auth,$q); }

    public function index(): void
    {
        $id=$this->student();
        $classes=$this->q->all("SELECT d.id,l.ten_lop,l.loai_lop,l.trang_thai,k.ten_khoa_hoc,k.trinh_do,k.so_buoi_du_kien,lp.ten_lop ten_lop_chinh,
            (l.trang_thai IN ('CHUAN_BI','DANG_HOC') AND EXISTS(SELECT 1 FROM v_dang_ky_dang_hieu_luc v WHERE v.dang_ky_id=d.id)) active,
            (SELECT MIN(h.tu_ngay) FROM hieu_luc_dang_ky h WHERE h.dang_ky_id=d.id AND h.tu_ngay>CURDATE()
                AND (h.den_ngay IS NULL OR h.den_ngay>h.tu_ngay) AND l.trang_thai IN ('CHUAN_BI','DANG_HOC')) upcoming_start,
            c.so_buoi_phai_hoc,c.co_mat,c.di_muon,c.nghi_co_phep,c.nghi_khong_phep,c.ty_le_chuyen_can,
            g.trang_thai grade_state,p.nghe,p.noi,p.doc,p.viet,p.trung_binh,p.nhan_xet
            FROM dang_ky_lop d JOIN lop_hoc l ON l.id=d.lop_hoc_id JOIN khoa_hoc k ON k.id=l.khoa_hoc_id LEFT JOIN lop_hoc lp ON lp.id=l.lop_chinh_id
            LEFT JOIN v_chuyen_can c ON c.dang_ky_id=d.id
            LEFT JOIN bang_diem g ON g.lop_hoc_id=l.id LEFT JOIN v_diem_da_cong_bo p ON p.dang_ky_id=d.id
            WHERE d.hoc_sinh_id=? ORDER BY active DESC,l.ten_lop",[$id]);
        $lessons=$this->q->all("SELECT b.*,l.ten_lop,r.ten_phong,g.ho_ten,a.trang_thai diem_danh FROM dang_ky_lop d
            JOIN lop_hoc l ON l.id=d.lop_hoc_id JOIN buoi_hoc b ON b.lop_hoc_id=l.id
            JOIN phong_hoc r ON r.id=b.phong_hoc_id JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            JOIN giao_vien g ON g.id=p.giao_vien_id LEFT JOIN diem_danh a ON a.buoi_hoc_id=b.id AND a.dang_ky_id=d.id
            WHERE d.hoc_sinh_id=? AND EXISTS(SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id
            AND e.tu_ngay<=DATE(b.bat_dau_luc) AND (e.den_ngay IS NULL OR e.den_ngay>DATE(b.bat_dau_luc)))
            ORDER BY b.bat_dau_luc DESC",[$id]);
        $materials=$this->q->all("SELECT m.*,b.bat_dau_luc,l.ten_lop FROM bai_giang m JOIN buoi_hoc b ON b.id=m.buoi_hoc_id
            JOIN lop_hoc l ON l.id=b.lop_hoc_id JOIN dang_ky_lop d ON d.lop_hoc_id=l.id
            WHERE d.hoc_sinh_id=? AND EXISTS(SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id
            AND e.tu_ngay<=DATE(b.bat_dau_luc) AND (e.den_ngay IS NULL OR e.den_ngay>DATE(b.bat_dau_luc)))
            ORDER BY b.bat_dau_luc DESC",[$id]);
        $assignments=$this->q->all("SELECT a.*,l.ten_lop,l.trang_thai lop_state,n.diem_bai_tap,n.nop_luc,
            EXISTS(SELECT 1 FROM v_dang_ky_dang_hieu_luc v WHERE v.dang_ky_id=d.id) active FROM bai_tap a
            JOIN lop_hoc l ON l.id=a.lop_hoc_id JOIN dang_ky_lop d ON d.lop_hoc_id=l.id
            LEFT JOIN bai_nop n ON n.bai_tap_id=a.id AND n.dang_ky_id=d.id
            WHERE d.hoc_sinh_id=? AND (n.id IS NOT NULL OR EXISTS(SELECT 1 FROM v_dang_ky_dang_hieu_luc v WHERE v.dang_ky_id=d.id))
            ORDER BY a.han_nop_luc DESC",[$id]);
        $this->page('Học tập của tôi',[
            ['links'=>[['Yêu cầu đăng ký, chuyển lớp hoặc ngừng học',self::BASE.'/requests']]],
            ['title'=>'Khóa học của tôi','headers'=>['Lớp','Khóa học','Trình độ','Số buổi dự kiến','Loại lớp','Lớp chính'],
                'rows'=>array_map(static fn($r)=>[$r['ten_lop'],$r['ten_khoa_hoc'],$r['trinh_do'],$r['so_buoi_du_kien'],
                    $r['loai_lop']==='CHINH'?'Lớp chính':'Phụ đạo',$r['ten_lop_chinh']],$classes)],
            ['title'=>'Lớp và chuyên cần','headers'=>['Lớp','Hiệu lực','Buổi phải học','Có mặt','Muộn','Nghỉ phép','Nghỉ không phép','Chuyên cần (%)'],
                'rows'=>array_map(static fn($r)=>[$r['ten_lop'],$r['active']?'Đang đăng ký':($r['upcoming_start']?'Sắp tham gia từ '.$r['upcoming_start']:'Lịch sử'),$r['so_buoi_phai_hoc'],$r['co_mat'],
                    $r['di_muon'],$r['nghi_co_phep'],$r['nghi_khong_phep'],$r['ty_le_chuyen_can']],$classes)],
            ['title'=>'Lịch và điểm danh','headers'=>['Lớp','Buổi','Bắt đầu','Kết thúc','Giáo viên','Phòng','Trạng thái','Học bù cho','Điểm danh'],
                'rows'=>array_map(static fn($b)=>[$b['ten_lop'],($b['noi_dung'] ? $b['noi_dung'].' · ' : '').'Buổi #'.$b['id'],$b['bat_dau_luc'],$b['ket_thuc_luc'],$b['ho_ten'],
                    $b['ten_phong'],$b['trang_thai'],$b['buoi_goc_id']?'Buổi #'.$b['buoi_goc_id']:null,$b['diem_danh']],$lessons)],
            ['title'=>'Điểm cuối lớp','headers'=>['Lớp','Trạng thái','Nghe','Nói','Đọc','Viết','Trung bình','Nhận xét'],
                'rows'=>array_map(static fn($r)=>[$r['ten_lop'],$r['trung_binh']!==null?'Đã công bố':
                    ($r['grade_state']==='DANG_SUA'?'Đang cập nhật':'Chưa có điểm công bố'),
                    ...($r['trung_binh']===null?[null,null,null,null,null,null]:[$r['nghe'],$r['noi'],$r['doc'],$r['viet'],$r['trung_binh'],$r['nhan_xet']])],$classes)],
            ['title'=>'Học liệu','headers'=>['Lớp','Buổi','Tiêu đề','Mô tả','Tệp','Video'],
                'rows'=>array_map(static fn($m)=>[$m['ten_lop'],$m['bat_dau_luc'],$m['tieu_de'],$m['mo_ta'],
                    $m['duong_dan_tep']?[$m['ten_tep_goc'],'/student/material-files/'.$m['id']]:null,
                    $m['lien_ket_video']?['Xem video',$m['lien_ket_video']]:null],$materials)],
            ['title'=>'Bài tập','headers'=>['Lớp','Bài tập','Hạn nộp','Trạng thái','Đã nộp lúc','Điểm'],
                'rows'=>array_map(static fn($a)=>[$a['ten_lop'],[$a['tieu_de'],'/student/assignments/'.$a['id']],
                    $a['han_nop_luc'],match(true) {
                        $a['diem_bai_tap']!==null=>'Đã chấm', $a['nop_luc']!==null=>'Đã nộp',
                        $a['han_nop_luc'] <= date('Y-m-d H:i:s')=>'Quá hạn',
                        !$a['active'] || !in_array($a['lop_state'],['CHUAN_BI','DANG_HOC'],true)=>'Đã đóng',
                        default=>'Cần nộp',
                    },$a['nop_luc'],$a['diem_bai_tap']],$assignments)],
        ]);
    }

    public function requests(): void
    {
        $old=$this->options($this->q->all("SELECT v.dang_ky_id id,CONCAT(l.ma_lop,' · ',l.ten_lop) label
            FROM v_dang_ky_dang_hieu_luc v JOIN lop_hoc l ON l.id=v.lop_hoc_id WHERE v.hoc_sinh_id=? AND l.trang_thai IN ('CHUAN_BI','DANG_HOC')",
            [$this->student()]),'label');
        $targets=$this->options($this->q->all("SELECT id,CONCAT(ma_lop,' · ',ten_lop) label FROM lop_hoc
            WHERE trang_thai IN ('CHUAN_BI','DANG_HOC') ORDER BY ten_lop"),'label');
        $rows=$this->q->all("SELECT y.*,l.ten_lop lop_dich,old.ten_lop lop_cu,JSON_UNQUOTE(JSON_EXTRACT(y.noi_dung,'$.date')) requested,
            COALESCE(JSON_UNQUOTE(JSON_EXTRACT(y.noi_dung,'$.effective')),
                CASE WHEN y.trang_thai='DA_DUYET' THEN (SELECT h.tu_ngay FROM hieu_luc_dang_ky h WHERE h.yeu_cau_id=y.id LIMIT 1) END) effective
            FROM yeu_cau y LEFT JOIN lop_hoc l ON l.id=y.lop_dich_id
            LEFT JOIN dang_ky_lop d ON d.id=y.dang_ky_cu_id LEFT JOIN lop_hoc old ON old.id=d.lop_hoc_id
            WHERE y.nguoi_gui_id=? AND y.loai IN ('DANG_KY_LOP','CHUYEN_LOP','NGUNG_HOC') ORDER BY y.id DESC",
            [$this->actor()]);
        $path=self::BASE.'/requests';
        $this->page('Yêu cầu học vụ',[
            ['links'=>[['Học tập của tôi',self::BASE]]],
            ['headers'=>['Yêu cầu','Lớp cũ','Lớp đích','Ngày gửi','Ngày đề nghị','Ngày hiệu lực','Trạng thái','Phản hồi'],'rows'=>array_map(static fn($r)=>[
                LearningRequests::KINDS[$r['loai']],$r['lop_cu'],$r['lop_dich'],$r['tao_luc'],$r['requested'],$r['effective'],$r['trang_thai'],$r['phan_hoi']],$rows)],
            ['title'=>'Gửi yêu cầu','text'=>'Chọn lớp đích khi đăng ký hoặc chuyển lớp. Chọn lớp đang học khi chuyển lớp hoặc ngừng học.',
                'forms'=>[['action'=>$path,'fields'=>[
                    ['kind','Loại yêu cầu','select',null,array_slice(LearningRequests::KINDS,0,3,true),true],
                    ['old','Lớp đang học','select',null,$old],['target','Lớp đích','select',null,$targets],
                    ['date','Ngày đề nghị','date',date('Y-m-d'),null,true],['note','Lý do','textarea',null,null,true],
                ],'buttons'=>[['Gửi giáo vụ']]]]],
        ]);
    }

    public function sendRequest(): void
    {
        $this->change(fn ()=>$this->requests->student($this->user(),$_POST),self::BASE.'/requests','Đã gửi giáo vụ.');
    }

    public function assignment(int $id): void
    {
        $a=$this->assignments->get($id);
        $reg=$this->assignments->registration($a,$this->user());
        $n=$this->q->run('SELECT * FROM bai_nop WHERE bai_tap_id=? AND dang_ky_id=?',[$id,$reg])->fetch();
        $group=$this->q->row('SELECT trang_thai FROM lop_hoc WHERE id=?',[$a['lop_hoc_id']]);
        $active=(bool)$this->q->scalar('SELECT 1 FROM v_dang_ky_dang_hieu_luc WHERE dang_ky_id=?',[$reg]);
        $open=in_array($group['trang_thai'],['CHUAN_BI','DANG_HOC'],true);
        $links=[['Học tập của tôi',self::BASE]];
        if ($a['duong_dan_tep']) { $links[]=['Tải tài liệu bài tập','/student/assignment-files/'.$id]; }
        $blocks=[['text'=>$a['noi_dung']."\nHạn nộp: ".$a['han_nop_luc'],'links'=>$links]];
        if ($n) {
            $blocks[]=['title'=>'Bài đã nộp','text'=>'Nộp lúc '.$n['nop_luc'].' · Điểm '.($n['diem_bai_tap'] ?? 'chưa chấm')
                ."\n".($n['nhan_xet'] ?? ''),'links'=>[[$n['ten_tep_goc'],'/student/submission-files/'.$n['id']]]];
        }
        if ($active && $open && date('Y-m-d H:i:s')<$a['han_nop_luc']) {
            $blocks[]=['title'=>$n?'Thay bài':'Nộp bài','text'=>$n?'Bản mới sẽ thay tệp và kết quả chấm của bản cũ.':null,
                'forms'=>[['action'=>'/student/assignments/'.$id,'upload'=>true,'fields'=>[['file','Tệp bài làm','file',null,null,true]],
                'buttons'=>[[$n?'Thay bài':'Nộp bài']]]]];
        } else {
            $blocks[]=['text'=>!$active || !$open?'Đăng ký hoặc lớp đã kết thúc.':'Đã hết hạn nộp.'];
        }
        $this->page($a['tieu_de'],$blocks);
    }

    public function submit(int $id): void
    {
        $this->change(fn ()=>$this->assignments->submit($id,$this->user(),$_FILES['file'] ?? null),
            '/student/assignments/'.$id,'Đã lưu bài nộp.');
    }

    public function materialFile(int $id): never { $this->materials->download($id,$this->user()); }
    public function assignmentFile(int $id): never { $this->assignments->download($id,$this->user(),false); }
    public function submissionFile(int $id): never { $this->assignments->download($id,$this->user(),true); }

    private function student(): int { return (int)$this->user()['hoc_sinh_id']; }
}
