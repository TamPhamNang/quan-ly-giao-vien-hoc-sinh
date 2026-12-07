<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Auth\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Input,WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\{AuthService,Passwords};

final class PasswordController extends WorkspaceController
{
    public function __construct(AuthService $auth, \SongKEdu\QuanTriTaiKhoan\Core\Queries $queries, private Passwords $passwords)
    {
        parent::__construct($auth,$queries);
    }

    public function show(): void
    {
        $this->page('Đổi mật khẩu', [[
            'text'=>$this->user()['can_doi_mat_khau'] ? 'Hãy đổi mật khẩu tạm để tiếp tục sử dụng tài khoản.' : null,
            'forms'=>[['action'=>'/account/password','fields'=>[
                ['current','Mật khẩu hiện tại','password',null,null,true],
                ['password','Mật khẩu mới','password',null,null,true],
                ['confirmation','Nhập lại mật khẩu mới','password',null,null,true],
            ],'buttons'=>[['Lưu mật khẩu']]]],
        ]]);
    }

    public function save(): void
    {
        $this->change(function (): string {
            $password = $this->passwords->change($this->actor(),$_POST);
            $this->auth->refreshPasswordSession($password);
            return $this->auth->role()->path();
        },'/account/password','Đã đổi mật khẩu.');
    }
}
