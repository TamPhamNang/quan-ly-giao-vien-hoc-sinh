<div class="heading"><h1>Hồ sơ của tôi</h1></div>
<section class="card details">
    <?php require $src . '/Chung/GiaoDien/chi-tiet-hoc-sinh.php'; ?>
    <div class="actions">
        <a class="button" href="/student/profile/contact">Sửa thông tin liên hệ</a>
        <?php if (($requests[0]['trang_thai'] ?? null) !== 'CHO_XU_LY'): ?>
            <a href="/student/profile/requests">Yêu cầu sửa hồ sơ</a>
        <?php endif ?>
    </div>
</section>
<section class="review-block">
    <h2>Yêu cầu sửa hồ sơ</h2>
    <?php require $src . '/Chung/GiaoDien/bang-yeu-cau-hoc-sinh.php'; ?>
</section>
