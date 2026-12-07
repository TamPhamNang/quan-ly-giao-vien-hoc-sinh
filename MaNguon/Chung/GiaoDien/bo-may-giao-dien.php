<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Core;

final class View
{
    private static function templateFolder(string $template): string
    {
        return match (true) {
            str_starts_with($template, 'quan-tri-') => 'Admin',
            str_starts_with($template, 'hoc-sinh-') => 'HocSinh',
            str_starts_with($template, 'giao-vien-') => 'GiaoVien',
            default => 'Chung/GiaoDien',
        };
    }

    public static function render(string $template, array $data): void
    {
        $src = dirname(__DIR__, 2);
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        extract($data, EXTR_SKIP);
        $icon = static fn (string $name): string => '<svg class="icon" aria-hidden="true" focusable="false"><use href="/assets/icons/interface.svg#'.$escape($name).'"></use></svg>';
        $navigation = isset($role) ? \SongKEdu\GiaoVienHocSinh\Shared\PortalNavigation::groups($role) : [];
        ob_start();
        try {
            require $src . '/' . self::templateFolder($template) . '/' . $template . '.php';
            $content = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        ob_start();
        require $src . '/Chung/GiaoDien/khung-trang.php';
        $html=ob_get_clean();
        $base=defined('SONGKEdu_BASE_PATH')?SONGKEdu_BASE_PATH:'';
        if ($base!=='') {
            $html=preg_replace_callback('/\b(href|src|action)="\/(?!\/)([^"]*)"/',static function(array $match) use ($base): string {
                $path='/'.$match[2];
                if ($path===$base || str_starts_with($path,$base.'/')) { return $match[0]; }
                return $match[1].'="'.$base.$path.'"';
            },$html) ?? $html;
        }
        echo $html;
    }
}
