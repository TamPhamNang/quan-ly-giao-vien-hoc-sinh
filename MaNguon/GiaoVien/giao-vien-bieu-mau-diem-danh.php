<?php use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf; ?>
<?php if ($roll['editable']): ?>
<form method="post" action="<?= $escape($roll['path']) ?>" class="roll-form">
    <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
    <?php if ($roll['inClass']): ?><input type="hidden" name="in_class" value="1"><?php endif ?>
<?php endif ?>
<?php if ($roll['students']): ?>
<div class="table-scroll roll-scroll" role="region" aria-label="Bảng điểm danh" tabindex="0">
    <table class="roll-table" data-no-search>
        <thead><tr><th scope="col">STT</th><th scope="col">Họ tên học sinh</th><th scope="col">Ghi chú</th><th scope="col">Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($roll['students'] as $index=>$student):
            $reg=$student['id'];
            $entry=$roll['saved'][$reg] ?? [];
        ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <th scope="row"><?= $escape($student['ho_ten']) ?><small><?= $escape($student['ma_hoc_sinh']) ?></small></th>
            <?php if ($roll['editable']): ?>
            <td><input name="note[<?= $escape($reg) ?>]" aria-label="<?= $escape('Ghi chú · '.$student['ho_ten']) ?>" maxlength="255" value="<?= $escape($entry['ghi_chu'] ?? '') ?>"></td>
            <td><select name="status[<?= $escape($reg) ?>]" aria-label="<?= $escape('Trạng thái · '.$student['ho_ten']) ?>">
                <option value="">Chưa ghi</option>
                <?php foreach ($roll['states'] as $key=>$label): ?>
                    <option value="<?= $escape($key) ?>" <?= ($entry['trang_thai'] ?? '')===$key?'selected':'' ?>><?= $escape($label) ?></option>
                <?php endforeach ?>
            </select></td>
            <?php else: ?>
            <td><?= $escape($entry['ghi_chu'] ?? '—') ?></td>
            <td><span class="state"><?= $escape($roll['states'][$entry['trang_thai'] ?? ''] ?? 'Chưa ghi') ?></span></td>
            <?php endif ?>
        </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
<?php if ($roll['editable']): ?>
    <div class="attendance-actions">
        <div class="actions">
            <?php if ($roll['students']): ?><button class="secondary" name="mode" value="save">Lưu điểm danh</button><?php endif ?>
            <?php if ($roll['canFinish']): ?><button name="mode" value="finish">Chốt buổi</button><?php endif ?>
        </div>
        <?php if ($roll['canFinish']): ?><p>Lưu để cập nhật trạng thái học sinh. Chốt buổi để đánh dấu buổi học hoàn tất.</p>
        <?php elseif ($roll['students']): ?><p>Có thể chốt sau khi buổi học kết thúc.</p><?php endif ?>
    </div>
</form>
<?php endif ?>