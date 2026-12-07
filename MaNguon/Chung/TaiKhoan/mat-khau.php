<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Accounts;

use SongKEdu\QuanTriTaiKhoan\Core\{Input,Queries};
use SongKEdu\HocVu\Audit\Audit;

final class Passwords
{
    public function __construct(private Queries $q) {}

    public function reset(int $id, int $actor, array $input): void
    {
        Input::check($id!==$actor,'Hãy dùng chức năng đổi mật khẩu cho tài khoản của bạn.');
        $reason = Input::text($input['reason'] ?? null,'lý do đặt lại',500);
        $hash = $this->hash($input);
        $this->q->atomic(function () use ($id,$actor,$reason,$hash): void {
            $this->q->row('SELECT id FROM tai_khoan WHERE id=? FOR UPDATE',[$id]);
            $this->q->run('UPDATE tai_khoan SET mat_khau_bam=?,can_doi_mat_khau=1 WHERE id=?',[$hash,$id]);
            Audit::write($this->q,$actor,'DAT_LAI_MAT_KHAU','tai_khoan',$id,$reason);
        });
    }

    public function change(int $id, array $input): string
    {
        $current = $input['current'] ?? null;
        Input::check(is_string($current) && strlen($current)<=72 && !str_contains($current,"\0"),'Mật khẩu hiện tại không hợp lệ.');
        $hash = $this->hash($input);
        return $this->q->atomic(function () use ($id,$input,$current,$hash): string {
            $row = $this->q->row("SELECT mat_khau_bam FROM tai_khoan WHERE id=? AND trang_thai='HOAT_DONG' FOR UPDATE",[$id]);
            Input::check(password_verify($current,$row['mat_khau_bam']),'Mật khẩu hiện tại không đúng.');
            Input::check($current!==$input['password'],'Mật khẩu mới phải khác mật khẩu hiện tại.');
            $this->q->run('UPDATE tai_khoan SET mat_khau_bam=?,can_doi_mat_khau=0 WHERE id=?',[$hash,$id]);
            Audit::write($this->q,$id,'DOI_MAT_KHAU','tai_khoan',$id);
            return $hash;
        });
    }

    private function hash(array $input): string
    {
        $password = $input['password'] ?? null;
        Input::check(is_string($password) && mb_check_encoding($password) && mb_strlen($password)>=8
            && strlen($password)<=72 && trim($password)!=='' && !str_contains($password,"\0"),
            'Mật khẩu cần ít nhất 8 ký tự và tối đa 72 byte.');
        Input::check($password===($input['confirmation'] ?? null),'Mật khẩu nhập lại chưa khớp.');
        return password_hash($password,PASSWORD_DEFAULT);
    }
}
