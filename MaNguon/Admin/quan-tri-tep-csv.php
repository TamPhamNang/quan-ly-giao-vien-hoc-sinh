<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Admin\Controllers;

use PDO;
use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;
use SongKEdu\QuanTriTaiKhoan\Core\{FormError, Input, Queries, Response, WorkspaceController};

final class SpreadsheetController extends WorkspaceController
{
    private const MAX_BYTES = 2097152;
    private const MAX_ROWS = 500;
    private const MAX_COLUMNS = 30;

    public function __construct(AuthService $auth, Queries $q)
    {
        parent::__construct($auth, $q);
    }

    public function index(): void
    {
        $preview = $_SESSION['admin_sheet_preview'] ?? null;
        $error = $_SESSION['admin_sheet_error'] ?? null;
        unset($_SESSION['admin_sheet_preview'], $_SESSION['admin_sheet_error']);
        $this->page('Tệp CSV', [[
            'text' => 'Tải tệp CSV lên để xem nội dung. Tối đa 2 MiB, 500 dòng và 30 cột.',
            'title' => 'Xuất dữ liệu',
            'forms' => [[
                'action' => '/admin/spreadsheet/export', 'method' => 'get',
                'fields' => [['type', 'Chọn dữ liệu cần xuất', 'select', null, ['student' => 'Học sinh', 'teacher' => 'Giáo viên'], true]],
                'buttons' => [['Tải CSV']],
            ], [
                'action' => '/admin/spreadsheet', 'method' => 'post', 'upload' => true,
                'fields' => [['file', 'Tệp CSV (.csv)', 'file', null, null, true, '.csv']],
                'buttons' => [['Tải lên và xem trước']],
            ]],
        ], ...($error ? [['title' => 'Không thể đọc tệp', 'text' => $error]] : []), ...($preview ? [[
            'title' => 'Xem trước: ' . $preview['name'],
            'text' => count($preview['rows']) . ' dòng dữ liệu. Đang hiển thị tối đa 20 dòng.',
            'headers' => $preview['headers'], 'rows' => array_slice($preview['rows'], 0, 20),
        ]] : [])]);
    }

    public function export(): never
    {
        $type = $_GET['type'] ?? '';
        if (!in_array($type, ['student', 'teacher'], true)) {
            Response::redirect('/admin/spreadsheet');
        }
        $tables = $type === 'student' ? [
            ['Học sinh', 'SELECT h.id, h.ma_hoc_sinh, h.ho_ten, h.ngay_sinh, h.dien_thoai, h.email, h.dia_chi, h.ten_dai_dien, h.sdt_dai_dien, h.trang_thai AS trang_thai_hoc_sinh, t.ten_dang_nhap, t.trang_thai AS trang_thai_tai_khoan FROM hoc_sinh h LEFT JOIN tai_khoan t ON t.hoc_sinh_id=h.id ORDER BY h.id'],
            ['Lớp học', 'SELECT h.ma_hoc_sinh, h.ho_ten, l.ma_lop, l.ten_lop, l.trang_thai AS trang_thai_lop, e.tu_ngay AS bat_dau_hoc, e.den_ngay AS ket_thuc_hoc FROM hoc_sinh h JOIN dang_ky_lop d ON d.hoc_sinh_id=h.id JOIN lop_hoc l ON l.id=d.lop_hoc_id LEFT JOIN hieu_luc_dang_ky e ON e.dang_ky_id=d.id WHERE e.id IS NULL OR e.id=(SELECT MAX(e2.id) FROM hieu_luc_dang_ky e2 WHERE e2.dang_ky_id=d.id) ORDER BY h.id,l.id'],
            ['Điểm danh', 'SELECT h.ma_hoc_sinh, h.ho_ten, l.ma_lop, b.bat_dau_luc, dd.trang_thai AS trang_thai_diem_danh, dd.ghi_chu, dd.ghi_luc FROM diem_danh dd JOIN dang_ky_lop d ON d.id=dd.dang_ky_id JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=dd.lop_hoc_id JOIN buoi_hoc b ON b.id=dd.buoi_hoc_id ORDER BY h.id,b.bat_dau_luc'],
            ['Kết quả học tập', 'SELECT h.ma_hoc_sinh, h.ho_ten, l.ma_lop, l.ten_lop, k.nghe, k.noi, k.doc, k.viet, k.nhan_xet, bd.trang_thai AS trang_thai_bang_diem FROM ket_qua_hoc_tap k JOIN dang_ky_lop d ON d.id=k.dang_ky_id JOIN hoc_sinh h ON h.id=d.hoc_sinh_id JOIN lop_hoc l ON l.id=k.lop_hoc_id JOIN bang_diem bd ON bd.id=k.bang_diem_id ORDER BY h.id,l.id'],
        ] : [
            ['Giáo viên', 'SELECT g.id, g.ma_giao_vien, g.ho_ten, g.dien_thoai, g.email, g.chuyen_mon, g.trang_thai AS trang_thai_giao_vien, t.ten_dang_nhap, t.trang_thai AS trang_thai_tai_khoan FROM giao_vien g LEFT JOIN tai_khoan t ON t.giao_vien_id=g.id ORDER BY g.id'],
            ['Phân công lớp', 'SELECT g.ma_giao_vien, g.ho_ten, l.ma_lop, l.ten_lop, p.noi_dung_phu_trach, p.tu_ngay, p.den_ngay FROM phan_cong_giang_day p JOIN giao_vien g ON g.id=p.giao_vien_id JOIN lop_hoc l ON l.id=p.lop_hoc_id ORDER BY g.id,l.id'],
            ['Lịch dạy', 'SELECT g.ma_giao_vien, g.ho_ten, l.ma_lop, l.ten_lop, b.bat_dau_luc, b.ket_thuc_luc, b.noi_dung, b.trang_thai AS trang_thai_buoi_hoc FROM buoi_hoc b JOIN phan_cong_giang_day p ON p.id=b.phan_cong_id JOIN giao_vien g ON g.id=p.giao_vien_id JOIN lop_hoc l ON l.id=b.lop_hoc_id ORDER BY g.id,b.bat_dau_luc'],
            ['Bài tập', 'SELECT g.ma_giao_vien, g.ho_ten, l.ma_lop, l.ten_lop, bt.tieu_de, bt.noi_dung, bt.giao_luc, bt.han_nop_luc FROM bai_tap bt JOIN phan_cong_giang_day p ON p.id=bt.phan_cong_id JOIN giao_vien g ON g.id=p.giao_vien_id JOIN lop_hoc l ON l.id=bt.lop_hoc_id ORDER BY g.id,bt.giao_luc'],
        ];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="songkedu-'.$type.'-'.date('Ymd-His').'.csv"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        foreach ($tables as [$title,$sql]) {
            $statement=$this->q->run($sql);
            $headers=[];
            for ($i=0;$i<$statement->columnCount();$i++) {
                $headers[]=$statement->getColumnMeta($i)['name'] ?? 'Cột '.($i+1);
            }
            fputcsv($out,[$title],',','"','');
            fputcsv($out,$headers,',','"','');
            while (($row=$statement->fetch(PDO::FETCH_NUM))!==false) {
                fputcsv($out,array_map(self::safeCsvValue(...),$row),',','"','');
            }
            fputcsv($out,[],',','"','');
        }
        fclose($out);
        exit;
    }

    public function upload(): never
    {
        try {
            $file=$_FILES['file'] ?? null;
            Input::check(is_array($file) && ($file['error'] ?? null)===UPLOAD_ERR_OK
                && is_string($file['tmp_name'] ?? null) && is_uploaded_file($file['tmp_name']), 'Hãy chọn một tệp CSV hợp lệ.');
            $size=filesize($file['tmp_name']);
            Input::check($size!==false && $size>0 && $size<=self::MAX_BYTES,'Dung lượng tệp tối đa là 2 MiB.');
            Input::check(strtolower(pathinfo((string)($file['name'] ?? ''),PATHINFO_EXTENSION))==='csv','Chỉ hỗ trợ tệp .csv.');
            $stream=fopen($file['tmp_name'],'rb');
            $first=fgets($stream) ?: '';
            $delimiter=substr_count($first,';')>substr_count($first,',')?';':',';
            rewind($stream);
            if (str_starts_with($first,"\xEF\xBB\xBF")) { fseek($stream,3); }
            $headers=fgetcsv($stream,0,$delimiter,'"','');
            Input::check(is_array($headers) && count($headers)>0 && count($headers)<=self::MAX_COLUMNS,'Tệp cần có từ 1 đến 30 cột.');
            $headers=array_map(static fn ($value,$index)=>trim((string)$value) ?: 'Cột '.($index+1),$headers,array_keys($headers));
            $rows=[];
            while (($row=fgetcsv($stream,0,$delimiter,'"',''))!==false) {
                if (!array_filter($row,static fn ($value)=>trim((string)$value)!=='')) { continue; }
                Input::check(count($rows)<self::MAX_ROWS,'Tệp chỉ được có tối đa 500 dòng dữ liệu.');
                Input::check(count($row)<=self::MAX_COLUMNS,'Tệp có quá 30 cột.');
                Input::check(!array_filter(array_slice($row,count($headers)),static fn ($value)=>trim((string)$value) !== ''),'Một dòng có dữ liệu ngoài tiêu đề cột.');
                $row=array_pad(array_slice($row,0,count($headers)),count($headers),'');
                $rows[]=array_map(static fn ($value)=>mb_substr((string)$value,0,500),$row);
            }
            fclose($stream);
            Input::check($headers!==[],'Tệp chưa có tiêu đề cột.');
            $_SESSION['admin_sheet_preview']=['name'=>basename((string)$file['name']),'headers'=>$headers,'rows'=>$rows];
            unset($_SESSION['admin_sheet_error']);
        } catch (\Throwable $exception) {
            if (isset($stream) && is_resource($stream)) { fclose($stream); }
            $_SESSION['admin_sheet_error']=$exception instanceof FormError?$exception->getMessage():'Không đọc được CSV. Hãy kiểm tra nội dung tệp.';
            unset($_SESSION['admin_sheet_preview']);
        }
        Response::redirect('/admin/spreadsheet');
    }

    private static function safeCsvValue(mixed $value): string|int|float|null
    {
        if (!is_string($value) || preg_match('/^\s*[=+@-]/u',$value)!==1) { return $value; }
        return "'".$value;
    }
}
