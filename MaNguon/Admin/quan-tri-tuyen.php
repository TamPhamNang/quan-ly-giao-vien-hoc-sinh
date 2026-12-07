<?php
declare(strict_types=1);

use SongKEdu\QuanTriTaiKhoan\Core\View;
use SongKEdu\QuanTriTaiKhoan\Middleware\RequireRole;
use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

$adminAccess = [$authenticated, new RequireRole($auth, Role::Admin)];
$router->add('GET', '/admin', static fn () => View::render('quan-tri-tong-quan', [
    'title' => 'Quản trị viên', 'user' => $auth->user(), 'role' => Role::Admin, 'counts' => (new \SongKEdu\HocVu\Dashboard\DashboardSummary($queries))->counts(Role::Admin, $auth->user()),
]), $adminAccess);

$accountRequests = new \SongKEdu\QuanTriTaiKhoan\Admin\Controllers\AccountRequestController($auth, $students, $studentRequests, $studentWorkflow, $queries);
$router->add('GET', '/admin/account-requests', $accountRequests->index(...), $adminAccess);
$router->add('GET', '/admin/account-requests/{id}', $accountRequests->show(...), $adminAccess);
$router->add('POST', '/admin/account-requests/{id}', $accountRequests->review(...), [...$adminAccess, \SongKEdu\QuanTriTaiKhoan\Middleware\Csrf::verify(...)]);

$ops = new \SongKEdu\QuanTriTaiKhoan\Admin\Controllers\OperationsController($auth,$queries,
    new \SongKEdu\QuanTriTaiKhoan\Backups\BackupService($queries,$config['storage']));
$adminWrite = [...$adminAccess, \SongKEdu\QuanTriTaiKhoan\Middleware\Csrf::verify(...)];
$spreadsheet = new \SongKEdu\QuanTriTaiKhoan\Admin\Controllers\SpreadsheetController($auth, $queries);
$router->add('GET', '/admin/spreadsheet/export', $spreadsheet->export(...), $adminAccess);
$router->add('GET', '/admin/spreadsheet', $spreadsheet->index(...), $adminAccess);
$router->add('POST', '/admin/spreadsheet', $spreadsheet->upload(...), $adminWrite);
$router->add('GET','/admin/backups',$ops->backups(...),$adminAccess);
$router->add('POST','/admin/backups',$ops->create(...),$adminWrite);
$router->add('GET','/admin/backups/{id}',$ops->detail(...),$adminAccess);
$router->add('POST','/admin/backups/{id}',$ops->restore(...),$adminWrite);
$router->add('GET','/admin/audit',$ops->audit(...),$adminAccess);

$accountAdmin = new \SongKEdu\QuanTriTaiKhoan\Admin\Controllers\AccountController($auth,$queries,$administration,$passwords);
$router->add('GET','/admin/accounts',$accountAdmin->index(...),$adminAccess);
$router->add('POST','/admin/accounts',$accountAdmin->create(...),$adminWrite);
$router->add('GET','/admin/accounts/{id}',$accountAdmin->show(...),$adminAccess);
$router->add('POST','/admin/accounts/{id}',$accountAdmin->update(...),$adminWrite);
$router->add('GET','/admin/teacher-requests/{id}',$accountAdmin->teacher(...),$adminAccess);
$router->add('POST','/admin/teacher-requests/{id}',$accountAdmin->reviewTeacher(...),$adminWrite);
