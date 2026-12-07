<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Assignments;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\Classes\ClassService;
use SongKEdu\GiaoVienHocSinh\LearningMaterials\DocumentStore;

final class AssignmentService
{
    public function __construct(private Queries $q, private ClassService $classes, private DocumentStore $files) {}

    public function get(int $id, bool $lock=false): array
    {
        return $this->q->row('SELECT b.*,p.giao_vien_id FROM bai_tap b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
            WHERE b.id=?'.($lock?' FOR UPDATE':''),[$id],'Không tìm thấy bài tập.');
    }

    public function owns(array $assignment, array $user): void
    {
        Input::check((int)$assignment['giao_vien_id']===(int)$user['giao_vien_id'],'Chỉ giáo viên giao bài được thao tác.');
    }

    public function save(?int $id, array $user, array $data, mixed $upload): int
    {
        $initial=$id===null?null:$this->get($id);
        $group=$initial===null?Input::number($data['class'] ?? null,'Lớp'):(int)$initial['lop_hoc_id'];
        $title=Input::text($data['title'] ?? null,'tiêu đề',200);
        $description=Input::text($data['description'] ?? null,'nội dung bài',6000);
        $deadline=Input::datetime($data['deadline'] ?? null);
        $file=$this->files->upload($upload);
        try {
            [$result,$previous]=$this->q->atomic(function () use ($id,$user,$group,$title,$description,$deadline,$file): array {
                $this->classes->open($group,true);
                Input::check($deadline>date('Y-m-d H:i:s'),'Hạn nộp phải ở tương lai.');
                if ($id===null) {
                    $p=$this->q->scalar('SELECT id FROM phan_cong_giang_day WHERE lop_hoc_id=? AND giao_vien_id=?
                        AND tu_ngay<=CURDATE() AND (den_ngay IS NULL OR den_ngay>CURDATE()) ORDER BY tu_ngay DESC LIMIT 1',
                        [$group,$user['giao_vien_id']]);
                    Input::check((bool)$p,'Bạn chưa có phân công hiệu lực tại lớp.');
                    $this->q->run('INSERT INTO bai_tap(lop_hoc_id,phan_cong_id,tieu_de,noi_dung,duong_dan_tep,giao_luc,han_nop_luc)
                        VALUES(?,?,?,?,?,NOW(),?)',[$group,$p,$title,$description,$file[0] ?? null,$deadline]);
                    return [$this->q->id(),null];
                }
                $a=$this->get($id,true);
                $this->owns($a,$user);
                Input::check($a['han_nop_luc']>date('Y-m-d H:i:s'),'Bài đã hết hạn chỉnh sửa.');
                $this->q->run('UPDATE bai_tap SET tieu_de=?,noi_dung=?,duong_dan_tep=?,han_nop_luc=? WHERE id=?',
                    [$title,$description,$file[0] ?? $a['duong_dan_tep'],$deadline,$id]);
                return [$id,$file===null?null:$a['duong_dan_tep']];
            });
        } catch (\Throwable $e) {
            $this->files->remove($file[0] ?? null);
            throw $e;
        }
        $this->files->remove($previous);
        return $result;
    }

    public function delete(int $id, array $user): int
    {
        $a=$this->get($id);
        $group=(int)$a['lop_hoc_id'];
        $path=$this->q->atomic(function () use ($id,$group,$user): ?string {
            $this->classes->open($group,true);
            $a=$this->get($id,true);
            $this->owns($a,$user);
            Input::check(!$this->q->scalar('SELECT 1 FROM bai_nop WHERE bai_tap_id=?',[$id]),'Bài tập đã có bài nộp.');
            $this->q->run('DELETE FROM bai_tap WHERE id=?',[$id]);
            return $a['duong_dan_tep'];
        });
        $this->files->remove($path);
        return $group;
    }

    public function registration(array $a, array $user, bool $active=false): int
    {
        $id=$this->q->scalar('SELECT dang_ky_id FROM v_dang_ky_dang_hieu_luc WHERE lop_hoc_id=? AND hoc_sinh_id=?',
            [$a['lop_hoc_id'],$user['hoc_sinh_id']]);
        if (!$id && !$active) {
            $id=$this->q->scalar('SELECT d.id FROM dang_ky_lop d JOIN bai_nop n ON n.dang_ky_id=d.id
                WHERE d.hoc_sinh_id=? AND n.bai_tap_id=?',[$user['hoc_sinh_id'],$a['id']]);
        }
        Input::check((bool)$id,'Bạn không có quyền truy cập bài tập này.');
        return (int)$id;
    }

    public function submit(int $id, array $user, mixed $upload): void
    {
        $initial=$this->get($id);
        $file=$this->files->upload($upload,true);
        try {
            $old=$this->q->atomic(function () use ($id,$user,$file,$initial): mixed {
                $this->classes->open((int)$initial['lop_hoc_id'],true);
                $a=$this->get($id,true);
                $registration=$this->registration($a,$user,true);
                Input::check(date('Y-m-d H:i:s')<$a['han_nop_luc'],'Đã hết hạn nộp hoặc thay bài.');
                $old=$this->q->scalar('SELECT duong_dan_tep FROM bai_nop WHERE bai_tap_id=? AND dang_ky_id=?',[$id,$registration]);
                $this->q->run('INSERT INTO bai_nop(lop_hoc_id,bai_tap_id,dang_ky_id,duong_dan_tep,ten_tep_goc,nop_luc)
                    VALUES(?,?,?,?,?,NOW()) AS newrow ON DUPLICATE KEY UPDATE duong_dan_tep=newrow.duong_dan_tep,
                    ten_tep_goc=newrow.ten_tep_goc,nop_luc=NOW(),diem_bai_tap=NULL,nhan_xet=NULL,cham_luc=NULL',
                    [$a['lop_hoc_id'],$id,$registration,...$file]);
                return $old;
            });
        } catch (\Throwable $e) {
            $this->files->remove($file[0]);
            throw $e;
        }
        $this->files->remove($old ?: null);
    }

    public function grade(int $id, array $user, array $data): void
    {
        $submission=$this->q->row('SELECT * FROM bai_nop WHERE id=?',[$id]);
        $this->q->atomic(function () use ($id,$user,$data,$submission): void {
            $this->classes->open((int)$submission['lop_hoc_id'],true);
            $a=$this->get((int)$submission['bai_tap_id'],true);
            $this->owns($a,$user);
            $current=$this->q->row('SELECT duong_dan_tep FROM bai_nop WHERE id=? FOR UPDATE',[$id]);
            Input::check(($data['version'] ?? null)===hash('sha256',$current['duong_dan_tep']),'Học sinh vừa thay bài. Hãy tải lại để chấm bản mới.');
            $score=Input::decimal($data['score'] ?? null,0,10,2);
            $review=Input::text($data['review'] ?? null,'nhận xét',4000,false);
            $this->q->run('UPDATE bai_nop SET diem_bai_tap=?,nhan_xet=?,cham_luc=NOW() WHERE id=?',[$score,$review,$id]);
        });
    }

    public function download(int $id, array $user, bool $submission): never
    {
        if ($submission) {
            $file=$this->q->row('SELECT n.*,d.hoc_sinh_id FROM bai_nop n JOIN dang_ky_lop d ON d.id=n.dang_ky_id WHERE n.id=?',[$id]);
            if ($user['vai_tro']==='HOC_SINH') {
                Input::check((int)$file['hoc_sinh_id']===(int)$user['hoc_sinh_id'],'Bạn không có quyền xem bài nộp này.');
            } else {
                $this->owns($this->get((int)$file['bai_tap_id']),$user);
            }
            $this->files->download($file['duong_dan_tep'],$file['ten_tep_goc']);
        }
        $a=$this->get($id);
        if ($user['vai_tro']==='HOC_SINH') { $this->registration($a,$user); }
        else { $this->owns($a,$user); }
        $name=$a['duong_dan_tep']===null?null:'bai-tap-'. $id .'.'.pathinfo($a['duong_dan_tep'],PATHINFO_EXTENSION);
        $this->files->download($a['duong_dan_tep'],$name);
    }
}
