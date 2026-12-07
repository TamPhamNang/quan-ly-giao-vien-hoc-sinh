<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Auth\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\Response;
use SongKEdu\QuanTriTaiKhoan\Core\View;
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;

final class LoginController
{
    public function __construct(private AuthService $auth) {}

    public function show(): void
    {
        if ($this->auth->role() !== null) {
            Response::redirect($this->auth->user()['can_doi_mat_khau'] ? '/account/password' : $this->auth->role()->path());
        }
        $this->render('');
    }

    public function submit(): void
    {
        if ($this->auth->role() !== null) {
            Response::redirect($this->auth->user()['can_doi_mat_khau'] ? '/account/password' : $this->auth->role()->path());
        }
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($username !== '' && mb_strlen($username) <= 50 && $password !== ''
            && strlen($password) <= 4096 && $this->auth->login($username, $password)) {
            Response::redirect($this->auth->user()['can_doi_mat_khau'] ? '/account/password' : $this->auth->role()->path());
        }
        http_response_code(422);
        $this->render(mb_substr($username, 0, 50), 'Thông tin đăng nhập không hợp lệ hoặc tài khoản đã bị khóa.');
    }

    public function logout(): void
    {
        $this->auth->logout();
        Response::redirect('/login');
    }

    private function render(string $username, ?string $error = null): void
    {
        View::render('dang-nhap', [
            'title' => 'Đăng nhập', 'username' => $username, 'error' => $error,
        ]);
    }
}
