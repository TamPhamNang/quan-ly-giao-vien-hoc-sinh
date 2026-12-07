<?php
declare(strict_types=1);

use SongKEdu\QuanTriTaiKhoan\Core\{Queries, Response};
use SongKEdu\QuanTriTaiKhoan\Middleware\Authenticate;
use SongKEdu\QuanTriTaiKhoan\Accounts\{AccountRepository, AuthService};
use SongKEdu\GiaoVienHocSinh\Profiles\{StudentRepository, StudentService};
use SongKEdu\GiaoVienHocSinh\Requests\{LearningRequests, StudentRequestRepository, StudentRequestService};
use SongKEdu\GiaoVienHocSinh\{Assignments\AssignmentService, Attendance\AttendanceService,
    Gradebooks\GradebookService, LearningMaterials\DocumentStore, LearningMaterials\MaterialService,
    Scheduling\ScheduleService, Scheduling\TeachingChanges};
use SongKEdu\HocVu\{Classes\ClassService, Enrollments\EnrollmentService, Imports\ImportService};

$accounts = new AccountRepository($db);
$auth = new AuthService($accounts);
$authenticated = new Authenticate($auth);
$students = new StudentRepository($db);
$studentProfiles = new StudentService($db, $students);
$studentRequests = new StudentRequestRepository($db);
$studentWorkflow = new StudentRequestService($db, $students, $studentRequests, $accounts);

$queries = new Queries($db);
$passwords = new \SongKEdu\QuanTriTaiKhoan\Accounts\Passwords($queries);
$administration = new \SongKEdu\QuanTriTaiKhoan\Accounts\Administration($queries);
$workItems = new \SongKEdu\HocVu\Dashboard\WorkItems($queries);
$classes = new ClassService($queries);
$schedule = new ScheduleService($queries, $classes);
$enrollments = new EnrollmentService($queries, $classes);
$attendance = new AttendanceService($queries, $classes, $schedule, $enrollments);
$gradebooks = new GradebookService($queries, $classes, $enrollments);
$teachingChanges = new TeachingChanges($queries, $classes, $schedule);
$learningRequests = new LearningRequests($queries, $classes, $enrollments, $attendance, $gradebooks, $teachingChanges);
$documents = new DocumentStore($config['storage'] . '/uploads');
$materials = new MaterialService($queries, $documents, $classes, $attendance);
$assignments = new AssignmentService($queries, $classes, $documents);
$imports = new ImportService($queries, $classes, $attendance, $gradebooks);

$router->add('GET', '/', static fn () => Response::redirect($auth->role()?->path() ?? '/login'));

require __DIR__ . '/tuyen-xac-thuc.php';
require dirname(__DIR__, 2) . '/Admin/quan-tri-tuyen.php';
require dirname(__DIR__, 2) . '/GiaoVien/giao-vien-tuyen.php';
require dirname(__DIR__, 2) . '/HocSinh/hoc-sinh-tuyen.php';
