<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Scheduling;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\Classes\ClassService;
use SongKEdu\HocVu\Audit\Audit;

final class ScheduleService
{
    public function __construct(private Queries $q, private ClassService $classes) {}

    public function lesson(int $id, bool $lock = false): array
    {
        return $this->q->row("SELECT b.*,p.giao_vien_id FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            WHERE b.id=?" . ($lock ? ' FOR UPDATE' : ''), [$id], 'Không tìm thấy buổi học.');
    }

    public function generate(int $classId, array $data, int $actor): void
    {
        $date = new \DateTimeImmutable(Input::date($data['date'] ?? null,true));
        $count = Input::number($data['count'] ?? null,'Số buổi',1,120);
        $days = $data['days'] ?? [];
        Input::check(is_array($days) && $days && count($days)<=7, 'Hãy chọn thứ học trong tuần.');
        $days = array_map(static fn ($value) => Input::number($value,'Thứ trong tuần',1,7),$days);
        $this->q->atomic(function () use ($classId,$data,$actor,$date,$count,$days): void {
            $class = $this->classes->open($classId,true);
            $first = null;
            for ($created=0; $created<$count; $date=$date->modify('+1 day')) {
                if (!in_array((int) $date->format('N'),$days,true)) { continue; }
                $day = $date->format('Y-m-d');
                $start = $day.'T'.Input::text($data['starts'] ?? null,'giờ bắt đầu',5);
                $end = $day.'T'.Input::text($data['ends'] ?? null,'giờ kết thúc',5);
                $id = $this->write($class,$data,$start,$end);
                $first ??= $id;
                $created++;
            }
            Audit::write($this->q,$actor,'SINH_LICH','buoi_hoc',$first,"$count buổi");
        });
    }

    public function change(int $id, array $data, int $actor): void
    {
        $original = $this->lesson($id);
        $this->q->atomic(function () use ($id,$data,$actor,$original): void {
            $class = $this->classes->open((int)$original['lop_hoc_id'],true);
            $lesson = $this->lesson($id,true);
            Input::check($lesson['trang_thai']==='DA_LEN_LICH' && $lesson['bat_dau_luc']>date('Y-m-d H:i:s'),
                'Chỉ được đổi hoặc hủy buổi chưa diễn ra.');
            $mode = $data['mode'] ?? '';
            if ($mode === 'edit') {
                $this->write($class,$data,$data['start'] ?? null,$data['end'] ?? null,$id);
                $this->recordChange($actor,'DOI_BUOI',$lesson,$this->lesson($id));
                return;
            }
            Input::check(in_array($mode,['cancel','makeup'],true),'Thao tác lịch không hợp lệ.');
            $reason = Input::text($data['reason'] ?? null,'lý do hủy',255);
            $this->q->run("UPDATE buoi_hoc SET trang_thai='DA_HUY',ly_do_huy=? WHERE id=?",[$reason,$id]);
            $replacement = $mode==='makeup' ? $this->write($class,$data,$data['start'] ?? null,$data['end'] ?? null,null,$id) : null;
            $this->recordChange($actor,$replacement?'HUY_VA_BU':'HUY_BUOI',$lesson,$replacement?$this->lesson($replacement):null,$reason);
        });
    }

    public function impact(int $id): array
    {
        $lesson=$this->q->row('SELECT b.bat_dau_luc,b.ket_thuc_luc,b.lop_hoc_id,g.ho_ten,r.ten_phong
            FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            JOIN giao_vien g ON g.id=p.giao_vien_id JOIN phong_hoc r ON r.id=b.phong_hoc_id WHERE b.id=?',[$id]);
        $registrations=$this->q->all('SELECT s.id,s.ho_ten,h.tu_ngay,h.den_ngay FROM dang_ky_lop d
            JOIN hoc_sinh s ON s.id=d.hoc_sinh_id JOIN hieu_luc_dang_ky h ON h.dang_ky_id=d.id
            WHERE d.lop_hoc_id=? ORDER BY s.ho_ten',[$lesson['lop_hoc_id']]);
        return ['original'=>$lesson,'students'=>$registrations];
    }

    private function recordChange(int $actor, string $action, array $before, ?array $after, ?string $reason=null): void
    {
        $summarize = function (array $lesson): array {
            $names = $this->q->row('SELECT g.ho_ten,r.ten_phong FROM giao_vien g CROSS JOIN phong_hoc r WHERE g.id=? AND r.id=?',
                [$lesson['giao_vien_id'],$lesson['phong_hoc_id']]);
            return ['id'=>$lesson['id'],'start'=>$lesson['bat_dau_luc'],'end'=>$lesson['ket_thuc_luc'],
                'teacher'=>$names['ho_ten'],'room'=>$names['ten_phong'],'teacher_id'=>$lesson['giao_vien_id']];
        };
        $original = $summarize($before);
        $updated = $after ? $summarize($after) : null;
        if ($action==='DOI_BUOI' && $original===$updated) { return; }
        $this->q->run("INSERT INTO nhat_ky_thay_doi(nguoi_thuc_hien_id,hanh_dong,bang_doi_tuong,doi_tuong_id,du_lieu_truoc,du_lieu_sau,ly_do)
            VALUES(?,?,'buoi_hoc',?,?,?,?)",[$actor,$action,$before['id'],json_encode($original,JSON_THROW_ON_ERROR),
                $updated ? json_encode($updated,JSON_THROW_ON_ERROR) : null,$reason]);
    }

    private function write(array $class, array $data, mixed $start, mixed $end, ?int $id=null, ?int $original=null): int
    {
        $start = Input::datetime($start);
        $end = Input::datetime($end);
        $day = substr($start,0,10);
        Input::check($start > date('Y-m-d H:i:s') && $end > $start && str_starts_with($end,$day),
            'Chọn buổi trong tương lai với giờ kết thúc sau giờ bắt đầu cùng ngày.');
        $assignment = Input::number($data['assignment'] ?? null,'Phân công');
        $room = Input::number($data['room'] ?? null,'Phòng');
        $classId = (int)$class['id'];
        $person = $this->q->row("SELECT p.*,g.trang_thai FROM phan_cong_giang_day p JOIN giao_vien g ON g.id=p.giao_vien_id
            WHERE p.id=? AND p.lop_hoc_id=? FOR UPDATE",[$assignment,$classId],'Phân công không thuộc lớp.');
        $space = $this->q->row('SELECT * FROM phong_hoc WHERE id=? FOR UPDATE',[$room]);
        Input::check($person['trang_thai']==='DANG_LAM_VIEC' && $person['tu_ngay'] <= $day
            && ($person['den_ngay']===null || $day<$person['den_ngay']), 'Giáo viên không có phân công hiệu lực ngày này.');
        Input::check($space['trang_thai']==='SAN_SANG' && (int)$space['suc_chua'] >= (int)$class['si_so_toi_da'],
            'Phòng đang tạm ngừng hoặc thiếu sức chứa.');
        Input::check(!$this->q->scalar("SELECT b.id FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            WHERE b.id<>? AND b.trang_thai<>'DA_HUY' AND b.bat_dau_luc<? AND b.ket_thuc_luc>?
            AND (b.lop_hoc_id=? OR b.phong_hoc_id=? OR p.giao_vien_id=?) LIMIT 1 FOR UPDATE",
            [$id??0,$end,$start,$classId,$room,$person['giao_vien_id']]), 'Lịch trùng lớp, phòng hoặc giáo viên.');
        Input::check(!$this->q->scalar("SELECT 1 FROM dang_ky_lop own
            JOIN hieu_luc_dang_ky h ON h.dang_ky_id=own.id AND h.tu_ngay<=? AND (h.den_ngay IS NULL OR h.den_ngay>?)
            JOIN dang_ky_lop other ON other.hoc_sinh_id=own.hoc_sinh_id AND other.lop_hoc_id<>own.lop_hoc_id
            JOIN hieu_luc_dang_ky o ON o.dang_ky_id=other.id AND o.tu_ngay<=? AND (o.den_ngay IS NULL OR o.den_ngay>?)
            JOIN buoi_hoc b ON b.lop_hoc_id=other.lop_hoc_id AND b.trang_thai<>'DA_HUY'
                AND b.bat_dau_luc<? AND b.ket_thuc_luc>? WHERE own.lop_hoc_id=? LIMIT 1",
            [$day,$day,$day,$day,$end,$start,$classId]), 'Lịch trùng với một lớp khác của học sinh đã đăng ký.');
        $content = Input::text($data['content'] ?? null,'nội dung buổi',255,false);
        if ($id!==null) {
            $this->q->run('UPDATE buoi_hoc SET phan_cong_id=?,phong_hoc_id=?,bat_dau_luc=?,ket_thuc_luc=?,noi_dung=? WHERE id=?',
                [$assignment,$room,$start,$end,$content,$id]);
            return $id;
        }
        $this->q->run('INSERT INTO buoi_hoc(lop_hoc_id,phan_cong_id,phong_hoc_id,bat_dau_luc,ket_thuc_luc,noi_dung,buoi_goc_id) VALUES(?,?,?,?,?,?,?)',
            [$classId,$assignment,$room,$start,$end,$content,$original]);
        return $this->q->id();
    }
}
