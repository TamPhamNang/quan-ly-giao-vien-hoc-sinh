<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Scheduling;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\Audit\Audit;
use SongKEdu\HocVu\Classes\ClassService;

final class TeachingChanges
{
    public const TYPES = ['leave'=>'Báo nghỉ dạy','move'=>'Đề nghị đổi lịch','makeup'=>'Đề nghị dạy bù'];

    public function __construct(private Queries $q, private ClassService $classes, private ScheduleService $schedule) {}

    public function send(int $id, array $user, array $input): void
    {
        $type = $input['type'] ?? null;
        Input::check(is_string($type) && isset(self::TYPES[$type]), 'Chọn loại đề nghị.');
        $note = Input::text($input['note'] ?? null, 'lý do', 500);
        $proposed = empty($input['start']) ? null : Input::datetime($input['start']);
        Input::check($proposed === null || $proposed > date('Y-m-d H:i:s'), 'Giờ đề xuất phải ở tương lai.');
        $initial = $this->schedule->lesson($id);
        $this->q->atomic(function () use ($id,$user,$type,$note,$proposed,$initial): void {
            $this->classes->open((int)$initial['lop_hoc_id'],true);
            $lesson = $this->schedule->lesson($id,true);
            Input::check((int)$lesson['giao_vien_id'] === (int)$user['giao_vien_id'], 'Bạn không được phân công buổi này.');
            Input::check($lesson['trang_thai']==='DA_LEN_LICH' && $lesson['bat_dau_luc']>date('Y-m-d H:i:s'), 'Chỉ gửi đề nghị cho buổi chưa diễn ra.');
            Input::check(!$this->q->scalar("SELECT 1 FROM yeu_cau WHERE loai='DOI_LICH_DAY' AND buoi_hoc_id=? AND trang_thai='CHO_XU_LY'",[$id]), 'Buổi này đã có đề nghị chờ xử lý.');
            $payload = ['type'=>$type,'note'=>$note,'proposed'=>$proposed,'original'=>$this->snapshot($lesson)];
            $this->q->run("INSERT INTO yeu_cau(loai,nguoi_gui_id,giao_vien_id,buoi_hoc_id,noi_dung) VALUES('DOI_LICH_DAY',?,?,?,?)",
                [$user['id'],$user['giao_vien_id'],$id,json_encode($payload,JSON_THROW_ON_ERROR)]);
            Audit::write($this->q,(int)$user['id'],'GUI_DE_NGHI_LICH_DAY','yeu_cau',$this->q->id());
        });
    }

    public function apply(array $request, array $input, int $actor): array
    {
        $id = (int)$request['buoi_hoc_id'];
        $payload = json_decode($request['noi_dung'],true,512,JSON_THROW_ON_ERROR);
        $initial = $this->schedule->lesson($id);
        $this->classes->open((int)$initial['lop_hoc_id'],true);
        $lesson = $this->schedule->lesson($id,true);
        Input::check($payload['original'] == $this->snapshot($lesson), 'Buổi học đã thay đổi sau khi gửi. Hãy từ chối yêu cầu cũ và ghi rõ lý do.');
        if (($input['mode'] ?? null)==='edit') {
            $changed = Input::datetime($input['start'] ?? null)!==$lesson['bat_dau_luc']
                || Input::datetime($input['end'] ?? null)!==$lesson['ket_thuc_luc']
                || Input::number($input['assignment'] ?? null,'Phân công')!==(int)$lesson['phan_cong_id']
                || Input::number($input['room'] ?? null,'Phòng')!==(int)$lesson['phong_hoc_id'];
            Input::check($changed,'Hãy đổi giờ, phòng hoặc người dạy trước khi duyệt.');
        }
        $this->schedule->change($id,$input,$actor);
        $payload['resolution'] = match ($input['mode']) {
            'edit'=>'Đã cập nhật lịch hoặc người dạy',
            'makeup'=>'Đã hủy buổi gốc và tạo buổi bù',
            'cancel'=>'Đã hủy, không học bù',
        };
        return $payload;
    }

    public function reviewFields(array $request, array $payload): array
    {
        $lesson = $this->schedule->lesson((int)$request['buoi_hoc_id']);
        $class = (int)$lesson['lop_hoc_id'];
        $assignments = $this->q->all('SELECT p.id,CONCAT(g.ho_ten," · ",p.tu_ngay) label FROM phan_cong_giang_day p
            JOIN giao_vien g ON g.id=p.giao_vien_id WHERE p.lop_hoc_id=? ORDER BY g.ho_ten',[$class]);
        $rooms = $this->q->all("SELECT id,ten_phong FROM phong_hoc WHERE trang_thai='SAN_SANG' ORDER BY ten_phong");
        $start = $payload['proposed'] ?? $lesson['bat_dau_luc'];
        $duration = strtotime($lesson['ket_thuc_luc']) - strtotime($lesson['bat_dau_luc']);
        return [
            ['mode','Cách xử lý','select',null,['edit'=>'Đổi giờ, phòng hoặc người dạy','makeup'=>'Hủy và tạo buổi bù','cancel'=>'Hủy không học bù'],true],
            ['start','Bắt đầu (nếu đổi lịch hoặc học bù)','datetime-local',date('Y-m-d\TH:i',strtotime($start))],
            ['end','Kết thúc (nếu đổi lịch hoặc học bù)','datetime-local',date('Y-m-d\TH:i',strtotime($start)+$duration)],
            ['assignment','Phân công giáo viên','select',$lesson['phan_cong_id'],array_column($assignments,'label','id')],
            ['room','Phòng','select',$lesson['phong_hoc_id'],array_column($rooms,'ten_phong','id')],
            ['content','Nội dung buổi','text',$lesson['noi_dung']],
            ['reason','Phản hồi cho giáo viên hoặc lý do hủy','textarea',null,null,true],
        ];
    }

    private function snapshot(array $lesson): array
    {
        return [
            'teacher'=>(int)$lesson['giao_vien_id'],'assignment'=>(int)$lesson['phan_cong_id'],
            'room'=>(int)$lesson['phong_hoc_id'],'start'=>$lesson['bat_dau_luc'],'end'=>$lesson['ket_thuc_luc'],
            'state'=>$lesson['trang_thai'],
        ];
    }
}
