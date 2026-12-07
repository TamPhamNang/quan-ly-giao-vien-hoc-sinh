<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Core;

final class Response
{
    public static function redirect(string $path): never
    {
        $base=defined('SONGKEDU_BASE_PATH')?SONGKEdu_BASE_PATH:'';
        if ($base!=='' && str_starts_with($path,'/') && !str_starts_with($path,'//')
            && $path!==$base && !str_starts_with($path,$base.'/')) {
            $path=$base.$path;
        }
        header('Location: ' . $path, true, 303);
        exit;
    }
}
