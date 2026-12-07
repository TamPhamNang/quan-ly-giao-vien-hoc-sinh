<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\LearningMaterials;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\Classes\ClassService;
use SongKEdu\GiaoVienHocSinh\Attendance\AttendanceService;

final class MaterialService
{
    public function __construct(private Queries $q, private DocumentStore $files, private ClassService $classes,
        private AttendanceService $attendance) {}

    public function save(int $lessonId, ?int $id, array $user, array $data, mixed $upload): void
    {
        $lesson=$this->attendance->owned($lessonId,$user);
        $title=Input::text($data['title'] ?? null,'tiêu đề',200);
        $description=Input::text($data['description'] ?? null,'mô tả',5000,false);
        $video=Input::text($data['video'] ?? null,'liên kết video',2048,false);
        Input::check($video===null || (filter_var($video,FILTER_VALIDATE_URL) && in_array(parse_url($video,PHP_URL_SCHEME),['https','http'],true)),
            'Liên kết video cần dùng HTTP hoặc HTTPS.');
        $file=$this->files->upload($upload);
        try {
            $previous=$this->q->atomic(function () use ($lessonId,$id,$user,$lesson,$title,$description,$video,$file): ?string {
                $this->classes->open((int)$lesson['lop_hoc_id'],true);
                $current=$this->attendance->owned($lessonId,$user,true);
                Input::check($current['trang_thai']==='HOAN_TAT','Chỉ đăng học liệu cho buổi đã hoàn tất.');
                $old=$id===null?null:$this->q->row('SELECT * FROM bai_giang WHERE id=? AND buoi_hoc_id=? AND nguoi_dang_id=? FOR UPDATE',
                    [$id,$lessonId,$user['id']]);
                $path=$file[0] ?? $old['duong_dan_tep'] ?? null;
                $name=$file[1] ?? $old['ten_tep_goc'] ?? null;
                Input::check($path!==null || $video!==null,'Cần tệp tài liệu hoặc liên kết video.');
                if ($id===null) {
                    $this->q->run('INSERT INTO bai_giang(buoi_hoc_id,nguoi_dang_id,tieu_de,mo_ta,duong_dan_tep,ten_tep_goc,lien_ket_video,dang_luc)
                        VALUES(?,?,?,?,?,?,?,NOW())',[$lessonId,$user['id'],$title,$description,$path,$name,$video]);
                } else {
                    $this->q->run('UPDATE bai_giang SET tieu_de=?,mo_ta=?,duong_dan_tep=?,ten_tep_goc=?,lien_ket_video=? WHERE id=?',
                        [$title,$description,$path,$name,$video,$id]);
                }
                return $file===null?null:($old['duong_dan_tep'] ?? null);
            });
        } catch (\Throwable $e) {
            $this->files->remove($file[0] ?? null);
            throw $e;
        }
        $this->files->remove($previous);
    }

    public function delete(int $lessonId, int $id, array $user): void
    {
        $lesson=$this->attendance->owned($lessonId,$user);
        $path=$this->q->atomic(function () use ($lessonId,$id,$user,$lesson): ?string {
            $this->classes->open((int)$lesson['lop_hoc_id'],true);
            $this->attendance->owned($lessonId,$user,true);
            $record=$this->q->row('SELECT duong_dan_tep FROM bai_giang WHERE id=? AND buoi_hoc_id=? AND nguoi_dang_id=? FOR UPDATE',
                [$id,$lessonId,$user['id']]);
            $this->q->run('DELETE FROM bai_giang WHERE id=?',[$id]);
            return $record['duong_dan_tep'];
        });
        $this->files->remove($path);
    }

    public function download(int $id, array $user): never
    {
        $material=$this->q->row('SELECT m.*,b.lop_hoc_id,b.bat_dau_luc FROM bai_giang m JOIN buoi_hoc b ON b.id=m.buoi_hoc_id WHERE m.id=?',[$id]);
        if ($user['vai_tro']==='HOC_SINH') {
            $day=substr($material['bat_dau_luc'],0,10);
            Input::check((bool)$this->q->scalar("SELECT 1 FROM dang_ky_lop d JOIN hieu_luc_dang_ky h ON h.dang_ky_id=d.id
                WHERE d.hoc_sinh_id=? AND d.lop_hoc_id=? AND h.tu_ngay<=? AND (h.den_ngay IS NULL OR h.den_ngay>?)",
                [$user['hoc_sinh_id'],$material['lop_hoc_id'],$day,$day]),'Bạn không có quyền xem học liệu này.');
        } else {
            $this->attendance->owned((int)$material['buoi_hoc_id'],$user);
        }
        $this->files->download($material['duong_dan_tep'],$material['ten_tep_goc']);
    }
}
