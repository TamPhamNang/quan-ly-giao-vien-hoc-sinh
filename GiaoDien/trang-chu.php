<?php
declare(strict_types=1);

$projectRoot=dirname(__DIR__);
$scriptPath=str_replace('\\','/',(string)($_SERVER['SCRIPT_NAME'] ?? '/trang-chu.php'));
$basePath=rtrim(str_replace('\\','/',dirname($scriptPath)),'/.');
if ($basePath==='') { $basePath=''; }
define('SONGKEdu_BASE_PATH',$basePath);

require $projectRoot.'/MaNguon/tu-nap.php';

try {
    $router=require $projectRoot.'/MaNguon/Chung/DieuHuong/khoi-dong.php';
    $path=parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH) ?: '/';
    if ($basePath!=='' && ($path===$basePath || str_starts_with($path,$basePath.'/'))) {
        $path=substr($path,strlen($basePath)) ?: '/';
    }
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET',$path);
} catch (Throwable $error) {
    SongKEdu\QuanTriTaiKhoan\Core\ExceptionHandler::handle($error);
}
