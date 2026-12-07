<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Requests;

enum StudentRequestType: string
{
    case Account = 'CAP_TAI_KHOAN';
    case Profile = 'SUA_HO_SO';
}
