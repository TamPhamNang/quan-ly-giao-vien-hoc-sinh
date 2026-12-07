<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Middleware;

use SongKEdu\QuanTriTaiKhoan\Core\HttpException;

final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verify(): void
    {
        $provided = $_POST['_csrf'] ?? null;
        if (!is_string($provided) || !hash_equals(self::token(), $provided)) {
            throw new HttpException('Phiên biểu mẫu đã hết hạn. Hãy tải lại trang.', 403);
        }
    }
}
