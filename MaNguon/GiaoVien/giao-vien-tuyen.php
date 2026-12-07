<?php
declare(strict_types=1);

use SongKEdu\QuanTriTaiKhoan\Core\View;
use SongKEdu\QuanTriTaiKhoan\Middleware\RequireRole;
use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

$teacherAccess = [$authenticated, new RequireRole($auth, Role::Teacher)];
$router->add('GET', '/teacher', static fn () => View::render('giao-vien-tong-quan', [
    'title' => 'Giáo viên', 'user' => $auth->user(), 'role' => Role::Teacher, 'workItems' => $workItems->forRole(Role::Teacher, $auth->user()), 'counts' => (new \SongKEdu\HocVu\Dashboard\DashboardSummary($queries))->counts(Role::Teacher, $auth->user()),
]), $teacherAccess);

$teacherWrite = [...$teacherAccess, \SongKEdu\QuanTriTaiKhoan\Middleware\Csrf::verify(...)];
$teaching = new \SongKEdu\GiaoVienHocSinh\Teacher\Controllers\TeachingController($auth,$queries,$attendance,$enrollments,$gradebooks,$learningRequests,$teachingChanges);
$content = new \SongKEdu\GiaoVienHocSinh\Teacher\Controllers\ContentController($auth,$queries,$attendance,$materials,$assignments);
$router->add('GET', '/teacher/teaching', $teaching->index(...), $teacherAccess);
$router->add('GET', '/teacher/attendance', $teaching->attendanceIndex(...), $teacherAccess);
$router->add('GET', '/teacher/attendance/{id}', $teaching->attendanceClass(...), $teacherAccess);
$router->add('GET', '/teacher/lessons/{id}/schedule-request', $teaching->scheduleRequestForm(...), $teacherAccess);
$router->add('GET', '/teacher/lessons/{id}', $teaching->attendance(...), $teacherAccess);
$router->add('POST', '/teacher/lessons/{id}', $teaching->saveAttendance(...), $teacherWrite);
$router->add('POST', '/teacher/lessons/{id}/reopen', $teaching->reopenAttendance(...), $teacherWrite);
$router->add('GET', '/teacher/grades/{id}', $teaching->grades(...), $teacherAccess);
$router->add('POST', '/teacher/grades/{id}', $teaching->saveGrades(...), $teacherWrite);
$router->add('POST', '/teacher/grades/{id}/reopen', $teaching->reopenGrades(...), $teacherWrite);
$router->add('GET', '/teacher/lessons/{id}/materials', $content->materials(...), $teacherAccess);
$router->add('POST', '/teacher/lessons/{id}/materials', $content->saveMaterial(...), $teacherWrite);
$router->add('GET', '/teacher/classes/{id}/assignments', $content->classAssignments(...), $teacherAccess);
$router->add('POST', '/teacher/classes/{id}/assignments', $content->createAssignment(...), $teacherWrite);
$router->add('GET', '/teacher/assignments/{id}', $content->assignment(...), $teacherAccess);
$router->add('POST', '/teacher/assignments/{id}', $content->updateAssignment(...), $teacherWrite);
$router->add('POST', '/teacher/submissions/{id}/grade', $content->grade(...), $teacherWrite);
$router->add('GET', '/teacher/material-files/{id}', $content->materialFile(...), $teacherAccess);
$router->add('GET', '/teacher/assignment-files/{id}', $content->assignmentFile(...), $teacherAccess);
$router->add('GET', '/teacher/submission-files/{id}', $content->submissionFile(...), $teacherAccess);
$router->add('GET','/teacher/classes/{id}/roster',$teaching->roster(...),$teacherAccess);

$teacherImport = new \SongKEdu\GiaoVienHocSinh\Teacher\Controllers\ImportController($auth,$queries,$imports);
$router->add('GET','/teacher/lessons/{id}/import',static fn (int $id)=>$teacherImport->show(\SongKEdu\HocVu\Imports\ImportKind::Attendance,'/teacher/lessons/' .$id. '/import','/teacher/lessons/' .$id. '',$id),$teacherAccess);
$router->add('POST','/teacher/lessons/{id}/import',static fn (int $id)=>$teacherImport->submit(\SongKEdu\HocVu\Imports\ImportKind::Attendance,'/teacher/lessons/' .$id. '/import','/teacher/lessons/' .$id. '',$id),$teacherWrite);
$router->add('GET','/teacher/lessons/{id}/import/template.csv',static fn (int $id)=>$teacherImport->template(\SongKEdu\HocVu\Imports\ImportKind::Attendance,'csv',$id),$teacherAccess);

$router->add('GET','/teacher/grades/{id}/import',static fn (int $id)=>$teacherImport->show(\SongKEdu\HocVu\Imports\ImportKind::Grades,'/teacher/grades/' .$id. '/import','/teacher/grades/' .$id. '',$id),$teacherAccess);
$router->add('POST','/teacher/grades/{id}/import',static fn (int $id)=>$teacherImport->submit(\SongKEdu\HocVu\Imports\ImportKind::Grades,'/teacher/grades/' .$id. '/import','/teacher/grades/' .$id. '',$id),$teacherWrite);
$router->add('GET','/teacher/grades/{id}/import/template.csv',static fn (int $id)=>$teacherImport->template(\SongKEdu\HocVu\Imports\ImportKind::Grades,'csv',$id),$teacherAccess);

$router->add('POST','/teacher/lessons/{id}/schedule-request',$teaching->requestSchedule(...),$teacherWrite);
