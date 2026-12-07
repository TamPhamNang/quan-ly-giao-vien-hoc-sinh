<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Middleware;

use SongKEdu\QuanTriTaiKhoan\Core\Response;
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;

final class Authenticate
{
    public function __construct(private AuthService $auth) {}

    public function __invoke(): void
    {
        if ($this->auth->user() === null) {
            Response::redirect('/login');
        }
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH);
        if ($this->auth->user()['can_doi_mat_khau'] && !in_array($path,['/account/password','/logout'],true)) {
            Response::redirect('/account/password');
        }
    }
}
