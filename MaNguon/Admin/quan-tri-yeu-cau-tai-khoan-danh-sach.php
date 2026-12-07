<div class="heading"><h1><?= $escape($title) ?></h1></div>
<section class="card">
    <form method="get" action="<?= $escape($base) ?>" class="workspace-form">
        <label>Loại tài khoản <select name="type"><option value="">Tất cả</option>
            <?php foreach ($types as $key=>$name): ?><option value="<?= $escape($key) ?>" <?= $key===$type?'selected':'' ?>><?= $escape($name) ?></option><?php endforeach ?>
        </select></label>
        <label>Trạng thái <select name="status"><option value="">Tất cả</option>
            <?php foreach ($statuses as $key=>$name): ?><option value="<?= $escape($key) ?>" <?= $key===$status?'selected':'' ?>><?= $escape($name) ?></option><?php endforeach ?>
        </select></label>
        <div class="actions"><button>Lọc yêu cầu</button><a href="<?= $escape($base) ?>">Bỏ bộ lọc</a></div>
    </form>
</section>
<section class="card table-wrap review-block">
    <h2>Danh sách yêu cầu</h2>
    <?php if (!$requests): ?><p class="empty-state">Chưa có yêu cầu phù hợp.</p><?php else: ?>
    <table><thead><tr><th scope="col">Hồ sơ</th><th scope="col">Loại</th><th scope="col">Người gửi</th>
        <th scope="col">Ngày gửi</th><th scope="col">Trạng thái</th><th scope="col">Phản hồi</th></tr></thead>
    <tbody><?php foreach ($requests as $request): ?>
        <?php $path=$request['target']==='teacher'?'/admin/teacher-requests':$base; ?>
        <tr><td><a href="<?= $escape($path.'/'.$request['id']) ?>"><?= $escape($request['ho_ten']) ?></a><br><?= $escape($request['code']) ?></td>
            <td><?= $escape($types[$request['target']]) ?></td><td><?= $escape($request['nguoi_gui']) ?></td>
            <td><?= $escape($request['tao_luc']) ?></td><td><?php require $src.'/Chung/GiaoDien/trang-thai-yeu-cau.php'; ?></td>
            <td><?= $escape($request['phan_hoi'] ?? '—') ?></td></tr>
    <?php endforeach ?></tbody></table>
    <?php endif ?>
</section>
