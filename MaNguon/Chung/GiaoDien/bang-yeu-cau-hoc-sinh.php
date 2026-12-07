<div class="card table-wrap">
    <?php if (!$requests): ?><p>Chưa có yêu cầu.</p><?php else: ?>
    <table>
        <thead><tr>
            <?php if (isset($base)): ?><th scope="col">Học sinh</th><th scope="col">Người gửi</th><?php endif ?>
            <th scope="col">Ngày gửi</th><th scope="col">Trạng thái</th><th scope="col">Phản hồi</th>
        </tr></thead>
        <tbody>
        <?php foreach ($requests as $request): ?>
            <tr>
                <?php if (isset($base)): ?>
                    <td><a href="<?= $escape($base . '/' . $request['id']) ?>"><?= $escape($request['ho_ten']) ?></a><br><?= $escape($request['ma_hoc_sinh']) ?></td>
                    <td><?= $escape($request['nguoi_gui']) ?></td>
                <?php endif ?>
                <td><?= $escape($request['tao_luc']) ?></td>
                <td><?php require $src . '/Chung/GiaoDien/trang-thai-yeu-cau.php'; ?></td>
                <td><?= $escape($request['phan_hoi'] ?? '—') ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</div>
