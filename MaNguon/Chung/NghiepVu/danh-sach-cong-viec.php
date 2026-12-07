<?php
declare(strict_types=1);
namespace SongKEdu\HocVu\Dashboard;

use SongKEdu\QuanTriTaiKhoan\Core\Queries;
use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

final class WorkItems
{
    public function __construct(private Queries $q) {}

    public function forRole(Role $role, array $user): array
    {
        return match ($role) {
            Role::Teacher=>$this->teacher((int)$user['giao_vien_id']),
            Role::Student=>$this->student((int)$user['hoc_sinh_id']),
            Role::Admin=>[],
        };
    }

    private function teacher(int $teacher): array
    {
        $lessons=$this->q->all("SELECT b.id,b.lop_hoc_id,b.bat_dau_luc,l.ten_lop FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            JOIN lop_hoc l ON l.id=b.lop_hoc_id WHERE p.giao_vien_id=? AND b.trang_thai='DA_LEN_LICH'
            AND b.bat_dau_luc>NOW() ORDER BY b.bat_dau_luc LIMIT 5",[$teacher]);
        $attendance=$this->q->all("SELECT b.id,b.lop_hoc_id,b.bat_dau_luc,l.ten_lop FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            JOIN lop_hoc l ON l.id=b.lop_hoc_id WHERE p.giao_vien_id=? AND b.bat_dau_luc<=NOW()
            AND b.trang_thai<>'DA_HUY' AND b.chot_diem_danh_luc IS NULL ORDER BY b.bat_dau_luc DESC LIMIT 5",[$teacher]);
        $assignments=$this->q->all("SELECT a.id,a.tieu_de,COUNT(*) total FROM bai_tap a JOIN phan_cong_giang_day p ON p.id=a.phan_cong_id
            JOIN bai_nop n ON n.bai_tap_id=a.id WHERE p.giao_vien_id=? AND n.diem_bai_tap IS NULL
            GROUP BY a.id,a.tieu_de ORDER BY a.id DESC LIMIT 5",[$teacher]);
        $grades=$this->q->all("SELECT l.id,l.ten_lop,g.trang_thai FROM lop_hoc l LEFT JOIN bang_diem g ON g.lop_hoc_id=l.id
            WHERE l.gv_tong_hop_id=? AND l.trang_thai IN ('CHUAN_BI','DANG_HOC')
            AND (g.trang_thai IS NULL OR g.trang_thai<>'DA_CONG_BO') ORDER BY l.ten_lop LIMIT 5",[$teacher]);
        $changes=$this->q->all("SELECT l.ten_lop,n.hanh_dong,n.du_lieu_truoc,n.du_lieu_sau
            FROM nhat_ky_thay_doi n JOIN buoi_hoc b ON b.id=n.doi_tuong_id JOIN lop_hoc l ON l.id=b.lop_hoc_id
            WHERE n.bang_doi_tuong='buoi_hoc' AND n.hanh_dong IN ('DOI_BUOI','HUY_BUOI','HUY_VA_BU')
            AND n.tao_luc>=NOW()-INTERVAL 30 DAY
            AND (JSON_UNQUOTE(JSON_EXTRACT(n.du_lieu_truoc,'$.teacher_id'))=? OR JSON_UNQUOTE(JSON_EXTRACT(n.du_lieu_sau,'$.teacher_id'))=?)
            ORDER BY n.id DESC LIMIT 5",[(string)$teacher,(string)$teacher]);
        $scheduleItem=static fn($b)=>[$b['ten_lop'],'/teacher/teaching?class='.$b['lop_hoc_id']
            .'&date='.substr($b['bat_dau_luc'],0,10).'#buoi-day',$b['bat_dau_luc']];
        $attendanceItem=static fn($b)=>[$b['ten_lop'],'/teacher/attendance/'.$b['lop_hoc_id'].'?lesson='.$b['id'],$b['bat_dau_luc']];
        return [
            'Buổi chưa chốt điểm danh'=>array_map($attendanceItem,$attendance),
            'Bài tập chờ chấm'=>array_map(static fn($a)=>[$a['tieu_de'],'/teacher/assignments/'.$a['id'],$a['total'].' bài nộp chưa chấm'],$assignments),
            'Bảng điểm phụ trách chưa công bố'=>array_map(static fn($g)=>[$g['ten_lop'],'/teacher/grades/'.$g['id'],
                $g['trang_thai']==='DANG_SUA'?'Đang sửa':'Bản nháp hoặc chưa nhập'],$grades),
            'Buổi dạy sắp tới'=>array_map($scheduleItem,$lessons),
            'Thay đổi lịch dạy gần đây'=>$this->scheduleItems($changes,'/teacher/teaching#buoi-day'),
        ];
    }

    private function student(int $student): array
    {
        $events=$this->q->all("SELECT n.hanh_dong,n.tao_luc,n.du_lieu_truoc,n.du_lieu_sau,l.ten_lop
            FROM nhat_ky_thay_doi n JOIN buoi_hoc b ON b.id=n.doi_tuong_id JOIN lop_hoc l ON l.id=b.lop_hoc_id
            WHERE n.bang_doi_tuong='buoi_hoc' AND n.hanh_dong IN ('DOI_BUOI','HUY_BUOI','HUY_VA_BU')
            AND n.tao_luc>=NOW()-INTERVAL 30 DAY AND n.du_lieu_truoc IS NOT NULL AND EXISTS(
                SELECT 1 FROM dang_ky_lop d JOIN hieu_luc_dang_ky h ON h.dang_ky_id=d.id
                WHERE d.hoc_sinh_id=? AND d.lop_hoc_id=b.lop_hoc_id AND
                (DATE(JSON_UNQUOTE(JSON_EXTRACT(n.du_lieu_truoc,'$.start')))>=h.tu_ngay AND (h.den_ngay IS NULL OR DATE(JSON_UNQUOTE(JSON_EXTRACT(n.du_lieu_truoc,'$.start')))<h.den_ngay)
                 OR DATE(JSON_UNQUOTE(JSON_EXTRACT(n.du_lieu_sau,'$.start')))>=h.tu_ngay AND (h.den_ngay IS NULL OR DATE(JSON_UNQUOTE(JSON_EXTRACT(n.du_lieu_sau,'$.start')))<h.den_ngay)))
            ORDER BY n.id DESC LIMIT 8",[$student]);
        $assignments=$this->q->all("SELECT a.id,a.tieu_de,a.han_nop_luc FROM bai_tap a
            JOIN v_dang_ky_dang_hieu_luc d ON d.lop_hoc_id=a.lop_hoc_id
            JOIN lop_hoc l ON l.id=a.lop_hoc_id
            WHERE d.hoc_sinh_id=? AND a.han_nop_luc>NOW() AND l.trang_thai IN ('CHUAN_BI','DANG_HOC')
            AND NOT EXISTS(SELECT 1 FROM bai_nop n WHERE n.bai_tap_id=a.id AND n.dang_ky_id=d.dang_ky_id)
            ORDER BY a.han_nop_luc,a.id LIMIT 5",[$student]);
        return [
            'Bài tập cần nộp'=>array_map(static fn($a)=>[$a['tieu_de'],'/student/assignments/'.$a['id'],
                'Hạn nộp '.date('H:i · d/m/Y',strtotime($a['han_nop_luc']))],$assignments),
            'Thay đổi lịch gần đây'=>$this->scheduleItems($events,'/student/learning#lich-hoc'),
        ];
    }

    private function scheduleItems(array $events, string $href): array
    {
        $labels=['DOI_BUOI'=>'Đổi lịch','HUY_BUOI'=>'Hủy buổi','HUY_VA_BU'=>'Tạo buổi bù'];
        return array_map(static function ($event) use ($labels,$href) {
            $before=json_decode($event['du_lieu_truoc'],true,512,JSON_THROW_ON_ERROR);
            $after=$event['du_lieu_sau'] ? json_decode($event['du_lieu_sau'],true,512,JSON_THROW_ON_ERROR) : null;
            $summary=$before['start'].' · '.$before['room'].' · '.$before['teacher'];
            $summary.=$after ? ' → '.$after['start'].' · '.$after['room'].' · '.$after['teacher'] : ' · Đã hủy';
            return [$labels[$event['hanh_dong']].' · '.$event['ten_lop'],$href,$summary];
        },$events);
    }
}
