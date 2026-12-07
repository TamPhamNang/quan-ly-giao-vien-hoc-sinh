<?php use SongKEdu\GiaoVienHocSinh\Profiles\StudentFields; ?>
<dl>
    <?php foreach (StudentFields::FIELDS as $key => [$label]): ?>
        <dt><?= $escape($label) ?></dt><dd><?= $escape($student[$key] ?? '—') ?></dd>
    <?php endforeach ?>
</dl>
