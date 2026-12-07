<?php
declare(strict_types=1);

namespace SongKEdu\HocVu\Imports;

use SongKEdu\QuanTriTaiKhoan\Core\Input;

final class SheetReader
{
    public const MAX_ROWS=500;
    public const MAX_BYTES=2097152;

    public function read(mixed $file, array $columns): array
    {
        Input::check(is_array($file) && ($file['error'] ?? null)===UPLOAD_ERR_OK
            && is_string($file['name'] ?? null) && is_string($file['tmp_name'] ?? null)
            && is_uploaded_file($file['tmp_name']), 'Hãy chọn một tệp CSV hợp lệ.');
        $size=filesize($file['tmp_name']);
        Input::check($size!==false && $size>0 && $size<=self::MAX_BYTES,'Dung lượng tối đa là 2 MiB.');
        Input::check(strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))==='csv','Chỉ hỗ trợ tệp .csv.');

        $data=file_get_contents($file['tmp_name']);
        Input::check(is_string($data),'Không đọc được tệp CSV.');
        if (str_starts_with($data,"\xff\xfe") || str_starts_with($data,"\xfe\xff")) {
            $encoding=str_starts_with($data,"\xff\xfe")?'UTF-16LE':'UTF-16BE';
            $data=mb_convert_encoding(substr($data,2),'UTF-8',$encoding);
        }
        $data=preg_replace('/^\xEF\xBB\xBF/','',$data);
        Input::check(mb_check_encoding($data,'UTF-8') && !str_contains($data,"\0"),'Hãy lưu tệp CSV với mã hóa UTF-8.');

        $stream=fopen('php://temp','w+');
        try {
            fwrite($stream,$data);
            rewind($stream);
            $first=fgets($stream) ?: '';
            $delimiter=',';
            foreach ([',',';',"\t"] as $candidate) {
                if (count(str_getcsv($first,$candidate,'"',''))===count($columns)) {
                    $delimiter=$candidate;
                    break;
                }
            }
            rewind($stream);
            $header=null;
            $rows=[];
            for ($line=1;($row=fgetcsv($stream,0,$delimiter,'"',''))!==false;$line++) {
                Input::check($line<=self::MAX_ROWS+1,'Chỉ nhập tối đa 500 dòng mỗi lần.');
                $cells=array_map(static fn ($value)=>trim((string)($value ?? '')),$row);
                if ($line===1) {
                    $header=array_map(static fn ($value)=>strtolower($value),$cells);
                    while ($header && end($header)==='') { array_pop($header); }
                    Input::check(count($header)===count($columns) && count(array_unique($header))===count($header)
                        && !array_diff($columns,$header),'Dòng tiêu đề cần có đúng các cột trong tệp mẫu.');
                    continue;
                }
                if (!array_filter($cells,static fn ($value)=>$value!=='')) { continue; }
                Input::check(!array_filter(array_slice($cells,count($header)),static fn ($value)=>$value!==''),"Dòng $line có dữ liệu ngoài cột mẫu.");
                $cells=array_pad(array_slice($cells,0,count($header)),count($header),'');
                foreach ($cells as $cell) {
                    Input::check(mb_strlen($cell)<=5000,"Dòng $line có ô quá dài.");
                }
                $rows[$line]=array_combine($header,$cells);
            }
            Input::check($rows!==[],'Tệp chưa có dòng dữ liệu.');
            Input::check(count($rows)<=self::MAX_ROWS,'Chỉ nhập tối đa 500 dòng mỗi lần.');
            return $rows;
        } finally {
            fclose($stream);
        }
    }
}
