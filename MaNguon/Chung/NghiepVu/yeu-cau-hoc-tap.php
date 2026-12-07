<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Requests;

use SongKEdu\GiaoVienHocSinh\Scheduling\TeachingChanges;
use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\{Audit\Audit, Classes\ClassService, Enrollments\EnrollmentService};
use SongKEdu\GiaoVienHocSinh\{Attendance\AttendanceService, Gradebooks\GradebookService};

final class LearningRequests
{
    public const KINDS = [
        'DANG_KY_LOP'=>'Đăng ký lớp','CHUYEN_LOP'=>'Chuyển lớp','NGUNG_HOC'=>'Ngừng học',
        'MO_DIEM_DANH'=>'Mở lại điểm danh','MO_BANG_DIEM'=>'Mở lại bảng điểm','DOI_LICH_DAY'=>'Thay đổi lịch dạy',
    ];

    public function __construct(private Queries $q, private ClassService $classes, private EnrollmentService $enrollment,
        private AttendanceService $attendance, private GradebookService $grades, private TeachingChanges $teachingChanges) {}

    public function student(array $user, array $data): void
    {
        $kind = $data['kind'] ?? null;
        Input::check(in_array($kind,['DANG_KY_LOP','CHUYEN_LOP','NGUNG_HOC'],true),'Loại yêu cầu không hợp lệ.');
        $student = (int)$user['hoc_sinh_id'];
        $old = $kind==='DANG_KY_LOP' ? null : Input::number($data['old'] ?? null,'Đăng ký hiện tại');
        $target = $kind==='NGUNG_HOC' ? null : Input::number($data['target'] ?? null,'Lớp đích');
        $day = Input::date($data['date'] ?? null,true);
        $note = Input::text($data['note'] ?? null,'lý do',500);
        $this->q->atomic(function () use ($user,$kind,$student,$old,$target,$day,$note): void {
            $this->q->row('SELECT id FROM hoc_sinh WHERE id=? FOR UPDATE',[$student]);
            if ($old!==null) {
                Input::check((bool)$this->q->scalar('SELECT 1 FROM v_dang_ky_dang_hieu_luc WHERE dang_ky_id=? AND hoc_sinh_id=?',[$old,$student]),
                    'Đăng ký không thuộc hồ sơ hoặc đã hết hiệu lực.');
            }
            if ($target!==null) { $this->classes->open($target); }
            Input::check(!$this->q->scalar("SELECT 1 FROM yeu_cau WHERE hoc_sinh_id=? AND loai=? AND dang_ky_cu_id<=>?
                AND lop_dich_id<=>? AND trang_thai='CHO_XU_LY'",[$student,$kind,$old,$target]),'Đã có yêu cầu tương tự đang chờ.');
            $this->q->run('INSERT INTO yeu_cau(loai,nguoi_gui_id,hoc_sinh_id,dang_ky_cu_id,lop_dich_id,noi_dung)
                VALUES(?,?,?,?,?,?)',[$kind,$user['id'],$student,$old,$target,json_encode(['date'=>$day,'note'=>$note],JSON_THROW_ON_ERROR)]);
        });
    }

    public function reopen(string $kind, int $target, array $user, array $data): void
    {
        $note = Input::text($data['note'] ?? null,'lý do',500);
        $lesson = $kind==='MO_DIEM_DANH' ? $this->attendance->owned($target,$user) : null;
        $class = $lesson===null ? $target : (int)$lesson['lop_hoc_id'];
        $this->q->atomic(function () use ($kind,$target,$class,$user,$note,$lesson): void {
            $this->classes->open($class,true);
            if ($lesson!==null) {
                $row = $this->attendance->owned($target,$user,true);
                Input::check($row['trang_thai']!=='DA_HUY' && substr($row['bat_dau_luc'],0,10)<date('Y-m-d')
                    && !$this->attendance->canWrite($row,(int)$user['id']),'Buổi chưa tới thời điểm cần mở lại.');
                $field='buoi_hoc_id';
                $reference=$target;
            } else {
                $this->grades->owned($class,$user);
                $row=$this->grades->book($class,true);
                Input::check($row['trang_thai']!=='NHAP' && !$this->grades->canWrite($row,(int)$user['id']),'Bảng điểm đang có quyền sửa.');
                $field='bang_diem_id';
                $reference=(int)$row['id'];
            }
            Input::check(!$this->q->scalar("SELECT 1 FROM yeu_cau WHERE $field=? AND loai=? AND trang_thai='CHO_XU_LY'",
                [$reference,$kind]),'Đã có yêu cầu mở lại đang chờ.');
            $this->q->run("INSERT INTO yeu_cau(loai,nguoi_gui_id,giao_vien_id,$field,noi_dung) VALUES(?,?,?,?,?)",
                [$kind,$user['id'],$user['giao_vien_id'],$reference,json_encode(['note'=>$note],JSON_THROW_ON_ERROR)]);
        });
    }

    public function review(int $id, int $actor, array $input): void
    {
        $decision = $input['decision'] ?? null;
        Input::check(in_array($decision,['approve','reject'],true),'Chọn cách xử lý.');
        $reason = Input::text($input['reason'] ?? null,'lý do hoặc ghi chú',500,$decision==='reject');
        $this->q->atomic(function () use ($id,$actor,$input,$decision,$reason): void {
            $r = $this->get($id,true);
            Input::check($r['trang_thai']==='CHO_XU_LY','Yêu cầu đã được xử lý.');
            $payload = json_decode($r['noi_dung'],true,512,JSON_THROW_ON_ERROR);
            if ($decision==='approve') {
                if ($r['loai']==='DOI_LICH_DAY') {
                    $payload = $this->teachingChanges->apply($r,$input,$actor);
                } elseif (str_starts_with($r['loai'],'MO_')) {
                    $this->openWindow($r);
                } else {
                    $date = Input::date($input['date'] ?? null,true);
                    $this->enrollment->apply($r['loai'],(int)$r['hoc_sinh_id'],
                        $r['dang_ky_cu_id']===null?null:(int)$r['dang_ky_cu_id'],
                        $r['lop_dich_id']===null?null:(int)$r['lop_dich_id'],$date,$actor,$id);
                    $payload['effective'] = $date;
                }
            }
            $this->q->run('UPDATE yeu_cau SET trang_thai=?,nguoi_xu_ly_id=?,xu_ly_luc=NOW(),phan_hoi=?,noi_dung=? WHERE id=?',
                [$decision==='approve'?'DA_DUYET':'TU_CHOI',$actor,$reason,json_encode($payload,JSON_THROW_ON_ERROR),$id]);
            Audit::write($this->q,$actor,$decision==='approve'?'DUYET_YEU_CAU':'TU_CHOI_YEU_CAU','yeu_cau',$id,$reason);
        });
    }

    public function get(int $id, bool $lock=false): array
    {
        return $this->q->row("SELECT * FROM yeu_cau WHERE id=? AND loai IN ('DANG_KY_LOP','CHUYEN_LOP','NGUNG_HOC','MO_DIEM_DANH','MO_BANG_DIEM','DOI_LICH_DAY')"
            .($lock?' FOR UPDATE':''),[$id],'Không tìm thấy yêu cầu học vụ.');
    }

    private function openWindow(array $r): void
    {
        $user = $this->q->row("SELECT id,giao_vien_id FROM tai_khoan WHERE id=? AND vai_tro='GIAO_VIEN' AND trang_thai='HOAT_DONG'",
            [$r['nguoi_gui_id']]);
        if ($r['loai']==='MO_DIEM_DANH') {
            $lesson = $this->attendance->owned((int)$r['buoi_hoc_id'],$user);
            $this->classes->open((int)$lesson['lop_hoc_id'],true);
            $lesson = $this->attendance->owned((int)$r['buoi_hoc_id'],$user,true);
            Input::check($lesson['trang_thai']!=='DA_HUY' && substr($lesson['bat_dau_luc'],0,10)<date('Y-m-d')
                && !$this->attendance->canWrite($lesson,(int)$user['id']),'Buổi học không đủ điều kiện mở lại.');
        } else {
            $book = $this->q->row('SELECT * FROM bang_diem WHERE id=?',[$r['bang_diem_id']]);
            $this->classes->open((int)$book['lop_hoc_id'],true);
            $this->grades->owned((int)$book['lop_hoc_id'],$user);
            $book=$this->grades->book((int)$book['lop_hoc_id'],true);
            Input::check($book['trang_thai']!=='NHAP' && !$this->grades->canWrite($book,(int)$user['id']),'Bảng điểm đang có quyền sửa.');
            $this->q->run("UPDATE bang_diem SET trang_thai='DANG_SUA' WHERE id=?",[$book['id']]);
        }
        $this->q->run('INSERT INTO dot_mo_lai(yeu_cau_id,buoi_hoc_id,bang_diem_id,nguoi_duoc_sua_id,mo_luc)
            VALUES(?,?,?,?,NOW())',[$r['id'],$r['buoi_hoc_id'],$r['bang_diem_id'],$user['id']]);
    }
}
