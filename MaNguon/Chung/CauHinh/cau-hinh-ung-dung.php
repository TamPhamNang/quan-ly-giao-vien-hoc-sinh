<?php
declare(strict_types=1);

$root=dirname(__DIR__,3);
$databaseFile=getenv('SONGKEDU_DB_CONFIG') ?: $root.'/CauHinh/ket-noi.php';
if (!is_file($databaseFile)) { $databaseFile=$root.'/CauHinh/ket-noi-mau.php'; }

return [
    'timezone' => 'Asia/Ho_Chi_Minh',
    'storage' => getenv('SONGKEDU_STORAGE') ?: $root.'/DuLieuChay',
    'database' => require $databaseFile,
];
