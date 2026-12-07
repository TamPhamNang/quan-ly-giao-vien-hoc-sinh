<?php
declare(strict_types=1);

namespace SongKEdu\HocVu\Imports;

enum ImportKind: string
{
    case Attendance = 'attendance';
    case Grades = 'grades';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Điểm danh',
            self::Grades => 'Điểm cuối lớp',
        };
    }

    public function columns(): array
    {
        return match ($this) {
            self::Attendance => ['ma_hoc_sinh', 'trang_thai', 'ghi_chu'],
            self::Grades => ['ma_hoc_sinh', 'nghe', 'noi', 'doc', 'viet', 'nhan_xet'],
        };
    }

    public function note(): string
    {
        return match ($this) {
            self::Attendance => 'Dùng mã học sinh trong danh sách buổi. Trạng thái: CO_MAT, DI_MUON, NGHI_CO_PHEP, NGHI_KHONG_PHEP. Nhập sẽ lưu điểm danh; chốt buổi thực hiện riêng.',
            self::Grades => 'Dùng mã học sinh trong danh sách lớp. Nhập 4 kỹ năng từ 1 đến 9, tối đa một chữ số thập phân; ô trống sẽ để trống tại dòng đó. Công bố bảng điểm thực hiện riêng.',
        };
    }
}
