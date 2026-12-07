<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Shared;

use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

final class PortalNavigation
{
    /** Each entry contains its icon, label, destination and dashboard description. */
    public static function groups(Role $role): array
    {
        return match ($role) {
            Role::Admin => [
                'Quản trị' => [
                    ['users', 'Tài khoản', '/admin/accounts', 'Quản lý người dùng và vai trò.'],
                    ['file-spreadsheet', 'Tệp CSV', '/admin/spreadsheet', 'Nhập hoặc xuất dữ liệu CSV.'],
                    ['key-round', 'Yêu cầu cấp tài khoản', '/admin/account-requests', 'Xử lý yêu cầu cấp tài khoản học sinh.'],
                    ['history', 'Nhật ký', '/admin/audit', 'Tra cứu lịch sử thay đổi dữ liệu.'],
                    ['database', 'Sao lưu', '/admin/backups', 'Tạo bản sao và phục hồi dữ liệu.'],
                ],
            ],
            Role::Teacher => [
                'Giảng dạy' => [
                    ['school', 'Lớp và lịch dạy', '/teacher/teaching', 'Danh sách lớp, bài tập và bảng điểm.'],
                    ['clipboard-check', 'Điểm danh', '/teacher/attendance', 'Chọn lớp và điểm danh theo buổi.'],
                    ['calendar-check', 'Đề nghị lịch dạy', '/teacher/teaching#de-nghi-lich-day', 'Theo dõi báo nghỉ, đổi lịch và dạy bù.'],
                    ['inbox', 'Yêu cầu mở lại', '/teacher/teaching#yeu-cau-mo-lai', 'Theo dõi phản hồi và thời hạn sửa.'],
                ],
            ],
            Role::Student => [
                'Học tập' => [
                    ['book-open', 'Học tập của tôi', '/student/learning', 'Xem lớp, chuyên cần và kết quả học tập.'],
                    ['calendar-days', 'Lịch học', '/student/learning#lich-hoc', 'Tra cứu buổi học, giáo viên và phòng học.'],
                    ['notebook-pen', 'Bài tập', '/student/learning#bai-tap', 'Xem hạn nộp, nộp bài và đọc nhận xét.'],
                    ['inbox', 'Yêu cầu học vụ', '/student/learning/requests', 'Gửi yêu cầu đăng ký, chuyển lớp hoặc ngừng học.'],
                ],
                'Cá nhân' => [
                    ['contact', 'Hồ sơ của tôi', '/student/profile', 'Cập nhật thông tin liên hệ cá nhân.'],
                ],
            ],
        };
    }

    public static function current(Role $role, string $path, array $groups): string
    {
        $best = $role->path();
        foreach ($groups as $links) {
            foreach ($links as [, , $href]) {
                if (($path === $href || str_starts_with($path, $href.'/')) && strlen($href) > strlen($best)) {
                    $best = $href;
                }
            }
        }
        if ($best !== $role->path() || $path === $best) {
            return $best;
        }
        return match ($role) {
            Role::Teacher => preg_match('~^/teacher/lessons/[0-9]+(?:/import)?$~D',$path)
                ? '/teacher/attendance' : '/teacher/teaching',
            Role::Student => '/student/learning',
            Role::Admin => '/admin/accounts',
        };
    }

    public static function sectionId(string $title, int $index): string
    {
        return match ($title) {
            'Buổi dạy' => 'buoi-day',
            'Điểm danh' => 'diem-danh',
            'Đề nghị lịch dạy đã gửi' => 'de-nghi-lich-day',
            'Phân công giáo viên' => 'phan-cong',
            'Sinh lịch' => 'sinh-lich',
            'Trạng thái lớp' => 'trang-thai-lop',
            'Điều kiện kết thúc lớp' => 'dieu-kien-ket-thuc',
            'Hủy lớp' => 'huy-lop',
            'Lịch học' => 'lich-lop',
            'Xếp học sinh' => 'xep-hoc-sinh',
            'Yêu cầu mở lại đã gửi' => 'yeu-cau-mo-lai',
            'Lịch và điểm danh' => 'lich-hoc',
            'Bài tập' => 'bai-tap',
            default => 'phan-'.($index + 1),
        };
    }
}
