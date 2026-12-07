<?php
use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf;
use SongKEdu\GiaoVienHocSinh\Shared\PortalNavigation;

$signedIn = isset($role, $user);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$basePath = defined('SONGKEdu_BASE_PATH') ? SONGKEdu_BASE_PATH : '';
if ($basePath !== '' && is_string($path) && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
    $path = substr($path, strlen($basePath)) ?: '/';
}
if ($signedIn) {
    $current = PortalNavigation::current($role, $path, $navigation);
    $links = array_merge([['layout-grid', 'Tổng quan', $role->path()]], ...array_values($navigation));
    $section = 'Tổng quan';
    foreach ($links as [, $label, $href]) {
        if ($current === $href) { $section = $label; break; }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#9f263b">
    <title><?= $escape($title) ?> · SongKEdu</title>
    <link rel="icon" href="/assets/icons/brand.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/giao-dien-chung.css?v=times-new-roman-20261207">
    <?php if (!$signedIn): ?><link rel="stylesheet" href="/assets/css/dang-nhap.css?v=login-input-spacing-20261207"><?php endif ?>
</head>
<body class="<?= $signedIn ? 'portal' : 'guest' ?>">
<a class="skip" href="#noi-dung">Đến nội dung chính</a>
<?php if ($signedIn): ?>
<input class="nav-toggle" type="checkbox" id="nav-toggle" aria-label="Mở hoặc đóng điều hướng">
<aside class="sidebar" id="sidebar">
    <div class="side-brand"><?php require $src.'/Chung/GiaoDien/thuong-hieu.php'; ?></div>
    <nav aria-label="Điều hướng chính" class="side-links">
        <?php foreach (['Không gian của tôi' => [['layout-grid', 'Tổng quan', $role->path()]]] + $navigation as $group => $items): ?>
        <div class="nav-group"><p><?= $escape($group) ?></p>
            <?php foreach ($items as [$glyph, $label, $href]): ?>
            <a href="<?= $escape($href) ?>" <?= $current === $href ? 'aria-current="page"' : '' ?>><?= $icon($glyph) ?><span><?= $escape($label) ?></span></a>
            <?php endforeach ?>
        </div>
        <?php endforeach ?>
    </nav>
    <div class="account">
        <span class="avatar"><?= $escape(mb_strtoupper(mb_substr($user['ten_hien_thi'],0,1))) ?></span>
        <div><strong><?= $escape($user['ten_hien_thi']) ?></strong><small><a href="/account/password">Đổi mật khẩu</a></small></div>
        <form method="post" action="/logout"><input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>"><button class="icon-button" aria-label="Đăng xuất" title="Đăng xuất"><?= $icon('log-out') ?></button></form>
    </div>
</aside>
<label class="nav-backdrop" for="nav-toggle" aria-label="Đóng điều hướng"></label>
<div class="portal-body">
    <header class="appbar">
        <div class="crumb"><label class="menu-toggle icon-button" for="nav-toggle" aria-label="Mở hoặc đóng điều hướng"><?= $icon('menu') ?></label><a href="<?= $escape($role->path()) ?>"><?= $escape($role->label()) ?></a><?= $icon('chevron-right') ?><?php if ($path === $current): ?><span><?= $escape($section) ?></span><?php else: ?><a href="<?= $escape($current) ?>"><?= $escape($section) ?></a><?php endif ?></div>
        <time datetime="<?= date('Y-m-d') ?>"><?= $icon('calendar-days') ?><?= date('d/m/Y') ?></time>
    </header>
<?php else: ?>
<header class="guest-header top-header"><div class="guest-bar"><a class="brand" href="/" aria-label="SongKEdu, trang chính"><span class="brand-logo-crop"><img class="brand-image" src="/assets/images/ske-logo.png" alt="SONG KA EDU"></span><span class="brand-name">SONG KA EDU</span></a><span class="locale" lang="vi"><?= $icon('globe') ?> Tiếng Việt <span class="locale-arrow" aria-hidden="true"><?= $icon('chevron-right') ?></span></span></div></header>
<?php endif ?>
<main id="noi-dung" class="<?= $signedIn ? 'workspace' : 'guest-main main-wrapper' ?>" tabindex="-1">
    <?php if (is_string($flash)): ?><p class="alert success" role="status"><?= $escape($flash) ?></p><?php endif ?>
    <?= $content ?>
</main>
<?php if ($signedIn): ?></div><?php else: ?>
<footer class="guest-footer"><span>© <?= date('Y') ?> SongKEdu</span><span>Cổng quản lý và học tập</span></footer>
<?php endif ?>
</body></html>
