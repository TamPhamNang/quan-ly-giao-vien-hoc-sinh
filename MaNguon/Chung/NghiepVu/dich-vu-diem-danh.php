<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Attendance;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\{Classes\ClassService, Enrollments\EnrollmentService, Audit\Audit};
use SongKEdu\GiaoVienHocSinh\Scheduling\ScheduleService;

final class AttendanceService
{
    public const STATES = ['CO_MAT'=>'Có mặt','DI_MUON'=>'Đi muộn','NGHI_CO_PHEP'=>'Nghỉ có phép','NGHI_KHONG_PHEP'=>'Nghỉ không phép'];

    public function __construct(private Queries $q, private ClassService $classes,
        private ScheduleService $schedule, private EnrollmentService $enrollment) {}

    public function owned(int $id, array $user, bool $lock=false): array
    {
        $lesson = $this->schedule->lesson($id,$lock);
        Input::check((int)$lesson['giao_vien_id']===(int)$user['giao_vien_id'],'Bạn không được phân công buổi này.');
        return $lesson;
    }

    public function canWrite(array $lesson, int $actor): bool
    {
        $now = date('Y-m-d H:i:s');
        if ($lesson['trang_thai']==='DA_HUY' || $now < $lesson['bat_dau_luc']) { return false; }
        return substr($now,0,10)===substr($lesson['bat_dau_luc'],0,10)
            || (bool)$this->q->scalar('SELECT 1 FROM v_dot_mo_lai_con_han WHERE buoi_hoc_id=? AND nguoi_duoc_sua_id=?',[$lesson['id'],$actor]);
    }

    public function save(int $id, array $user, array $data): void
    {
        $initial = $this->owned($id,$user);
        $this->q->atomic(function () use ($id,$user,$data,$initial): void {
            $this->classes->open((int)$initial['lop_hoc_id'],true);
            $lesson = $this->owned($id,$user,true);
            $actor = (int)$user['id'];
            Input::check($this->canWrite($lesson,$actor),'Ngoài thời gian điểm danh. Nếu đã qua ngày học, hãy gửi yêu cầu mở lại.');
            $mode = $data['mode'] ?? '';
            Input::check(in_array($mode,['save','finish'],true),'Thao tác điểm danh không hợp lệ.');
            $statuses = $data['status'] ?? [];
            $notes = $data['note'] ?? [];
            Input::check(is_array($statuses) && is_array($notes),'Dữ liệu điểm danh không hợp lệ.');
            $roster = $this->enrollment->roster((int)$lesson['lop_hoc_id'],substr($lesson['bat_dau_luc'],0,10));
            foreach ($roster as $student) {
                $registration = $student['id'];
                $status = $statuses[$registration] ?? '';
                if ($status==='' && $mode==='save') { continue; }
                Input::check(is_string($status) && isset(self::STATES[$status]),'Chọn trạng thái đầy đủ trước khi chốt.');
                $note = Input::text($notes[$registration] ?? null,'ghi chú điểm danh',255,false);
                $this->q->run('INSERT INTO diem_danh(lop_hoc_id,buoi_hoc_id,dang_ky_id,trang_thai,ghi_chu,nguoi_ghi_id,ghi_luc)
                    VALUES(?,?,?,?,?,?,NOW()) AS newrow ON DUPLICATE KEY UPDATE trang_thai=newrow.trang_thai,
                    ghi_chu=newrow.ghi_chu,nguoi_ghi_id=newrow.nguoi_ghi_id,ghi_luc=NOW()',
                    [$lesson['lop_hoc_id'],$id,$registration,$status,$note,$actor]);
            }
            if ($mode==='finish') {
                Input::check(date('Y-m-d H:i:s') >= $lesson['ket_thuc_luc'],'Chỉ chốt sau giờ kết thúc buổi.');
                $this->q->run("UPDATE buoi_hoc SET trang_thai='HOAN_TAT',chot_diem_danh_luc=NOW() WHERE id=?",[$id]);
            }
            Audit::write($this->q,$actor,$mode==='finish'?'CHOT_DIEM_DANH':'LUU_DIEM_DANH','buoi_hoc',$id);
        });
    }
}
