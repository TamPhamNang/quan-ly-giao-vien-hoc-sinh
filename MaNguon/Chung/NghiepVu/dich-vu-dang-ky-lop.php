<?php
declare(strict_types=1);
namespace SongKEdu\HocVu\Enrollments;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\Audit\Audit;
use SongKEdu\HocVu\Classes\ClassService;

final class EnrollmentService
{
    public function __construct(private Queries $q, private ClassService $classes) {}

    public function roster(int $class, string $day): array
    {
        return $this->q->all("SELECT d.id,d.hoc_sinh_id,h.ho_ten,h.ma_hoc_sinh FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id
            WHERE d.lop_hoc_id=? AND EXISTS(SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id
            AND e.tu_ngay<=? AND (e.den_ngay IS NULL OR e.den_ngay>?)) ORDER BY h.ho_ten,d.id",[$class,$day,$day]);
    }

    public function enroll(int $class, int $student, string $day, int $actor): void
    {
        $this->q->atomic(fn () => $this->apply('DANG_KY_LOP',$student,null,$class,$day,$actor));
    }

    public function apply(string $kind, int $student, ?int $old, ?int $destination, string $day, int $actor, ?int $request=null): void
    {
        Input::date($day,true);
        $this->q->row('SELECT id FROM hoc_sinh WHERE id=? FOR UPDATE',[$student]);
        if ($kind==='DANG_KY_LOP') {
            Input::check($destination!==null,'Hãy chọn lớp.');
            $this->add($this->classes->open($destination,true),$student,$day,$actor,$request);
            return;
        }
        Input::check(in_array($kind,['CHUYEN_LOP','NGUNG_HOC'],true) && $old!==null,'Yêu cầu đăng ký không hợp lệ.');
        $registration = $this->q->row('SELECT d.*,l.loai_lop FROM dang_ky_lop d JOIN lop_hoc l ON l.id=d.lop_hoc_id
            WHERE d.id=? AND d.hoc_sinh_id=?',[$old,$student]);
        $oldClass = (int)$registration['lop_hoc_id'];
        if ($kind==='CHUYEN_LOP') {
            Input::check($destination!==null && $destination!==$oldClass && $registration['loai_lop']==='CHINH',
                'Chuyển lớp cần hai lớp chính khác nhau.');
            $ids = [$oldClass,$destination];
            sort($ids);
            foreach ($ids as $classId) { $this->classes->open($classId,true); }
            $target = $this->classes->open($destination);
            Input::check($target['loai_lop']==='CHINH','Lớp đích phải là lớp chính.');
        } else {
            $this->classes->open($oldClass,true);
        }
        $interval = $this->q->run("SELECT id FROM hieu_luc_dang_ky WHERE dang_ky_id=? AND tu_ngay<=?
            AND (den_ngay IS NULL OR den_ngay>?) LIMIT 1 FOR UPDATE", [$old,$day,$day])->fetch();
        Input::check((bool)$interval,'Ngày chọn không thuộc khoảng đăng ký.');
        $this->q->run("UPDATE hieu_luc_dang_ky SET den_ngay=?,ly_do_ket_thuc=? WHERE id=?",[$day,$kind,$interval['id']]);
        if ($registration['loai_lop']==='CHINH') {
            $this->q->run("UPDATE hieu_luc_dang_ky e JOIN dang_ky_lop d ON d.id=e.dang_ky_id JOIN lop_hoc l ON l.id=d.lop_hoc_id
                SET e.den_ngay=GREATEST(e.tu_ngay,?),e.ly_do_ket_thuc=? WHERE d.hoc_sinh_id=? AND l.lop_chinh_id=?
                AND (e.den_ngay IS NULL OR e.den_ngay>?)",[$day,$kind,$student,$oldClass,$day]);
        }
        if ($kind==='CHUYEN_LOP') {
            $this->add($target,$student,$day,$actor,$request);
        }
        Audit::write($this->q,$actor,$kind,'dang_ky_lop',$old,$day);
    }

    private function add(array $class, int $student, string $day, int $actor, ?int $request): void
    {
        $classId = (int)$class['id'];
        $until = null;
        if ($class['loai_lop']==='PHU_DAO') {
            $main = $this->q->run("SELECT e.den_ngay FROM dang_ky_lop d JOIN hieu_luc_dang_ky e ON e.dang_ky_id=d.id
                WHERE d.hoc_sinh_id=? AND d.lop_hoc_id=? AND e.tu_ngay<=? AND (e.den_ngay IS NULL OR e.den_ngay>?)",
                [$student,$class['lop_chinh_id'],$day,$day])->fetch();
            Input::check((bool)$main,'Học sinh cần có đăng ký lớp chính hiệu lực.');
            $until = $main['den_ngay'];
        }
        $existing = $this->q->scalar('SELECT id FROM dang_ky_lop WHERE hoc_sinh_id=? AND lop_hoc_id=?',[$student,$classId]);
        if ($existing) {
            Input::check(!$this->q->scalar("SELECT 1 FROM hieu_luc_dang_ky WHERE dang_ky_id=?
                AND (tu_ngay=? OR ((den_ngay IS NULL OR den_ngay>?) AND (? IS NULL OR tu_ngay<?)))",
                [$existing,$day,$day,$until,$until]),'Đăng ký bị trùng khoảng hiệu lực.');
        }
        $peak = (int)$this->q->scalar("WITH days AS (
            SELECT CAST(? AS DATE) AS test_day UNION SELECT h.tu_ngay FROM hieu_luc_dang_ky h JOIN dang_ky_lop d ON d.id=h.dang_ky_id
            WHERE d.lop_hoc_id=? AND h.tu_ngay>? AND (? IS NULL OR h.tu_ngay<?))
            SELECT COALESCE(MAX(occupied),0) FROM (SELECT days.test_day,COUNT(DISTINCT d.id) occupied FROM days
            JOIN hieu_luc_dang_ky h ON h.tu_ngay<=days.test_day AND (h.den_ngay IS NULL OR h.den_ngay>days.test_day)
            JOIN dang_ky_lop d ON d.id=h.dang_ky_id AND d.lop_hoc_id=? GROUP BY days.test_day) x",
            [$day,$classId,$day,$until,$until,$classId]);
        Input::check($peak < (int)$class['si_so_toi_da'],'Lớp đã đủ sĩ số trong khoảng đăng ký.');
        Input::check(!$this->q->scalar("SELECT 1 FROM buoi_hoc target
            JOIN dang_ky_lop d ON d.hoc_sinh_id=? AND d.lop_hoc_id<>target.lop_hoc_id
            JOIN hieu_luc_dang_ky h ON h.dang_ky_id=d.id AND h.tu_ngay<=DATE(target.bat_dau_luc)
                AND (h.den_ngay IS NULL OR h.den_ngay>DATE(target.bat_dau_luc))
            JOIN buoi_hoc other ON other.lop_hoc_id=d.lop_hoc_id AND other.trang_thai<>'DA_HUY'
                AND other.bat_dau_luc<target.ket_thuc_luc AND other.ket_thuc_luc>target.bat_dau_luc
            WHERE target.lop_hoc_id=? AND target.trang_thai<>'DA_HUY' AND DATE(target.bat_dau_luc)>=?
                AND (? IS NULL OR DATE(target.bat_dau_luc)<?) LIMIT 1",
            [$student,$classId,$day,$until,$until]),'Học sinh có lịch trùng với lớp đang đăng ký.');
        if (!$existing) {
            $this->q->run('INSERT INTO dang_ky_lop(hoc_sinh_id,lop_hoc_id,nguoi_xep_lop_id) VALUES(?,?,?)',[$student,$classId,$actor]);
            $existing=$this->q->id();
        }
        $this->q->run('INSERT INTO hieu_luc_dang_ky(dang_ky_id,tu_ngay,den_ngay,ly_do_ket_thuc,yeu_cau_id) VALUES(?,?,?,?,?)',
            [$existing,$day,$until,$until===null?null:'KET_THUC_LOP',$request]);
        Audit::write($this->q,$actor,'XEP_LOP','dang_ky_lop',(int)$existing,$day);
    }
}
