<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Admin\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Queries, WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\{Administration, AuthService, Passwords, Role};

final class AccountController extends WorkspaceController
{
    public function __construct(AuthService $auth,Queries $q,private Administration $accounts, private Passwords $passwords) { parent::__construct($auth,$q); }

    public function index(): void
    {
        $accounts=$this->q->all("SELECT id,ten_dang_nhap,ten_hien_thi,vai_tro,trang_thai FROM tai_khoan
            WHERE vai_tro IN ('QUAN_TRI','GIAO_VIEN','HOC_SINH') ORDER BY id");
        $this->page('Tài khoản',[
            ['links'=>[['Yêu cầu cấp tài khoản','/admin/account-requests']]],
            ['title'=>'Danh sách tài khoản','headers'=>['Tên đăng nhập','Tên hiển thị','Vai trò','Trạng thái'],'rows'=>array_map(static fn($a)=>[
                [$a['ten_dang_nhap'],'/admin/accounts/'.$a['id']],$a['ten_hien_thi'],Role::from($a['vai_tro'])->label(),
                $a['trang_thai']==='HOAT_DONG'?'Hoạt động':'Bị khóa'],$accounts)],
            ['title'=>'Thêm tài khoản nhân sự','forms'=>[['action'=>'/admin/accounts','fields'=>[
                ['name','Tên hiển thị','text',null,null,true],
                ...$this->credentials()],
                'buttons'=>[['Tạo tài khoản']]]]],
        ]);
    }

    public function create(): void
    {
        $this->change(fn ()=>'/admin/accounts/'.$this->accounts->createStaff($_POST,$this->actor()),'/admin/accounts');
    }

    public function show(int $id): void
    {
        $a=$this->q->row("SELECT id,ten_dang_nhap,ten_hien_thi,vai_tro,trang_thai FROM tai_khoan
            WHERE id=? AND vai_tro IN ('QUAN_TRI','GIAO_VIEN','HOC_SINH')",[$id]);
        $path='/admin/accounts/'.$id;
        $active=$a['trang_thai']==='HOAT_DONG';
        $blocks=[['links'=>[['Danh sách tài khoản','/admin/accounts']],'text'=>$a['ten_dang_nhap'].' · '.Role::from($a['vai_tro'])->label()
            .' · '.($active?'Hoạt động':'Bị khóa')]];
        if ($id!==$this->actor()) {
            $blocks[]=['title'=>'Đặt lại mật khẩu','text'=>'Bàn giao mật khẩu tạm trực tiếp cho người dùng. Hệ thống yêu cầu đổi mật khẩu khi đăng nhập.',
                'forms'=>[['action'=>$path,'fields'=>[['password','Mật khẩu tạm','password',null,null,true],
                    ['confirmation','Nhập lại mật khẩu tạm','password',null,null,true],['reason','Lý do','textarea',null,null,true]],
                    'buttons'=>[['Lưu mật khẩu tạm','mode','reset-password']]]]];
            $blocks[]=['title'=>'Trạng thái tài khoản','forms'=>[['action'=>$path,'fields'=>[['reason','Lý do','textarea',null,null,true]],
                'buttons'=>[[$active?'Khóa tài khoản':'Mở khóa tài khoản','mode',$active?'lock':'unlock']]]]];
        }
        $this->page($a['ten_hien_thi'],$blocks);
    }

    public function update(int $id): void
    {
        $this->change(fn ()=>($_POST['mode'] ?? null)==='reset-password'
            ? $this->passwords->reset($id,$this->actor(),$_POST) : $this->accounts->change($id,$this->actor(),$_POST),'/admin/accounts/'.$id);
    }

    public function teacher(int $id): void
    {
        $r=$this->accounts->teacherRequest($id);
        $path='/admin/teacher-requests/'.$id;
        $blocks=[['links'=>[['Danh sách yêu cầu cấp tài khoản','/admin/account-requests']],'text'=>$r['ma_giao_vien'].' · '.$r['trang_thai']
            ."\n".($r['phan_hoi'] ?? '')]];
        if ($r['trang_thai']==='CHO_XU_LY') {
            $blocks[]=['title'=>'Cấp tài khoản','forms'=>[['action'=>$path,'fields'=>$this->credentials(),
                'buttons'=>[['Cấp tài khoản','decision','approve']]]]];
            $blocks[]=['title'=>'Từ chối','forms'=>[['action'=>$path,'fields'=>[['reason','Lý do','textarea',null,null,true]],
                'buttons'=>[['Từ chối','decision','reject']]]]];
        }
        $this->page('Cấp tài khoản · '.$r['ho_ten'],$blocks);
    }

    public function reviewTeacher(int $id): void
    {
        $this->change(fn ()=>$this->accounts->resolveTeacher($id,$this->actor(),$_POST),'/admin/teacher-requests/'.$id);
    }

    private function credentials(): array
    {
        return [['username','Tên đăng nhập','text',null,null,true],['password','Mật khẩu ban đầu','password',null,null,true]];
    }
}
