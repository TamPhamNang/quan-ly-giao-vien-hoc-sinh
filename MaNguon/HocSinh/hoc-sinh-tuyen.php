<?php
declare(strict_types=1);

use SongKEdu\QuanTriTaiKhoan\Core\View;
use SongKEdu\QuanTriTaiKhoan\Middleware\RequireRole;
use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

$studentAccess = [$authenticated, new RequireRole($auth, Role::Student)];
$router->add('GET', '/student', static fn () => View::render('hoc-sinh-tong-quan', [
    'title' => 'Học sinh', 'user' => $auth->user(), 'role' => Role::Student, 'workItems' => $workItems->forRole(Role::Student, $auth->user()), 'counts' => (new \SongKEdu\HocVu\Dashboard\DashboardSummary($queries))->counts(Role::Student, $auth->user()),
]), $studentAccess);

$myProfile = new \SongKEdu\GiaoVienHocSinh\Student\Controllers\ProfileController($auth, $students, $studentProfiles, $studentRequests, $studentWorkflow);
$studentWrite = [...$studentAccess, \SongKEdu\QuanTriTaiKhoan\Middleware\Csrf::verify(...)];
$router->add('GET', '/student/profile', $myProfile->show(...), $studentAccess);
$router->add('GET', '/student/profile/contact', $myProfile->contact(...), $studentAccess);
$router->add('POST', '/student/profile/contact', $myProfile->updateContact(...), $studentWrite);
$router->add('GET', '/student/profile/requests', $myProfile->requestForm(...), $studentAccess);
$router->add('POST', '/student/profile/requests', $myProfile->createRequest(...), $studentWrite);

$learning = new \SongKEdu\GiaoVienHocSinh\Student\Controllers\LearningController($auth,$queries,$learningRequests,$assignments,$materials);
$router->add('GET', '/student/learning', $learning->index(...), $studentAccess);
$router->add('GET', '/student/learning/requests', $learning->requests(...), $studentAccess);
$router->add('POST', '/student/learning/requests', $learning->sendRequest(...), $studentWrite);
$router->add('GET', '/student/assignments/{id}', $learning->assignment(...), $studentAccess);
$router->add('POST', '/student/assignments/{id}', $learning->submit(...), $studentWrite);
$router->add('GET', '/student/material-files/{id}', $learning->materialFile(...), $studentAccess);
$router->add('GET', '/student/assignment-files/{id}', $learning->assignmentFile(...), $studentAccess);
$router->add('GET', '/student/submission-files/{id}', $learning->submissionFile(...), $studentAccess);
