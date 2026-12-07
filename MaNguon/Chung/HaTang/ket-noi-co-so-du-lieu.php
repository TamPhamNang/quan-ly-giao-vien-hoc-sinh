<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Core;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(array $db): PDO
    {
        foreach (['host','port','database','username','password'] as $key) {
            if (!array_key_exists($key,$db)) { throw new RuntimeException('Thiếu thông tin kết nối cơ sở dữ liệu.'); }
        }
        $dsn = 'mysql:host=' . $db['host'] . ';port=' . $db['port']
            . ';dbname=' . $db['database'] . ';charset=utf8mb4';
        $connection = new PDO($dsn, $db['username'], $db['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $connection->exec("SET time_zone = '+07:00'");
        return $connection;
    }
}
