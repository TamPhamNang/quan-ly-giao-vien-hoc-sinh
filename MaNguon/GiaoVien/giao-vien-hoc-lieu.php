<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Teacher\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries, WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\GiaoVienHocSinh\{Assignments\AssignmentService, Attendance\AttendanceService, LearningMaterials\MaterialService};

final class ContentController extends WorkspaceController
{
    public function __construct(AuthService $auth,Queries $q,private AttendanceService $attendance,
        private MaterialService $materials,private AssignmentService $assignments) { parent::__construct($auth,$q); }

    public function materials(int $id): void
    {
        $lesson=$this->attendance->owned($id,$this->user());
        $path='/teacher/lessons/'.$id.'/materials';
        $group=$this->q->row('SELECT * FROM lop_hoc WHERE id=?',[$lesson['lop_hoc_id']]);
        $canWrite=$lesson['trang_thai']==='HOAN_TAT' && in_array($group['trang_thai'],['CHUAN_BI','DANG_HOC'],true);
        $rows=$this->q->all('SELECT * FROM bai_giang WHERE buoi_hoc_id=? ORDER BY dang_luc DESC',[$id]);
        $blocks=[['links'=>[['Điểm danh','/teacher/lessons/'.$id],['Lịch dạy','/teacher/teaching']]]];
        foreach ($rows as $row) {
            $links=[];
            if ($row['duong_dan_tep']) { $links[]=[$row['ten_tep_goc'],'/teacher/material-files/'.$row['id']]; }
            if ($row['lien_ket_video']) { $links[]=['Xem video',$row['lien_ket_video']]; }
            $block=['title'=>$row['tieu_de'],'text'=>$row['mo_ta'],'links'=>$links];
            if ($canWrite && (int)$row['nguoi_dang_id']===$this->actor()) {
                $block['forms']=[$this->materialForm($path,$row),
                    ['action'=>$path,'fields'=>[['material','','hidden',$row['id']]],'buttons'=>[['Xóa học liệu','mode','delete']]]];
            }
            $blocks[]=$block;
        }
        if ($canWrite) { $blocks[]=['title'=>'Thêm học liệu','popup'=>true,'forms'=>[$this->materialForm($path,[])]]; }
        if (!$rows && !$canWrite) { $blocks[]=['text'=>'Chưa có học liệu.']; }
        $this->page('Học liệu buổi #'.$id,$blocks);
    }

    public function saveMaterial(int $id): void
    {
        $this->change(function () use ($id): void {
            $target=($_POST['material'] ?? '')===''?null:Input::number($_POST['material'],'Học liệu');
            if (($_POST['mode'] ?? '')==='delete') {
                Input::check($target!==null,'Học liệu không hợp lệ.');
                $this->materials->delete($id,$target,$this->user());
                return;
            }
            $this->materials->save($id,$target,$this->user(),$_POST,$_FILES['file'] ?? null);
        },'/teacher/lessons/'.$id.'/materials');
    }

    public function classAssignments(int $id): void
    {
        $group=$this->q->row('SELECT l.* FROM lop_hoc l WHERE l.id=? AND EXISTS(SELECT 1 FROM phan_cong_giang_day p
            WHERE p.giao_vien_id=? AND p.lop_hoc_id=l.id)',[$id,$this->user()['giao_vien_id']],'Bạn không được phân công lớp này.');
        $rows=$this->q->all('SELECT a.* FROM bai_tap a JOIN phan_cong_giang_day p ON p.id=a.phan_cong_id
            WHERE a.lop_hoc_id=? AND p.giao_vien_id=? ORDER BY a.giao_luc DESC',[$id,$this->user()['giao_vien_id']]);
        $blocks=[['links'=>[['Lớp và lịch dạy','/teacher/teaching']]],
            ['headers'=>['Bài tập của tôi','Hạn nộp'],'rows'=>array_map(static fn ($a)=>[
                [$a['tieu_de'],'/teacher/assignments/'.$a['id']],$a['han_nop_luc']],$rows)]];
        if (in_array($group['trang_thai'],['CHUAN_BI','DANG_HOC'],true)) {
            $blocks[]=['title'=>'Giao bài','popup'=>true,'forms'=>[$this->assignmentForm('/teacher/classes/'.$id.'/assignments',[])]];
        }
        $this->page('Bài tập · '.$group['ten_lop'],$blocks);
    }

    public function createAssignment(int $id): void
    {
        $this->change(fn ()=>'/teacher/assignments/'.$this->assignments->save(null,$this->user(),['class'=>$id]+$_POST,$_FILES['file'] ?? null),
            '/teacher/classes/'.$id.'/assignments');
    }

    public function assignment(int $id): void
    {
        $a=$this->assignments->get($id);
        $this->assignments->owns($a,$this->user());
        $path='/teacher/assignments/'.$id;
        $group=$this->q->row('SELECT * FROM lop_hoc WHERE id=?',[$a['lop_hoc_id']]);
        $open=in_array($group['trang_thai'],['CHUAN_BI','DANG_HOC'],true);
        $links=[['Về danh sách','/teacher/classes/'.$a['lop_hoc_id'].'/assignments']];
        if ($a['duong_dan_tep']) { $links[]=['Tải tài liệu bài tập','/teacher/assignment-files/'.$id]; }
        $blocks=[['text'=>$a['noi_dung']."\nHạn nộp: ".$a['han_nop_luc'],'links'=>$links]];
        $submissions=$this->q->all('SELECT n.*,s.ho_ten FROM bai_nop n JOIN dang_ky_lop d ON d.id=n.dang_ky_id
            JOIN hoc_sinh s ON s.id=d.hoc_sinh_id WHERE n.bai_tap_id=? ORDER BY s.ho_ten',[$id]);
        foreach ($submissions as $n) {
            $block=['title'=>$n['ho_ten'],'text'=>'Nộp lúc '.$n['nop_luc'].' · Điểm '.($n['diem_bai_tap'] ?? 'chưa chấm'),
                'links'=>[[$n['ten_tep_goc'],'/teacher/submission-files/'.$n['id']]]];
            if ($open) {
                $block['forms']=[['action'=>'/teacher/submissions/'.$n['id'].'/grade','fields'=>[
                    ['version','','hidden',hash('sha256',$n['duong_dan_tep'])],['score','Điểm (0 đến 10)','text',$n['diem_bai_tap'],null,true],
                    ['review','Nhận xét','textarea',$n['nhan_xet']],
                ],'buttons'=>[['Lưu điểm']]]];
            }
            $blocks[]=$block;
        }
        if (!$submissions) { $blocks[]=['text'=>'Chưa có bài nộp.']; }
        if ($open && $a['han_nop_luc']>date('Y-m-d H:i:s')) {
            $blocks[]=['title'=>'Sửa bài tập','popup'=>true,'forms'=>[$this->assignmentForm($path,$a)]];
        }
        if ($open && !$submissions) {
            $blocks[]=['forms'=>[['action'=>$path,'buttons'=>[['Xóa bài tập','mode','delete']]]]];
        }
        $this->page($a['tieu_de'],$blocks);
    }

    public function updateAssignment(int $id): void
    {
        $this->change(function () use ($id): ?string {
            if (($_POST['mode'] ?? '')==='delete') {
                return '/teacher/classes/'.$this->assignments->delete($id,$this->user()).'/assignments';
            }
            $this->assignments->save($id,$this->user(),$_POST,$_FILES['file'] ?? null);
            return null;
        },'/teacher/assignments/'.$id);
    }

    public function grade(int $id): void
    {
        $submission=$this->q->row('SELECT bai_tap_id FROM bai_nop WHERE id=?',[$id]);
        $this->change(fn ()=>$this->assignments->grade($id,$this->user(),$_POST),'/teacher/assignments/'.$submission['bai_tap_id']);
    }

    public function materialFile(int $id): never { $this->materials->download($id,$this->user()); }
    public function assignmentFile(int $id): never { $this->assignments->download($id,$this->user(),false); }
    public function submissionFile(int $id): never { $this->assignments->download($id,$this->user(),true); }

    private function assignmentForm(string $path,array $row): array
    {
        return ['action'=>$path,'upload'=>true,'fields'=>[
            ['title','Tiêu đề','text',$row['tieu_de'] ?? null,null,true],
            ['description','Nội dung bài','textarea',$row['noi_dung'] ?? null,null,true],
            ['deadline','Hạn nộp','datetime-local',isset($row['han_nop_luc'])?str_replace(' ','T',substr($row['han_nop_luc'],0,16)):null,null,true],
            ['file','Tệp tài liệu (không bắt buộc)','file'],
        ],'buttons'=>[[$row?'Lưu bài tập':'Giao bài']]];
    }

    private function materialForm(string $path,array $row): array
    {
        return ['action'=>$path,'upload'=>true,'fields'=>[
            ['material','','hidden',$row['id'] ?? ''],['title','Tiêu đề','text',$row['tieu_de'] ?? null,null,true],
            ['description','Mô tả','textarea',$row['mo_ta'] ?? null],['video','Liên kết video','url',$row['lien_ket_video'] ?? null],
            ['file','Tệp tài liệu','file'],
        ],'buttons'=>[[$row?'Lưu học liệu':'Đăng học liệu']]];
    }
}
