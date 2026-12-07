<?php
declare(strict_types=1);

namespace SongKEdu\HocVu\Dashboard;

use SongKEdu\QuanTriTaiKhoan\Core\Queries;
use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

final class DashboardSummary
{
    public function __construct(private Queries $queries) {}

    public function counts(Role $role, array $user): array
    {
        return match ($role) {
            Role::Admin => $this->queries->row("SELECT
                (SELECT COUNT(*) FROM tai_khoan WHERE trang_thai='HOAT_DONG') AS accounts,
                (SELECT COUNT(*) FROM tai_khoan WHERE trang_thai='BI_KHOA') AS locked,
                (SELECT COUNT(*) FROM yeu_cau WHERE loai='CAP_TAI_KHOAN' AND trang_thai='CHO_XU_LY') AS requests"),
            Role::Teacher => $this->queries->row("SELECT
                (SELECT COUNT(DISTINCT lop_hoc_id) FROM phan_cong_giang_day WHERE giao_vien_id=?) AS classes,
                (SELECT COUNT(*) FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id
                    WHERE p.giao_vien_id=? AND b.trang_thai='DA_LEN_LICH' AND b.bat_dau_luc>=NOW()) AS lessons,
                (SELECT COUNT(*) FROM yeu_cau WHERE nguoi_gui_id=? AND loai IN ('MO_DIEM_DANH','MO_BANG_DIEM','DOI_LICH_DAY') AND trang_thai='CHO_XU_LY') AS requests",
                [$user['giao_vien_id'],$user['giao_vien_id'],$user['id']]),
            Role::Student => $this->queries->row("SELECT
                (SELECT COUNT(*) FROM v_dang_ky_dang_hieu_luc d JOIN lop_hoc l ON l.id=d.lop_hoc_id
                    WHERE d.hoc_sinh_id=? AND l.trang_thai IN ('CHUAN_BI','DANG_HOC')) AS classes,
                (SELECT COUNT(*) FROM bai_tap a JOIN v_dang_ky_dang_hieu_luc d ON d.lop_hoc_id=a.lop_hoc_id
                    JOIN lop_hoc l ON l.id=a.lop_hoc_id WHERE d.hoc_sinh_id=? AND a.han_nop_luc>NOW()
                    AND l.trang_thai IN ('CHUAN_BI','DANG_HOC') AND NOT EXISTS
                    (SELECT 1 FROM bai_nop n WHERE n.bai_tap_id=a.id AND n.dang_ky_id=d.dang_ky_id)) AS assignments,
                (SELECT COUNT(*) FROM yeu_cau WHERE nguoi_gui_id=? AND loai IN ('DANG_KY_LOP','CHUYEN_LOP','NGUNG_HOC') AND trang_thai='CHO_XU_LY') AS requests",
                [$user['hoc_sinh_id'],$user['hoc_sinh_id'],$user['id']]),
        };
    }
}
