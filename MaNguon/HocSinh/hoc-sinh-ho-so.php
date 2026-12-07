<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Student\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\FormError;
use SongKEdu\QuanTriTaiKhoan\Core\Response;
use SongKEdu\QuanTriTaiKhoan\Core\View;
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\GiaoVienHocSinh\Profiles\StudentFields;
use SongKEdu\GiaoVienHocSinh\Profiles\StudentRepository;
use SongKEdu\GiaoVienHocSinh\Profiles\StudentService;
use SongKEdu\GiaoVienHocSinh\Requests\StudentRequestRepository;
use SongKEdu\GiaoVienHocSinh\Requests\StudentRequestService;
use SongKEdu\GiaoVienHocSinh\Requests\StudentRequestType;

final class ProfileController
{
    private const BASE = '/student/profile';

    public function __construct(
        private AuthService $auth, private StudentRepository $students, private StudentService $profiles,
        private StudentRequestRepository $requests, private StudentRequestService $workflow,
    ) {}

    public function show(): void
    {
        $student = $this->students->get($this->studentId());
        $requests = $this->requests->list(StudentRequestType::Profile, $this->studentId());
        $this->render('show', 'Hồ sơ của tôi', compact('student', 'requests'));
    }

    public function contact(): void
    {
        $this->form(false);
    }

    public function requestForm(): void
    {
        $this->form(true);
    }

    public function updateContact(): void
    {
        $this->submit(false);
    }

    public function createRequest(): void
    {
        $this->submit(true);
    }

    private function submit(bool $request): void
    {
        try {
            if ($request) {
                $this->workflow->requestProfile($this->studentId(), (int) $this->auth->user()['id'], $_POST);
            } else {
                $this->profiles->updateContact($this->studentId(), $_POST);
            }
        } catch (FormError $error) {
            http_response_code(422);
            $this->form($request, $_POST, $error->getMessage());
            return;
        }
        $_SESSION['flash'] = $request ? 'Đã gửi yêu cầu sửa hồ sơ cho giáo vụ.' : 'Đã lưu thông tin liên hệ.';
        Response::redirect(self::BASE);
    }

    private function form(bool $request, ?array $values = null, ?string $error = null): void
    {
        $student = $this->students->get($this->studentId());
        $values ??= $student;
        $fields = $request ? StudentFields::PROTECTED : StudentFields::CONTACT;
        $version = is_string($values['profile_version'] ?? null)
            ? $values['profile_version'] : StudentRequestService::profileVersion($student);
        $cancel = self::BASE;
        $action = self::BASE . ($request ? '/requests' : '/contact');
        $this->render('form', $request ? 'Yêu cầu sửa hồ sơ' : 'Sửa thông tin liên hệ',
            compact('values', 'fields', 'version', 'cancel', 'action', 'request', 'error'));
    }

    private function studentId(): int
    {
        return (int) $this->auth->user()['hoc_sinh_id'];
    }

    private function render(string $view, string $title, array $data): void
    {
        $template = $view === 'form' ? 'hoc-sinh-bieu-mau-ho-so' : 'hoc-sinh-chi-tiet-ho-so';
        View::render($template, $data + [
            'title' => $title, 'user' => $this->auth->user(), 'role' => $this->auth->role(),
        ]);
    }
}
