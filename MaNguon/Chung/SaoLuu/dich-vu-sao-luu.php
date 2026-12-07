<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Backups;

use SongKEdu\QuanTriTaiKhoan\Core\{Input, Queries};
use SongKEdu\HocVu\Audit\Audit;

final class BackupService
{
    private const TABLES = ['tai_khoan','hoc_sinh','giao_vien','khoa_hoc','phong_hoc','lop_hoc','phan_cong_giang_day',
        'buoi_hoc','dang_ky_lop','hieu_luc_dang_ky','diem_danh','bang_diem','ket_qua_hoc_tap','bai_giang','bai_tap',
        'bai_nop','yeu_cau','dot_mo_lai'];

    public function __construct(private Queries $q, private string $storage) {}

    public function create(int $actor, array $input): void
    {
        $note=Input::text($input['note'] ?? null,'ghi chú',500,false);
        $folder=$this->folder('backups');
        $name=bin2hex(random_bytes(20)).'.json';
        $path=$folder.'/'.$name;
        $this->q->atomic(function () use ($actor,$note,$name,$path): void {
            $records=[];
            foreach (self::TABLES as $table) {
                $records[$table]=$this->q->all("SELECT * FROM $table ORDER BY id");
            }
            $files=[];
            foreach (['bai_giang','bai_tap','bai_nop'] as $table) {
                foreach ($records[$table] as $row) {
                    $file=$row['duong_dan_tep'];
                    if ($file===null || isset($files[$file])) { continue; }
                    $source=$this->uploadPath($file);
                    Input::check(is_readable($source),'Thiếu tệp đính kèm. Kiểm tra kho tài liệu trước khi sao lưu.');
                    $bytes=file_get_contents($source);
                    Input::check($bytes!==false,'Không đọc được tệp đính kèm.');
                    $files[$file]=base64_encode($bytes);
                }
            }
            $payload=json_encode(['version'=>1,'records'=>$records,'files'=>$files],JSON_THROW_ON_ERROR);
            $backup=json_encode(['data'=>$payload,'signature'=>hash_hmac('sha256',$payload,$this->key())],JSON_THROW_ON_ERROR);
            try {
                if (file_put_contents($path,$backup,LOCK_EX)!==strlen($backup)) { throw new \RuntimeException('Cannot write backup.'); }
                $this->q->run("INSERT INTO ban_sao_luu(nguoi_tao_id,duong_dan_tep,ghi_chu,kich_thuoc_byte,trang_thai)
                    VALUES(?,?,?,?,'THANH_CONG')",[$actor,$name,$note,strlen($backup)]);
                Audit::write($this->q,$actor,'SAO_LUU','ban_sao_luu',$this->q->id());
            } catch (\Throwable $error) {
                if (is_file($path)) { @unlink($path); }
                throw $error;
            }
        });
    }

    public function restore(int $id, int $actor, array $input): void
    {
        $secret=$input['password'] ?? null;
        $hash=$this->q->scalar('SELECT mat_khau_bam FROM tai_khoan WHERE id=?',[$actor]);
        Input::check(is_string($secret) && strlen($secret)<=4096 && is_string($hash) && password_verify($secret,$hash),
            'Sai mật khẩu xác nhận.');
        Input::check(($input['confirmation'] ?? null)==='PHUC HOI','Nhập PHUC HOI để xác nhận.');
        $row=$this->q->row("SELECT * FROM ban_sao_luu WHERE id=? AND trang_thai='THANH_CONG'",[$id]);
        $name=$row['duong_dan_tep'];
        Input::check(preg_match('/^[a-f0-9]{40}\.json$/D',$name)===1,'Tệp sao lưu không hợp lệ.');
        $path=$this->folder('backups').'/'.$name;
        Input::check(is_file($path) && filesize($path)===(int)$row['kich_thuoc_byte'],'Tệp sao lưu thiếu hoặc sai kích thước.');
        $envelope=json_decode(file_get_contents($path),true);
        Input::check(is_string($envelope['data'] ?? null) && is_string($envelope['signature'] ?? null)
            && hash_equals(hash_hmac('sha256',$envelope['data'],$this->key()),$envelope['signature']),
            'Tệp sao lưu đã thay đổi hoặc không hợp lệ.');
        $snapshot=json_decode($envelope['data'],true);
        Input::check(($snapshot['version'] ?? null)===1 && array_keys($snapshot['records'] ?? [])===self::TABLES
            && is_array($snapshot['files'] ?? null),'Cấu trúc bản sao lưu không hợp lệ.');
        $existingActor=array_filter($snapshot['records']['tai_khoan'],static fn ($r)=>(int)$r['id']===$actor
            && $r['vai_tro']==='QUAN_TRI' && $r['trang_thai']==='HOAT_DONG');
        Input::check((bool)$existingActor,'Bản sao phải có tài khoản quản trị hiện tại.');
        $reserved=$this->q->all('SELECT nguoi_tao_id AS account FROM ban_sao_luu UNION SELECT nguoi_thuc_hien_id FROM nhat_ky_thay_doi WHERE nguoi_thuc_hien_id IS NOT NULL');
        $oldUsers=array_column($snapshot['records']['tai_khoan'],null,'id');
        $newFiles=[];
        try {
            foreach ($snapshot['files'] as $file=>$encoded) {
                $to=$this->uploadPath($file);
                $bytes=base64_decode($encoded,true);
                Input::check($bytes!==false,'Tệp đính kèm trong bản sao không hợp lệ.');
                if (is_file($to)) {
                    Input::check(hash_file('sha256',$to)===hash('sha256',$bytes),'Tệp đính kèm hiện tại khác bản sao.');
                    continue;
                }
                $this->folder('uploads');
                $newFiles[]=$to;
                if (file_put_contents($to,$bytes,LOCK_EX)!==strlen($bytes)) { throw new \RuntimeException('Cannot restore attachment.'); }
            }
            $this->q->atomic(function () use ($snapshot,$reserved,$oldUsers,$actor,$id): void {
                $this->q->run('SET FOREIGN_KEY_CHECKS=0');
                try {
                    foreach (array_reverse(self::TABLES) as $table) { $this->q->run("DELETE FROM $table"); }
                    foreach (self::TABLES as $table) {
                        $columns=$this->q->all("SHOW COLUMNS FROM $table");
                        $fields=array_column(array_filter($columns,static fn($c)=>!str_contains($c['Extra'],'GENERATED')),'Field');
                        $sql="INSERT INTO $table (".implode(',',$fields).') VALUES('.implode(',',array_fill(0,count($fields),'?')).')';
                        foreach ($snapshot['records'][$table] as $record) {
                            $this->q->run($sql,array_map(static fn($field)=>$field==='can_doi_mat_khau' ? ($record[$field] ?? 0) : $record[$field],$fields));
                        }
                    }
                    foreach ($reserved as $r) {
                        if (!isset($oldUsers[$r['account']])) {
                            $this->q->run('UPDATE nhat_ky_thay_doi SET nguoi_thuc_hien_id=NULL WHERE nguoi_thuc_hien_id=?',[$r['account']]);
                            $this->q->run('UPDATE ban_sao_luu SET nguoi_tao_id=? WHERE nguoi_tao_id=?',[$actor,$r['account']]);
                        }
                    }
                    Audit::write($this->q,$actor,'PHUC_HOI','ban_sao_luu',$id);
                } finally {
                    $this->q->run('SET FOREIGN_KEY_CHECKS=1');
                }
            });
        } catch (\Throwable $error) {
            foreach ($newFiles as $file) { if (is_file($file)) { @unlink($file); } }
            throw $error;
        }
    }

    private function folder(string $name): string
    {
        $path=$this->storage.'/'.$name;
        if (!is_dir($path) && !mkdir($path,0770,true) && !is_dir($path)) {
            throw new \RuntimeException('Cannot create storage folder.');
        }
        return $path;
    }

    private function key(): string
    {
        $path=$this->folder('backups').'/.key';
        $file=fopen($path,'c+b');
        if ($file===false) { throw new \RuntimeException('Cannot read backup key.'); }
        try {
            if (!flock($file,LOCK_EX)) { throw new \RuntimeException('Cannot lock backup key.'); }
            $key=stream_get_contents($file);
            if ($key==='') {
                $key=random_bytes(32);
                if (fwrite($file,$key)!==32) { throw new \RuntimeException('Cannot create backup key.'); }
                fflush($file);
            }
            if ($key===false || strlen($key)!==32) { throw new \RuntimeException('Invalid backup key.'); }
            return $key;
        } finally {
            fclose($file);
        }
    }

    private function uploadPath(string $file): string
    {
        Input::check(preg_match('/^[a-f0-9]{48}\.(pdf|docx|pptx|jpg|jpeg|png)$/D',$file)===1,'Tên tệp đính kèm không hợp lệ.');
        return $this->storage.'/uploads/'.$file;
    }
}
