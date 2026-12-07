<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Middleware;

use SongKEdu\QuanTriTaiKhoan\Core\HttpException;
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\QuanTriTaiKhoan\Accounts\Role;

final class RequireRole
{
    public function __construct(private AuthService $auth, private Role $role) {}

    public function __invoke(): void
    {
        if ($this->auth->role() !== $this->role) {
            throw new HttpException('Vai trò của bạn không có quyền truy cập trang này.', 403);
        }
    }
}
