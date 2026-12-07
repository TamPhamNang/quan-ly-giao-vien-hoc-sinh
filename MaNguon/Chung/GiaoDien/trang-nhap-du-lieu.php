<?php use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf; ?>
<div class="heading">
    <a href="<?= $escape($back) ?>">Quay lại <?= $escape(mb_strtolower($kind->label())) ?></a>
    <h1><?= $escape($title) ?></h1>
</div>
<?php if ($error): ?><p class="alert error" role="alert"><?= $escape($error) ?></p><?php endif ?>
<section class="card form-card import-card">
    <span class="import-symbol"><?= $icon('cloud-upload') ?></span><h2>Tệp nhập</h2>
    <div class="actions">
        <a href="<?= $escape($path) ?>/template.csv">Tải mẫu CSV</a>
    </div>
    <p><?= $escape($kind->note()) ?></p>
    <p>Giữ hàng tiêu đề của mẫu. Tối đa 500 dòng và 2 MiB mỗi tệp. Có thể mở và lưu tệp CSV bằng Excel.</p>
    <form method="post" action="<?= $escape($path) ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
        <label>Tệp CSV <input type="file" name="file" accept=".csv" required></label>
        <button type="submit" name="action" value="preview">Xem trước</button>
    </form>
</section>
<?php if ($stage): ?>
<section class="card table-wrap review-block" data-import-preview>
    <h2>Xem trước</h2>
    <p><?= count($stage['rows']) ?> dòng trong tệp. Bảng hiển thị tối đa 10 dòng đầu. Hệ thống sẽ kiểm tra dữ liệu khi bạn xác nhận và giữ nguyên dữ liệu nếu có lỗi.</p>
    <table>
        <thead><tr><th scope="col">Dòng</th>
        <?php foreach ($kind->columns() as $column): ?><th scope="col"><?= $escape($column) ?></th><?php endforeach ?>
        </tr></thead>
        <tbody>
        <?php foreach (array_slice($stage['rows'],0,10,true) as $line=>$input): ?>
            <tr><th scope="row"><?= $escape($line) ?></th>
            <?php foreach ($kind->columns() as $column): ?><td><?= $escape($input[$column]) ?></td><?php endforeach ?>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <form method="post" action="<?= $escape($path) ?>" class="workspace-form">
        <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
        <input type="hidden" name="preview_token" value="<?= $escape($stage['token']) ?>">
        <div class="actions">
            <button type="submit" name="action" value="confirm">Xác nhận nhập</button>
            <button type="submit" name="action" value="discard" class="secondary">Bỏ tệp</button>
        </div>
    </form>
</section>
<?php endif ?>
