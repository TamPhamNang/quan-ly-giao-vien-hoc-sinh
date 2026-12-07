<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\Shared;

final class DisplayState
{
    public static function label(string $value): string
    {
        return match ($value) {
            'CHUAN_BI'=>'Chuẩn bị', 'DANG_HOC'=>'Đang học', 'KET_THUC'=>'Kết thúc',
            'DA_HUY'=>'Đã hủy', 'DA_LEN_LICH'=>'Đã lên lịch', 'HOAN_TAT'=>'Hoàn tất',
            'CHO_XU_LY'=>'Chờ xử lý', 'DA_DUYET'=>'Đã duyệt', 'TU_CHOI'=>'Từ chối',
            'NHAP'=>'Bản nháp', 'DA_CONG_BO'=>'Đã công bố', 'DANG_SUA'=>'Đang sửa',
            'CO_MAT'=>'Có mặt', 'DI_MUON'=>'Đi muộn', 'NGHI_CO_PHEP'=>'Nghỉ có phép',
            'NGHI_KHONG_PHEP'=>'Nghỉ không phép', 'CHINH'=>'Lớp chính', 'PHU_DAO'=>'Phụ đạo',
            'DANG_TAO'=>'Đang tạo', 'THANH_CONG'=>'Thành công', 'THAT_BAI'=>'Thất bại',
            'CHUYEN_LOP'=>'Chuyển lớp', 'NGUNG_HOC'=>'Ngừng học', 'KET_THUC_LOP'=>'Kết thúc lớp',
            'HUY_DANG_KY'=>'Hủy đăng ký',
            default => $value,
        };
    }
}
