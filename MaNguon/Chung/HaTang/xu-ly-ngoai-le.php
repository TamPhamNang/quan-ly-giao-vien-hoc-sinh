<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Core;

final class ExceptionHandler
{
    public static function handle(\Throwable $error): void
    {
        if ($error instanceof HttpException) {
            $message = $error->getMessage();
            http_response_code($error->getCode());
        } elseif ($error instanceof FormError) {
            $message = $error->getMessage();
            http_response_code(422);
        } else {
            $reference = bin2hex(random_bytes(4));
            $dir = dirname(__DIR__,2) . '/DuLieuChay/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0770, true);
            }
            $sqlState = $error instanceof \PDOException ? (string) ($error->errorInfo[0] ?? $error->getCode()) : '';
            $driverCode = $error instanceof \PDOException ? (string) ($error->errorInfo[1] ?? '') : '';
            $line = sprintf("[%s] %s %s sqlstate=%s driver=%s (%s:%d)\n", date(DATE_ATOM), $reference,
                get_class($error), $sqlState, $driverCode, $error->getFile(), $error->getLine());
            if (!@error_log($line, 3, $dir . '/app.log')) {
                error_log($line);
            }
            http_response_code(500);
            $message = 'Đã xảy ra lỗi. Mã tra cứu: ' . $reference;
        }
        View::render('trang-loi', ['title' => 'Thông báo', 'message' => $message]);
    }
}
