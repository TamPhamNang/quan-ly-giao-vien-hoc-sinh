<?php use SongKEdu\GiaoVienHocSinh\Profiles\StudentFields; ?>
<?php foreach ($fields as $key): ?>
    <?php [$label, $length, $required, $type] = StudentFields::FIELDS[$key]; ?>
    <?php $value = $values[$key] ?? ''; ?>
    <label for="<?= $escape($key) ?>">
        <?= $escape($label) ?><?= $required ? ' *' : '' ?>
        <input id="<?= $escape($key) ?>" name="<?= $escape($key) ?>"
            type="<?= $escape($type) ?>" maxlength="<?= $escape($length) ?>"
            value="<?= $escape(is_string($value) ? $value : '') ?>" <?= $required ? 'required' : '' ?>>
    </label>
<?php endforeach ?>
