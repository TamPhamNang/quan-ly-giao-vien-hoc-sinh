<?php
declare(strict_types=1);

use SongKEdu\QuanTriTaiKhoan\Core\Database;
use SongKEdu\QuanTriTaiKhoan\Core\Router;

$root = dirname(__DIR__, 3);
$config = require __DIR__ . '/../CauHinh/cau-hinh-ung-dung.php';
date_default_timezone_set($config['timezone']);
ini_set('session.use_strict_mode', '1');
$localInstance = getenv('SONGKEDU_STORAGE');
if ($localInstance) {
    $sessionPath = $config['storage'] . '/sessions';
    if (!is_dir($sessionPath) && !mkdir($sessionPath, 0770, true) && !is_dir($sessionPath)) {
        throw new RuntimeException('Cannot create session directory.');
    }
    session_save_path($sessionPath);
}
session_name($localInstance ? 'songkedu_qa_' . substr(hash('sha256', $localInstance), 0, 10) : 'songkedu_session');
session_set_cookie_params([
    'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Cache-Control: no-store');

$db = Database::connect($config['database']);
$router = new Router();
require $root . '/MaNguon/Chung/DieuHuong/tuyen-chung.php';
return $router;
