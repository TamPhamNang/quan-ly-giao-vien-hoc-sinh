<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Teacher\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Queries,WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\HocVu\Imports\ImportService;
use SongKEdu\GiaoVienHocSinh\Shared\ImportScreen;

final class ImportController extends WorkspaceController
{
    use ImportScreen;

    public function __construct(AuthService $auth,Queries $q,private ImportService $imports)
    {
        parent::__construct($auth,$q);
    }
}
