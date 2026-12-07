<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Core;

use SongKEdu\QuanTriTaiKhoan\Accounts\AuthService;

abstract class WorkspaceController
{
    public function __construct(protected AuthService $auth, protected Queries $q) {}

    protected function user(): array { return $this->auth->user(); }
    protected function actor(): int { return (int)$this->user()['id']; }

    protected function page(string $title, array $blocks): void
    {
        $formFeedback=$_SESSION['workspace_form_feedback'] ?? null;
        if (($formFeedback['path'] ?? null)!==($_SERVER['REQUEST_URI'] ?? '')) {
            $formFeedback=null;
        } else {
            unset($_SESSION['workspace_form_feedback']);
        }
        View::render('trang-lam-viec', [
            'title'=>$title,'blocks'=>$blocks,'user'=>$this->user(),'role'=>$this->auth->role(),'formFeedback'=>$formFeedback,
        ]);
    }

    protected function change(callable $work, string $back, string $message='Đã lưu thay đổi.',
        ?string $formKey=null, array $remember=[]): never
    {
        try {
            $path = $work();
        } catch (FormError $error) {
            if ($formKey===null) {
                $_SESSION['form_error']=$error->getMessage();
            } else {
                $values=[];
                foreach ($remember as $field) {
                    $value=$_POST[$field] ?? null;
                    if (is_string($value) && mb_check_encoding($value) && strlen($value)<=4096) {
                        $values[$field]=$value;
                    } elseif (is_array($value) && count($value)<=20) {
                        $values[$field]=array_values(array_filter($value,static fn($item)=>is_string($item)
                            && mb_check_encoding($item) && strlen($item)<=64));
                    }
                }
                $_SESSION['workspace_form_feedback']=['path'=>explode('#',$back,2)[0],'key'=>$formKey,
                    'message'=>$error->getMessage(),'values'=>$values];
            }
            Response::redirect($back);
        }
        unset($_SESSION['workspace_form_feedback']);
        $_SESSION['flash']=$message;
        Response::redirect(is_string($path)?$path:$back);
    }

    protected function options(array $rows, string $field): array
    {
        return array_column($rows,$field,'id');
    }
}
