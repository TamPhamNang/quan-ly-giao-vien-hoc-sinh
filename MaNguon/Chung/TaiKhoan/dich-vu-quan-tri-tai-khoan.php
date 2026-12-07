<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Accounts;

use SongKEdu\QuanTriTaiKhoan\Core\{FormError,Input,Queries};
use SongKEdu\HocVu\Audit\Audit;

final class Administration
{
    public function __construct(private Queries $q) {}

    public function createStaff(array $data,int $actor): int
    {
        $role = 'QUAN_TRI';
        $name=Input::text($data['name'] ?? null,'tên hiển thị',100);
        return $this->q->atomic(fn ()=>$this->insert($data,$name,$role,null,$actor));
    }

    public function change(int $id,int $actor,array $data): void
    {
        $mode = $data['mode'] ?? '';
        Input::check(in_array($mode, ['lock', 'unlock'], true), 'Thao tác tài khoản không hợp lệ.');
        $reason = Input::text($data['reason'] ?? null,'lý do',500);
        $this->q->atomic(function () use ($id,$actor,$data,$mode,$reason): void {
            $account=$this->q->row('SELECT * FROM tai_khoan WHERE id=? FOR UPDATE',[$id]);
            if ($mode==='lock' || $mode==='unlock') {
                Input::check($id!==$actor || $mode!=='lock','Không thể tự khóa tài khoản đang dùng.');
                $status=$mode==='lock'?'BI_KHOA':'HOAT_DONG';
                Input::check($status!==$account['trang_thai'],'Tài khoản đã ở trạng thái này.');
                $this->q->run('UPDATE tai_khoan SET trang_thai=? WHERE id=?',[$status,$id]);
                $event=$mode==='lock'?'KHOA_TAI_KHOAN':'MO_KHOA_TAI_KHOAN';
            }
            Audit::write($this->q,$actor,$event,'tai_khoan',$id,$reason);
        });
    }

    public function requestTeacher(int $teacher,int $actor): void
    {
        $this->q->atomic(function () use ($teacher,$actor): void {
            $profile=$this->q->row('SELECT * FROM giao_vien WHERE id=? FOR UPDATE',[$teacher]);
            Input::check($profile['trang_thai']==='DANG_LAM_VIEC','Giáo viên đã ngừng làm việc.');
            Input::check(!$this->q->scalar('SELECT 1 FROM tai_khoan WHERE giao_vien_id=?',[$teacher]),'Giáo viên đã có tài khoản.');
            Input::check(!$this->q->scalar("SELECT 1 FROM yeu_cau WHERE giao_vien_id=? AND loai='CAP_TAI_KHOAN' AND trang_thai='CHO_XU_LY'",
                [$teacher]),'Đã có yêu cầu chờ xử lý.');
            $this->q->run("INSERT INTO yeu_cau(loai,nguoi_gui_id,giao_vien_id,noi_dung)
                VALUES('CAP_TAI_KHOAN',?,?,JSON_OBJECT('vai_tro','GIAO_VIEN'))",[$actor,$teacher]);
        });
    }

    public function teacherRequest(int $id): array
    {
        return $this->q->row("SELECT y.*,g.ho_ten,g.ma_giao_vien FROM yeu_cau y JOIN giao_vien g ON g.id=y.giao_vien_id
            WHERE y.id=? AND y.loai='CAP_TAI_KHOAN' AND y.hoc_sinh_id IS NULL",[$id]);
    }

    public function resolveTeacher(int $id,int $actor,array $data): void
    {
        $initial=$this->teacherRequest($id);
        $decision=$data['decision'] ?? null;
        Input::check(in_array($decision,['approve','reject'],true),'Chọn duyệt hoặc từ chối.');
        $note=Input::text($data['reason'] ?? null,'lý do',500,$decision==='reject');
        $this->q->atomic(function () use ($id,$actor,$data,$initial,$decision,$note): void {
            $teacher=$this->q->row('SELECT * FROM giao_vien WHERE id=? FOR UPDATE',[$initial['giao_vien_id']]);
            $request=$this->q->row('SELECT trang_thai FROM yeu_cau WHERE id=? FOR UPDATE',[$id]);
            Input::check($request['trang_thai']==='CHO_XU_LY','Yêu cầu đã được xử lý.');
            if ($decision==='approve') {
                Input::check($teacher['trang_thai']==='DANG_LAM_VIEC','Giáo viên đã ngừng làm việc.');
                $this->insert($data,$teacher['ho_ten'],'GIAO_VIEN',(int)$teacher['id'],$actor);
            }
            $this->q->run('UPDATE yeu_cau SET trang_thai=?,nguoi_xu_ly_id=?,xu_ly_luc=NOW(),phan_hoi=? WHERE id=?',
                [$decision==='approve'?'DA_DUYET':'TU_CHOI',$actor,$note,$id]);
            Audit::write($this->q,$actor,$decision==='approve'?'DUYET_CAP_TAI_KHOAN':'TU_CHOI_CAP_TAI_KHOAN','yeu_cau',$id,$note);
        });
    }

    private function insert(array $data,string $name,string $role,?int $teacher,int $actor): int
    {
        $login=Input::text($data['username'] ?? null,'tên đăng nhập',50);
        $password=$data['password'] ?? null;
        Input::check(preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,49}$/D',$login)===1,'Tên đăng nhập cần 3–50 ký tự hợp lệ.');
        Input::check(is_string($password) && mb_check_encoding($password) && mb_strlen($password)>=8 && strlen($password)<=72
            && trim($password)!=='' && !str_contains($password,"\0"), 'Mật khẩu cần ít nhất 8 ký tự và tối đa 72 byte.');
        try {
            $this->q->run('INSERT INTO tai_khoan(ten_dang_nhap,mat_khau_bam,ten_hien_thi,vai_tro,giao_vien_id)
                VALUES(?,?,?,?,?)',[$login,password_hash($password,PASSWORD_DEFAULT),$name,$role,$teacher]);
        } catch (\PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0)===1062) { throw new FormError('Tên đăng nhập hoặc hồ sơ đã có tài khoản.'); }
            throw $e;
        }
        $id=$this->q->id();
        Audit::write($this->q,$actor,'CAP_TAI_KHOAN','tai_khoan',$id);
        return $id;
    }
}
