<?php use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf; ?>
<form method="post" action="<?= $escape($action) ?>">
    <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
    <?php if (isset($accountFields)): ?>
        <label>Tên đăng nhập <input name="username" minlength="3" maxlength="50" autocomplete="off" required></label>
        <label>Mật khẩu ban đầu <input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
        <button name="decision" value="approve" type="submit">Cấp tài khoản</button>
    <?php else: ?>
        <button name="decision" value="approve" type="submit">Duyệt cập nhật</button>
    <?php endif ?>
</form>
<hr>
<form method="post" action="<?= $escape($action) ?>">
    <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
    <label>Lý do từ chối <textarea name="reason" maxlength="500" rows="2" required></textarea></label>
    <button class="secondary" name="decision" value="reject" type="submit">Từ chối yêu cầu</button>
</form>
