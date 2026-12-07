<?php use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf; ?>
<?php if ($gradeTable['editable']): ?>
<form method="post" class="gradebook-form" action="<?= $escape($gradeTable['path']) ?>">
    <input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>">
<?php endif ?>
<?php if (!$gradeTable['rows']): ?>
    <p class="empty-state">Lớp chưa có học sinh trong bảng điểm.</p>
<?php else: ?>
    <div class="table-scroll gradebook-scroll">
    <table class="mobile-rows gradebook-table" data-no-search role="table">
        <thead role="rowgroup"><tr role="row">
            <th scope="col" role="columnheader">Học sinh</th>
            <?php foreach ($gradeTable['skills'] as $label): ?><th scope="col" role="columnheader"><?= $escape($label) ?></th><?php endforeach ?>
            <th scope="col" role="columnheader">Nhận xét</th>
        </tr></thead>
        <tbody role="rowgroup">
        <?php foreach ($gradeTable['rows'] as $student): ?>
        <tr role="row">
            <th scope="row" role="rowheader"><?= $escape($student['ho_ten']) ?></th>
            <?php foreach ($gradeTable['skills'] as $key=>$label): ?>
            <td role="cell"><span class="mobile-cell-label" aria-hidden="true"><?= $escape($label) ?></span><span class="cell-content">
                <?php if ($gradeTable['editable']): ?>
                <input name="grade[<?= $escape($student['id']) ?>][<?= $escape($key) ?>]" inputmode="decimal"
                    maxlength="5" aria-label="<?= $escape($student['ho_ten'].' · '.$label) ?>" value="<?= $escape($student[$key] ?? '') ?>">
                <?php else: ?><?= $escape($student[$key] ?? '—') ?><?php endif ?>
            </span></td>
            <?php endforeach ?>
            <td role="cell" class="gradebook-review"><span class="mobile-cell-label" aria-hidden="true">Nhận xét</span><span class="cell-content">
                <?php if ($gradeTable['editable']): ?>
                <textarea name="grade[<?= $escape($student['id']) ?>][review]" rows="2" maxlength="3000"
                    aria-label="<?= $escape($student['ho_ten'].' · Nhận xét') ?>"><?= $escape($student['nhan_xet'] ?? '') ?></textarea>
                <?php else: ?><?= $escape($student['nhan_xet'] ?? '—') ?><?php endif ?>
            </span></td>
        </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
<?php endif ?>
<?php if ($gradeTable['editable']): ?>
    <div class="actions gradebook-actions">
        <?php if ($gradeTable['rows']): ?><button class="secondary" name="mode" value="save">Lưu nháp</button><?php endif ?>
        <button name="mode" value="publish">Công bố bảng điểm</button>
    </div>
<?php endif ?>
<?php if ($gradeTable['editable']): ?></form><?php endif ?>