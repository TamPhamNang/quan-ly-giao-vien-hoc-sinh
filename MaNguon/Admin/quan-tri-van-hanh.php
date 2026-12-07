<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Admin\Controllers;

use SongKEdu\QuanTriTaiKhoan\Core\{Input,Queries,WorkspaceController};
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\QuanTriTaiKhoan\Backups\BackupService;

final class OperationsController extends WorkspaceController
{
    private const BASE='/admin/backups';

    public function __construct(AuthService $auth,Queries $q,private BackupService $backups) { parent::__construct($auth,$q); }

    public function backups(): void
    {
        $rows=$this->q->all('SELECT b.*,a.ten_hien_thi FROM ban_sao_luu b JOIN tai_khoan a ON a.id=b.nguoi_tao_id ORDER BY b.id DESC');
        $this->page('Sao lưu và phục hồi',[
            ['title'=>'Tạo bản sao','forms'=>[['action'=>self::BASE,'fields'=>[['note','Ghi chú','textarea']],
                'buttons'=>[['Tạo bản sao lưu']]]]],
            ['headers'=>['Bản sao','Ngày tạo','Người tạo','Dung lượng (byte)','Ghi chú'],
                'rows'=>array_map(static fn($b)=>[['Bản #'.$b['id'],self::BASE.'/'.$b['id']],
                    $b['tao_luc'],$b['ten_hien_thi'],$b['kich_thuoc_byte'],$b['ghi_chu']],$rows)],
        ]);
    }

    public function create(): void
    {
        $this->change(fn ()=>$this->backups->create($this->actor(),$_POST),self::BASE,'Đã tạo bản sao lưu.');
    }

    public function detail(int $id): void
    {
        $b=$this->q->row('SELECT * FROM ban_sao_luu WHERE id=?',[$id]);
        $this->page('Bản sao #'.$id,[
            ['links'=>[['Danh sách bản sao',self::BASE]],'text'=>$b['tao_luc'].' · '.($b['ghi_chu'] ?? 'Không có ghi chú')],
            ['title'=>'Phục hồi bản sao','text'=>'Thao tác này thay dữ liệu học vụ hiện tại bằng bản đã chọn. Trong lúc phục hồi, hãy dừng các thao tác ghi dữ liệu khác.',
                'forms'=>[['action'=>self::BASE.'/'.$id,'fields'=>[
                    ['password','Mật khẩu quản trị','password',null,null,true],
                    ['confirmation','Nhập PHUC HOI','text',null,null,true],
                ],'buttons'=>[['Xác nhận phục hồi']]]]],
        ]);
    }

    public function restore(int $id): void
    {
        $this->change(fn ()=>$this->backups->restore($id,$this->actor(),$_POST),self::BASE.'/'.$id,'Đã phục hồi dữ liệu bản sao.');
    }

    public function audit(): void
    {
        $action=Input::text($_GET['action'] ?? null,'thao tác',80,false);
        $day=($_GET['day'] ?? '')===''?null:Input::date($_GET['day']);
        $rows=$this->q->all('SELECT n.tao_luc,a.ten_hien_thi,n.hanh_dong,n.bang_doi_tuong,n.doi_tuong_id,n.ly_do
            FROM nhat_ky_thay_doi n LEFT JOIN tai_khoan a ON a.id=n.nguoi_thuc_hien_id
            WHERE (? IS NULL OR n.hanh_dong=?) AND (? IS NULL OR DATE(n.tao_luc)=?) ORDER BY n.id DESC LIMIT 300',
            [$action,$action,$day,$day]);
        $choices=$this->q->run('SELECT DISTINCT hanh_dong FROM nhat_ky_thay_doi ORDER BY hanh_dong')->fetchAll(\PDO::FETCH_COLUMN);
        $this->page('Nhật ký thay đổi',[
            ['forms'=>[['action'=>'/admin/audit','method'=>'get','fields'=>[
                ['action','Hành động','select',$action,array_combine($choices,$choices)],
                ['day','Ngày','date',$day],
            ],'buttons'=>[['Lọc nhật ký']]]],'links'=>[['Xóa bộ lọc','/admin/audit']]],
            ['headers'=>['Thời gian','Người thao tác','Hành động','Bảng','Mã bản ghi','Chi tiết'],'rows'=>array_map('array_values',$rows)],
        ]);
    }
}
