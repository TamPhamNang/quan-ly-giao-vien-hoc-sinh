<?php
declare(strict_types=1);
namespace SongKEdu\HocVu\Audit;

use SongKEdu\QuanTriTaiKhoan\Core\Queries;

final class Audit
{
    public static function write(Queries $q, int $actor, string $action, string $table, int $id, ?string $note = null): void
    {
        $q->run('INSERT INTO nhat_ky_thay_doi(nguoi_thuc_hien_id,hanh_dong,bang_doi_tuong,doi_tuong_id,ly_do) VALUES(?,?,?,?,?)',
            [$actor,$action,$table,$id,$note]);
    }
}
