<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Accounts;

enum Role: string
{
    case Admin = 'QUAN_TRI';
    case Teacher = 'GIAO_VIEN';
    case Student = 'HOC_SINH';

    public function path(): string
    {
        return '/' . strtolower($this->name);
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị viên',
            self::Teacher => 'Giáo viên',
            self::Student => 'Học sinh',
        };
    }
}
