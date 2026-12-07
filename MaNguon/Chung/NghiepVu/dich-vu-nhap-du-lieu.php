<?php
declare(strict_types=1);

namespace SongKEdu\HocVu\Imports;

use SongKEdu\QuanTriTaiKhoan\Core\{FormError, Input, Queries};
use SongKEdu\HocVu\{Audit\Audit, Classes\ClassService};
use SongKEdu\GiaoVienHocSinh\{Attendance\AttendanceService, Gradebooks\GradebookService};

final class ImportService
{
    public function __construct(
        private Queries $q,
        private ClassService $classes,
        private AttendanceService $attendance,
        private GradebookService $grades,
    ) {}

    public function authorize(ImportKind $kind, ?int $context, array $user): void
    {
        Input::check($context !== null, 'Thiếu thông tin buổi học hoặc lớp.');
        if ($kind === ImportKind::Attendance) {
            $lesson = $this->attendance->owned($context, $user);
            $this->classes->open((int) $lesson['lop_hoc_id']);
            Input::check($this->attendance->canWrite($lesson, (int) $user['id']), 'Buổi này chưa có quyền ghi điểm danh.');
            return;
        }
        $this->grades->owned($context, $user);
        $this->classes->open($context);
        Input::check($this->grades->canWrite($this->grades->book($context), (int) $user['id']), 'Bảng điểm đang khóa.');
    }

    public function apply(ImportKind $kind, ?int $context, array $rows, array $user): int
    {
        $this->authorize($kind, $context, $user);
        $context = (int) $context;

        return $this->q->atomic(function () use ($kind, $context, $rows, $user): int {
            $seen = [];
            $batch = [];
            foreach ($rows as $line => $row) {
                try {
                    $registration = $this->registration($kind, $context, $row['ma_hoc_sinh']);
                    Input::check(!isset($seen[$registration]), 'Mã học sinh lặp trong tệp.');
                    $seen[$registration] = true;
                    if ($kind === ImportKind::Attendance) {
                        $status = strtoupper($row['trang_thai']);
                        Input::check(isset(AttendanceService::STATES[$status]), 'Trạng thái điểm danh không hợp lệ.');
                        $batch['status'][$registration] = $status;
                        $batch['note'][$registration] = Input::text($row['ghi_chu'], 'ghi chú', 255, false);
                    } else {
                        foreach (GradebookService::SKILLS as $key => $label) {
                            $batch['grade'][$registration][$key] = Input::decimal(str_replace(',', '.', $row[$key]), 1, 9, 1, true);
                        }
                        $batch['grade'][$registration]['review'] = Input::text($row['nhan_xet'], 'nhận xét', 3000, false);
                    }
                } catch (FormError $error) {
                    throw new FormError('Dòng ' . $line . '. ' . $error->getMessage());
                }
            }

            if ($kind === ImportKind::Attendance) {
                $this->attendance->save($context, $user, ['mode' => 'save'] + $batch);
                $table = 'buoi_hoc';
                $target = $context;
            } else {
                $this->grades->save($context, $user, ['mode' => 'save'] + $batch);
                $table = 'bang_diem';
                $target = (int) $this->grades->book($context)['id'];
            }

            Audit::write($this->q, (int) $user['id'], 'NHAP_DU_LIEU', $table, $target, count($rows) . ' dòng');
            return count($rows);
        });
    }

    private function registration(ImportKind $kind, int $context, string $code): int
    {
        if ($kind === ImportKind::Attendance) {
            $id = $this->q->scalar("SELECT d.id FROM buoi_hoc b JOIN dang_ky_lop d ON d.lop_hoc_id=b.lop_hoc_id
                JOIN hoc_sinh h ON h.id=d.hoc_sinh_id WHERE b.id=? AND h.ma_hoc_sinh=?
                AND EXISTS(SELECT 1 FROM hieu_luc_dang_ky e WHERE e.dang_ky_id=d.id AND e.tu_ngay<=DATE(b.bat_dau_luc)
                AND (e.den_ngay IS NULL OR e.den_ngay>DATE(b.bat_dau_luc)))", [$context, $code]);
        } else {
            $id = $this->q->scalar('SELECT d.id FROM dang_ky_lop d JOIN hoc_sinh h ON h.id=d.hoc_sinh_id
                WHERE d.lop_hoc_id=? AND h.ma_hoc_sinh=?', [$context, $code]);
        }
        Input::check((bool) $id, 'Mã học sinh không thuộc danh sách này: ' . $code . '.');
        return (int) $id;
    }
}
