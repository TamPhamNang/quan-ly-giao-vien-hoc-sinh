<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Gradebooks;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\{Audit\Audit, Classes\ClassService, Enrollments\EnrollmentService};

final class GradebookService
{
    public const SKILLS = ['nghe'=>'Nghe','noi'=>'Nói','doc'=>'Đọc','viet'=>'Viết'];

    public function __construct(private Queries $q, private ClassService $classes, private EnrollmentService $enrollment) {}

    public function owned(int $class, array $user, bool $lock=false): array
    {
        $group = $this->classes->get($class,$lock);
        Input::check((int)$group['gv_tong_hop_id']===(int)$user['giao_vien_id'],'Bạn không phụ trách bảng điểm lớp này.');
        return $group;
    }

    public function book(int $class, bool $lock=false): array
    {
        return $this->q->row('SELECT * FROM bang_diem WHERE lop_hoc_id=?' . ($lock?' FOR UPDATE':''),[$class]);
    }

    public function canWrite(array $book, int $actor): bool
    {
        return $book['trang_thai']==='NHAP' || ($book['trang_thai']==='DANG_SUA'
            && (bool)$this->q->scalar('SELECT 1 FROM v_dot_mo_lai_con_han WHERE bang_diem_id=? AND nguoi_duoc_sua_id=?',[$book['id'],$actor]));
    }

    public function save(int $class, array $user, array $data): void
    {
        $this->q->atomic(function () use ($class,$user,$data): void {
            $this->classes->open($class,true);
            $this->owned($class,$user);
            $book = $this->book($class,true);
            if ($book['id']===null) {
                $this->q->run('INSERT INTO bang_diem(lop_hoc_id) VALUES(?)',[$class]);
                $book['id']=$this->q->id();
            }
            $actor = (int)$user['id'];
            Input::check($this->canWrite($book,$actor),'Bảng điểm đã khóa. Hãy gửi yêu cầu mở lại.');
            $mode = $data['mode'] ?? '';
            Input::check(in_array($mode,['save','publish'],true),'Thao tác bảng điểm không hợp lệ.');
            $rows = $data['grade'] ?? [];
            Input::check(is_array($rows),'Điểm không hợp lệ.');
            foreach ($rows as $id=>$fields) {
                $registration = Input::number($id,'Đăng ký lớp');
                Input::check(is_array($fields) && (bool)$this->q->scalar('SELECT 1 FROM dang_ky_lop WHERE id=? AND lop_hoc_id=?',
                    [$registration,$class]),'Học sinh không thuộc lớp.');
                $scores = [];
                foreach (self::SKILLS as $key=>$label) {
                    $scores[] = Input::decimal($fields[$key] ?? null,1,9,1,true);
                }
                $comment = Input::text($fields['review'] ?? null,'nhận xét',3000,false);
                $this->q->run('INSERT INTO ket_qua_hoc_tap(bang_diem_id,lop_hoc_id,dang_ky_id,nghe,noi,doc,viet,nhan_xet)
                    VALUES(?,?,?,?,?,?,?,?) AS newrow ON DUPLICATE KEY UPDATE nghe=newrow.nghe,noi=newrow.noi,
                    doc=newrow.doc,viet=newrow.viet,nhan_xet=newrow.nhan_xet',[$book['id'],$class,$registration,...$scores,$comment]);
            }
            if ($mode==='publish') {
                $last = $this->q->scalar("SELECT DATE(MAX(bat_dau_luc)) FROM buoi_hoc WHERE lop_hoc_id=? AND trang_thai='HOAN_TAT'",[$class]);
                Input::check(is_string($last),'Cần ít nhất một buổi đã học để công bố bảng điểm.');
                foreach ($this->enrollment->roster($class,$last) as $student) {
                    Input::check((bool)$this->q->scalar('SELECT 1 FROM ket_qua_hoc_tap WHERE dang_ky_id=?
                        AND nghe IS NOT NULL AND noi IS NOT NULL AND doc IS NOT NULL AND viet IS NOT NULL',[$student['id']]),
                        'Thiếu bốn kỹ năng cho ' . $student['ho_ten'] . '.');
                }
                $this->q->run("UPDATE bang_diem SET trang_thai='DA_CONG_BO',cong_bo_luc=NOW(),nguoi_cong_bo_id=? WHERE id=?",[$actor,$book['id']]);
            }
            Audit::write($this->q,$actor,$mode==='publish'?'CONG_BO_DIEM':'LUU_BANG_DIEM','bang_diem',(int)$book['id']);
        });
    }
}
