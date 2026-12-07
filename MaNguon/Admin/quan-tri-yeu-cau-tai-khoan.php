<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Admin\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{FormError,Queries};
use SongKEdu\QuanTriTaiKhoan\Core\Response;
use SongKEdu\QuanTriTaiKhoan\Core\View;
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\GiaoVienHocSinh\Profiles\StudentRepository;
use SongKEdu\GiaoVienHocSinh\Requests\StudentRequestRepository;
use SongKEdu\GiaoVienHocSinh\Requests\StudentRequestService;
use SongKEdu\GiaoVienHocSinh\Requests\StudentRequestType;

final class AccountRequestController
{
    private const BASE = '/admin/account-requests';
    private const TYPE = StudentRequestType::Account;

    public function __construct(
        private AuthService $auth, private StudentRepository $students,
        private StudentRequestRepository $requests, private StudentRequestService $workflow, private Queries $queries,
    ) {}

    public function index(): void
    {
        $type = $_GET['type'] ?? '';
        $status = $_GET['status'] ?? '';
        $types = ['student'=>'Học sinh','teacher'=>'Giáo viên'];
        $statuses = ['CHO_XU_LY'=>'Chờ xử lý','DA_DUYET'=>'Đã duyệt','TU_CHOI'=>'Từ chối'];
        $type = is_string($type) && isset($types[$type]) ? $type : '';
        $status = is_string($status) && isset($statuses[$status]) ? $status : '';
        $requests = $this->queries->all("SELECT y.*,COALESCE(s.ho_ten,g.ho_ten) ho_ten,
            COALESCE(s.ma_hoc_sinh,g.ma_giao_vien) code,a.ten_hien_thi nguoi_gui,
            IF(y.hoc_sinh_id IS NULL,'teacher','student') target
            FROM yeu_cau y LEFT JOIN hoc_sinh s ON s.id=y.hoc_sinh_id LEFT JOIN giao_vien g ON g.id=y.giao_vien_id
            JOIN tai_khoan a ON a.id=y.nguoi_gui_id WHERE y.loai='CAP_TAI_KHOAN'
            AND (?='' OR IF(y.hoc_sinh_id IS NULL,'teacher','student')=?)
            AND (?='' OR y.trang_thai=?) ORDER BY (y.trang_thai='CHO_XU_LY') DESC,y.id DESC",
            [$type,$type,$status,$status]);
        $this->render('index', compact('requests','types','statuses','type','status'));
    }

    public function show(int $id): void
    {
        $this->detail($id);
    }

    public function review(int $id): void
    {
        try {
            $this->workflow->review(self::TYPE, $id, (int) $this->auth->user()['id'], $_POST);
        } catch (FormError $error) {
            http_response_code(422);
            $this->detail($id, $error->getMessage());
            return;
        }
        $_SESSION['flash'] = 'Đã xử lý yêu cầu.';
        Response::redirect(self::BASE . '/' . $id);
    }

    private function detail(int $id, ?string $error = null): void
    {
        $request = $this->requests->get(self::TYPE, $id);
        $student = $this->students->get((int) $request['hoc_sinh_id']);
        $this->render('show', compact('request', 'student', 'error'));
    }

    private function render(string $view, array $data): void
    {
        $template = $view === 'index'
            ? 'quan-tri-yeu-cau-tai-khoan-danh-sach'
            : 'quan-tri-yeu-cau-tai-khoan-chi-tiet';
        View::render($template, $data + [
            'title' => 'Yêu cầu cấp tài khoản', 'base' => self::BASE,
            'user' => $this->auth->user(), 'role' => $this->auth->role(),
        ]);
    }
}
