<?php use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf; ?>
<div class="heading"><h1><?= $escape($title) ?></h1></div>
<section class="card form-card">
    <?php if ($request): ?><p>Giáo vụ sẽ xem xét và cập nhật thông tin sau khi duyệt.</p><?php endif ?>
    <?php if ($error !== null): ?><p class="alert error" role="alert"><?= $escape($error) ?></p><?php endif ?>
    <form method="post" action="<?= $escape($action) ?>">
        <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
        <?php if ($request): ?><input type="hidden" name="profile_version" value="<?= $escape($version) ?>"><?php endif ?>
        <?php require $src . '/Chung/GiaoDien/truong-hoc-sinh.php'; ?>
        <?php if ($request): ?>
            <label>Ghi chú <textarea name="note" maxlength="500" rows="3"><?= $escape(is_string($values['note'] ?? null) ? $values['note'] : '') ?></textarea></label>
        <?php endif ?>
        <div class="actions">
            <button type="submit"><?= $request ? 'Gửi yêu cầu' : 'Lưu liên hệ' ?></button>
            <a href="<?= $escape($cancel) ?>">Hủy</a>
        </div>
    </form>
</section>
