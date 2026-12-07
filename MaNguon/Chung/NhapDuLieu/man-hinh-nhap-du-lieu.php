<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Shared;

use SongKEdu\QuanTriTaiKhoan\Core\{FormError,Input,Response,View};
use SongKEdu\HocVu\Imports\{ImportKind,SheetReader};

trait ImportScreen
{
    public function show(ImportKind $kind,string $path,string $back,?int $context=null): void
    {
        $this->imports->authorize($kind,$context,$this->user());
        $stage=$_SESSION['import_preview'][$path] ?? null;
        if ($stage!==null && $stage['expires']<time()) {
            unset($_SESSION['import_preview'][$path]);
            $stage=null;
        }
        $this->renderImport($kind,$path,$back,$stage);
    }

    public function submit(ImportKind $kind,string $path,string $back,?int $context=null): void
    {
        $this->imports->authorize($kind,$context,$this->user());
        $action=$_POST['action'] ?? null;
        $stage=$_SESSION['import_preview'][$path] ?? null;
        if ($action==='discard') {
            unset($_SESSION['import_preview'][$path]);
            Response::redirect($path);
        }
        try {
            if ($action==='preview') {
                unset($_SESSION['import_preview'][$path]);
                $stage=null;
                $rows=(new SheetReader())->read($_FILES['file'] ?? null,$kind->columns());
                $_SESSION['import_preview']=[$path=>['rows'=>$rows,'token'=>bin2hex(random_bytes(20)),'expires'=>time()+900]];
                Response::redirect($path);
            }
            Input::check($action==='confirm' && $stage!==null && $stage['expires']>=time()
                && is_string($_POST['preview_token'] ?? null) && hash_equals($stage['token'],$_POST['preview_token']),
                'Bản xem trước hết hạn. Hãy chọn lại tệp.');
            $written=$this->imports->apply($kind,$context,$stage['rows'],$this->user());
            unset($_SESSION['import_preview'][$path]);
            $_SESSION['flash']="Đã nhập $written dòng.";
            Response::redirect($back);
        } catch (FormError $error) {
            http_response_code(422);
            $this->renderImport($kind,$path,$back,$stage,$error->getMessage());
        }
    }

    public function template(ImportKind $kind,string $format,?int $context=null): never
    {
        $this->imports->authorize($kind,$context,$this->user());
        $columns=$kind->columns();
        $name='songkedu-'.$kind->value;
        Input::check($format==='csv','Định dạng tệp mẫu không hợp lệ.');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$name.'.csv"');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,$columns,',','"','');
        fclose($out);
        exit;
    }

    private function renderImport(ImportKind $kind,string $path,string $back,?array $stage,?string $error=null): void
    {
        View::render('trang-nhap-du-lieu',compact('kind','path','back','stage','error')+[
            'title'=>'Nhập dữ liệu · '.$kind->label(),'user'=>$this->user(),'role'=>$this->auth->role(),
        ]);
    }
}
