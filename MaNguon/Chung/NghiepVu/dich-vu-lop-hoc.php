<?php
declare(strict_types=1);
namespace SongKEdu\HocVu\Classes;

use SongKEdu\QuanTriTaiKhoan\Core\{FormError, Input, Queries, RecordCode};
use SongKEdu\HocVu\Audit\Audit;

final class ClassService
{
    public function __construct(private Queries $q) {}

    public function get(int $id, bool $lock = false): array
    {
        return $this->q->row('SELECT * FROM lop_hoc WHERE id=?' . ($lock ? ' FOR UPDATE' : ''), [$id], 'Không tìm thấy lớp.');
    }

    public function open(int $id, bool $lock = false): array
    {
        $class = $this->get($id, $lock);
        Input::check(in_array($class['trang_thai'], ['CHUAN_BI','DANG_HOC'], true), 'Lớp đã đóng.');
        return $class;
    }

    public function save(?int $id, array $data): int
    {

        $name = Input::text($data['name'] ?? null, 'tên lớp', 150);
        $max = Input::number($data['max'] ?? null, 'Sĩ số tối đa', 1, 65535);
        $min = empty($data['min']) && ($data['min'] ?? '') !== '0' ? null : Input::number($data['min'], 'Sĩ số tối thiểu', 1, $max);
        try {
            return $this->q->atomic(function () use ($id,$data,$name,$max,$min): int {
                if ($id !== null) {
                    $this->open($id, true);
                    $enrolled = (int) $this->q->scalar("SELECT COALESCE(MAX(t.total),0) FROM (
                        SELECT COUNT(DISTINCT r.id) total FROM hieu_luc_dang_ky dates
                        JOIN dang_ky_lop owner ON owner.id=dates.dang_ky_id AND owner.lop_hoc_id=?
                        JOIN dang_ky_lop r ON r.lop_hoc_id=owner.lop_hoc_id
                        JOIN hieu_luc_dang_ky h ON h.dang_ky_id=r.id
                        AND h.tu_ngay<=GREATEST(dates.tu_ngay,CURDATE())
                        AND (h.den_ngay IS NULL OR h.den_ngay>GREATEST(dates.tu_ngay,CURDATE()))
                        GROUP BY GREATEST(dates.tu_ngay,CURDATE())) t", [$id]);
                    $seats = $this->q->scalar("SELECT MIN(p.suc_chua) FROM buoi_hoc b JOIN phong_hoc p ON p.id=b.phong_hoc_id
                        WHERE b.lop_hoc_id=? AND b.trang_thai='DA_LEN_LICH' AND b.bat_dau_luc>NOW()", [$id]);
                    Input::check($max >= $enrolled, 'Sĩ số tối đa nhỏ hơn số học sinh đã xếp.');
                    Input::check($seats === null || $max <= (int) $seats, 'Có phòng đã xếp không đủ sức chứa.');
                    $this->q->run('UPDATE lop_hoc SET ten_lop=?,si_so_toi_da=?,si_so_toi_thieu=? WHERE id=?',
                        [$name,$max,$min,$id]);
                    return $id;
                }
                $parent = ($data['parent'] ?? '') === '' ? null : Input::number($data['parent'], 'Lớp chính');
                if ($parent !== null) {
                    $main = $this->open($parent, true);
                    Input::check($main['loai_lop'] === 'CHINH', 'Chọn lớp chính hợp lệ.');
                    $course = (int) $main['khoa_hoc_id'];
                } else {
                    $course = Input::number($data['course'] ?? null, 'Khóa học');
                    Input::check((bool) $this->q->scalar("SELECT 1 FROM khoa_hoc WHERE id=? AND trang_thai='DANG_SU_DUNG'", [$course]), 'Khóa học không khả dụng.');
                }
                $newId = RecordCode::ClassGroup->create($this->q->db,function (string $code) use ($name,$course,$parent,$max,$min): int {
                    $this->q->run('INSERT INTO lop_hoc(ma_lop,ten_lop,khoa_hoc_id,loai_lop,lop_chinh_id,si_so_toi_da,si_so_toi_thieu) VALUES(?,?,?,?,?,?,?)',
                        [$code,$name,$course,$parent === null ? 'CHINH' : 'PHU_DAO',$parent,$max,$min]);
                    return $this->q->id();
                });
                $this->q->run('INSERT INTO bang_diem(lop_hoc_id) VALUES(?)', [$newId]);
                return $newId;
            });
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new FormError('Mã lớp đã tồn tại.');
            }
            throw $e;
        }
    }

    public function assign(int $id, array $data, int $actor): void
    {
        $teacher = Input::number($data['teacher'] ?? null, 'Giáo viên');
        $from = Input::date($data['from'] ?? null, true);
        $until = ($data['until'] ?? '') === '' ? null : Input::date($data['until']);
        $subject = Input::text($data['subject'] ?? null, 'nội dung phụ trách', 150, false);
        Input::check($until === null || $until > $from, 'Ngày kết thúc phải sau ngày bắt đầu.');
        $this->q->atomic(function () use ($id,$teacher,$from,$until,$subject,$actor): void {
            $this->open($id, true);
            Input::check((bool) $this->q->scalar("SELECT 1 FROM giao_vien WHERE id=? AND trang_thai='DANG_LAM_VIEC'", [$teacher]), 'Giáo viên không khả dụng.');
            Input::check(!$this->q->scalar("SELECT 1 FROM phan_cong_giang_day WHERE lop_hoc_id=? AND giao_vien_id=?
                AND (den_ngay IS NULL OR den_ngay>?) AND tu_ngay<COALESCE(?,'9999-12-31')", [$id,$teacher,$from,$until]), 'Khoảng phân công bị trùng.');
            $this->q->run('INSERT INTO phan_cong_giang_day(lop_hoc_id,giao_vien_id,noi_dung_phu_trach,tu_ngay,den_ngay,nguoi_phan_cong_id) VALUES(?,?,?,?,?,?)',
                [$id,$teacher,$subject,$from,$until,$actor]);
        });
    }

    public function coordinator(int $id, int $assignment): void
    {
        $this->q->atomic(function () use ($id,$assignment): void {
            $this->open($id,true);
            $teacher = $this->q->scalar('SELECT giao_vien_id FROM phan_cong_giang_day WHERE id=? AND lop_hoc_id=?
                AND (den_ngay IS NULL OR den_ngay>CURDATE())', [$assignment,$id]);
            Input::check((bool) $teacher, 'Giáo viên tổng hợp phải thuộc lớp.');
            $this->q->run('UPDATE lop_hoc SET gv_tong_hop_id=? WHERE id=?', [$teacher,$id]);
        });
    }

    public function start(int $id, int $actor): void
    {
        $this->q->atomic(function () use ($id,$actor): void {
            $class = $this->open($id,true);
            $count = (int) $this->q->scalar('SELECT COUNT(*) FROM v_dang_ky_dang_hieu_luc WHERE lop_hoc_id=?', [$id]);
            Input::check($class['trang_thai'] === 'CHUAN_BI' && $count >= (int) $class['si_so_toi_thieu']
                && (bool) $this->q->scalar("SELECT 1 FROM buoi_hoc WHERE lop_hoc_id=? AND trang_thai<>'DA_HUY'", [$id]),
                'Lớp cần có lịch và đủ sĩ số tối thiểu trước khi bắt đầu.');
            $this->q->run("UPDATE lop_hoc SET trang_thai='DANG_HOC' WHERE id=?", [$id]);
            Audit::write($this->q,$actor,'BAT_DAU_LOP','lop_hoc',$id);
        });
    }

    public function cancel(int $id, int $actor, array $data): void
    {
        $reason = Input::text($data['reason'] ?? null, 'lý do hủy lớp', 255);
        Input::check(($data['confirm'] ?? null)==='HUY', 'Nhập HUY để xác nhận hủy lớp.');
        $this->q->atomic(function () use ($id,$actor,$reason): void {
            $class = $this->open($id,true);
            if ($class['loai_lop']==='CHINH') {
                Input::check(!$this->q->scalar("SELECT 1 FROM lop_hoc WHERE lop_chinh_id=? AND trang_thai IN ('CHUAN_BI','DANG_HOC')",[$id]),
                    'Hãy kết thúc hoặc hủy các lớp phụ đạo đang mở trước.');
            }
            $this->q->run("UPDATE buoi_hoc SET trang_thai='DA_HUY',ly_do_huy=?
                WHERE lop_hoc_id=? AND trang_thai='DA_LEN_LICH' AND bat_dau_luc>NOW()",[$reason,$id]);
            $this->endOpenEnrollments($id,'HUY_DANG_KY');
            $this->q->run("UPDATE lop_hoc SET trang_thai='DA_HUY' WHERE id=?",[$id]);
            Audit::write($this->q,$actor,'HUY_LOP','lop_hoc',$id,$reason);
        });
    }

    private function endOpenEnrollments(int $class, string $reason): void
    {
        $end = $this->q->scalar("SELECT IF(EXISTS(SELECT 1 FROM buoi_hoc
            WHERE lop_hoc_id=? AND trang_thai<>'DA_HUY' AND DATE(bat_dau_luc)=CURDATE() AND bat_dau_luc<=NOW()),
            CURDATE()+INTERVAL 1 DAY,CURDATE())",[$class]);
        $this->q->run('UPDATE hieu_luc_dang_ky h JOIN dang_ky_lop d ON h.dang_ky_id=d.id
            SET h.den_ngay=GREATEST(h.tu_ngay,?),h.ly_do_ket_thuc=?
            WHERE d.lop_hoc_id=? AND h.den_ngay IS NULL',[$end,$reason,$class]);
    }

    public function finishIssues(int $id): array
    {
        $issues = [];
        $scheduled = $this->q->run("SELECT id FROM buoi_hoc WHERE lop_hoc_id=? AND trang_thai='DA_LEN_LICH' ORDER BY id", [$id])->fetchAll(\PDO::FETCH_COLUMN);
        $incomplete = $this->q->run("SELECT b.id FROM buoi_hoc b WHERE b.lop_hoc_id=? AND b.trang_thai='HOAN_TAT'
            AND (b.chot_diem_danh_luc IS NULL OR EXISTS(SELECT 1 FROM dang_ky_lop d
            JOIN hieu_luc_dang_ky h ON h.dang_ky_id=d.id WHERE d.lop_hoc_id=b.lop_hoc_id
            AND h.tu_ngay<=DATE(b.bat_dau_luc) AND (h.den_ngay IS NULL OR h.den_ngay>DATE(b.bat_dau_luc))
            AND NOT EXISTS(SELECT 1 FROM diem_danh a WHERE a.buoi_hoc_id=b.id AND a.dang_ky_id=d.id))) ORDER BY b.id", [$id])->fetchAll(\PDO::FETCH_COLUMN);
        if ($scheduled) { $issues[] = 'Buổi chưa xử lý: ' . implode(', ', $scheduled); }
        if ($incomplete) { $issues[] = 'Buổi thiếu điểm danh: ' . implode(', ', $incomplete); }
        if ($this->q->scalar('SELECT trang_thai FROM bang_diem WHERE lop_hoc_id=?', [$id]) !== 'DA_CONG_BO') {
            $issues[] = 'Bảng điểm cuối lớp chưa công bố';
        }
        $missing = $this->q->scalar("SELECT COUNT(*) FROM dang_ky_lop d WHERE d.lop_hoc_id=? AND EXISTS(
          SELECT 1 FROM hieu_luc_dang_ky h JOIN (SELECT DATE(MAX(bat_dau_luc)) ngay FROM buoi_hoc WHERE lop_hoc_id=? AND trang_thai='HOAN_TAT') last
          ON h.tu_ngay<=last.ngay AND (h.den_ngay IS NULL OR h.den_ngay>last.ngay) WHERE h.dang_ky_id=d.id)
          AND NOT EXISTS(SELECT 1 FROM ket_qua_hoc_tap k WHERE k.dang_ky_id=d.id AND k.nghe IS NOT NULL AND k.noi IS NOT NULL AND k.doc IS NOT NULL AND k.viet IS NOT NULL)", [$id,$id]);
        if ((int) $missing > 0) { $issues[] = "Còn $missing học sinh thiếu điểm cuối lớp"; }
        return $issues;
    }

    public function finish(int $id, int $actor): void
    {
        $this->q->atomic(function () use ($id,$actor): void {
            $this->open($id,true);
            $issues = $this->finishIssues($id);
            Input::check(!$issues, implode('. ', $issues));
            $this->endOpenEnrollments($id,'KET_THUC_LOP');
            $this->q->run("UPDATE lop_hoc SET trang_thai='KET_THUC' WHERE id=?", [$id]);
            Audit::write($this->q,$actor,'KET_THUC_LOP','lop_hoc',$id);
        });
    }
}
