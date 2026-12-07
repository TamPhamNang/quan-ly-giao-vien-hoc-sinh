<?php
declare(strict_types=1);
namespace SongKEdu\GiaoVienHocSinh\LearningMaterials;

use SongKEdu\QuanTriTaiKhoan\Core\{HttpException, Input};

final class DocumentStore
{
    public function __construct(private string $directory) {}

    public function upload(mixed $file, bool $required=false): ?array
    {
        if ($file===null || ($file['error'] ?? null)===UPLOAD_ERR_NO_FILE) {
            Input::check(!$required,'Hãy chọn tệp tài liệu.');
            return null;
        }
        Input::check(is_array($file) && ($file['error'] ?? null)===UPLOAD_ERR_OK
            && is_string($file['name'] ?? null) && is_string($file['tmp_name'] ?? null)
            && is_int($file['size'] ?? null) && $file['size']>0 && $file['size']<=10485760,
            'Tệp phải có dung lượng từ 1 byte đến 10 MiB.');
        $name = Input::text(basename(str_replace('\\','/',$file['name'])),'tên tệp',255);
        $ext = strtolower(pathinfo($name,PATHINFO_EXTENSION));
        Input::check(in_array($ext,['pdf','docx','pptx','jpg','jpeg','png'],true),'Chỉ nhận PDF, DOCX, PPTX, JPG, JPEG hoặc PNG.');
        $key = bin2hex(random_bytes(24)).'.'.$ext;
        if (!is_dir($this->directory) && !mkdir($this->directory,0770,true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Cannot create upload directory.');
        }
        if (!move_uploaded_file($file['tmp_name'],$this->directory.'/'.$key)) {
            throw new \RuntimeException('Cannot save uploaded document.');
        }
        return [$key,$name];
    }

    public function remove(?string $key): void
    {
        if ($key!==null && $this->valid($key) && is_file($this->directory.'/'.$key)) {
            if (!@unlink($this->directory.'/'.$key)) { error_log('SongKEdu: cannot remove unused document.'); }
        }
    }

    public function download(?string $key, ?string $name): never
    {
        if ($key===null || !$this->valid($key) || !is_file($this->directory.'/'.$key)) {
            throw new HttpException('Không tìm thấy tệp.',404);
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="songkedu-document"; filename*=UTF-8\'\'' . rawurlencode($name ?? $key));
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: '.filesize($this->directory.'/'.$key));
        readfile($this->directory.'/'.$key);
        exit;
    }

    private function valid(string $key): bool
    {
        return preg_match('/^[a-f0-9]{48}\.(pdf|docx|pptx|jpg|jpeg|png)$/D',$key)===1;
    }
}
