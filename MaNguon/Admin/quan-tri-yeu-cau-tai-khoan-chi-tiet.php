<?php $accountFields = true; ?>
<?php
use SongKEdu\GiaoVienHocSinh\Profiles\StudentFields;
$pending = $request['trang_thai'] === 'CHO_XU_LY';
?>
<div class="heading"><a href="<?= $escape($base) ?>">Danh sách yêu cầu</a><h1><?= $escape($title) ?></h1></div>
<section class="card details">
    <dl>
        <dt>Học sinh</dt><dd><?= $escape($student['ho_ten']) ?> (<?= $escape($student['ma_hoc_sinh']) ?>)</dd>
        <dt>Trạng thái</dt><dd><?php require $src . '/Chung/GiaoDien/trang-thai-yeu-cau.php'; ?></dd>
        <dt>Ngày gửi</dt><dd><?= $escape($request['tao_luc']) ?></dd>
        <?php if ($request['phan_hoi'] !== null): ?>
            <dt>Phản hồi</dt><dd><?= $escape($request['phan_hoi']) ?></dd>
        <?php endif ?>
    </dl>
</section>

<?php if ($pending): $action = $base . '/' . $request['id']; ?>
<section class="card form-card review-block">
    <h2>Cấp tài khoản học sinh</h2>
    <?php if ($error !== null): ?><p class="alert error" role="alert"><?= $escape($error) ?></p><?php endif ?>
    <?php require $src . '/Chung/GiaoDien/bieu-mau-xet-duyet-yeu-cau.php'; ?>
</section>
<?php elseif ($error !== null): ?>
    <p class="alert error" role="alert"><?= $escape($error) ?></p>
<?php endif ?>
