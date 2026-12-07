<?php
use SongKEdu\QuanTriTaiKhoan\Middleware\Csrf;
use SongKEdu\GiaoVienHocSinh\Shared\PortalNavigation;
$sections = array_filter($blocks, static fn ($block) => !empty($block['title']) && empty($block['popup']) && empty($block['fold']));
$search = trim((string)($_GET['q'] ?? ''));
?>
<div class="heading"><h1><?= $escape($title) ?></h1></div>
<?php if (isset($_SESSION['form_error'])): ?>
    <p class="alert error" role="alert"><?= $escape($_SESSION['form_error']) ?></p>
    <?php unset($_SESSION['form_error']); ?>
<?php endif ?>
<?php if (count($sections) >= 3): ?>
<nav class="section-nav" aria-label="Các phần trên trang">
    <?php foreach ($sections as $index => $section): ?>
        <a href="#<?= $escape(PortalNavigation::sectionId($section['title'], $index)) ?>"><?= $escape($section['title']) ?></a>
    <?php endforeach ?>
</nav>
<?php endif ?>
<?php foreach ($blocks as $index => $block): ?>
    <?php
    $compact=!empty($block['popup']) || !empty($block['fold']);
    $displayRows=$block['rows'] ?? null;
    if (is_array($displayRows) && $search!=='') {
        $displayRows=array_values(array_filter($displayRows,static function (array $row) use ($search): bool {
            $text=[];
            foreach ($row as $cell) { $text[]=is_array($cell)?(string)($cell[0] ?? ''):(string)($cell ?? ''); }
            return mb_stripos(implode(' ',$text),$search)!==false;
        }));
    }
    $openPopup=!empty($block['showPopup']) || ($formFeedback
        && in_array($formFeedback['key'],array_column($block['forms'] ?? [],'key'),true));
    ?>
    <section id="<?= $escape(PortalNavigation::sectionId($block['title'] ?? '', $index)) ?>" class="card review-block <?= !empty($block['menuOnly'])?'menu-only-block':'' ?> <?= $compact ? 'compact-action' : '' ?> <?= isset($block['rows']) ? 'table-wrap' : '' ?> <?= array_keys($block) === ['links'] ? 'link-strip' : '' ?>">
    <?php if ($compact): ?>
    <details <?= !empty($block['popup'])?'data-form-popup':'' ?> <?= $openPopup?'open':'' ?>><summary><?= $escape($block['title']) ?></summary><div class="compact-body">
    <?php endif ?>
    <?php if (!$compact && !empty($block['title'])): ?><h2><?= $escape($block['title']) ?><?php if (isset($block['badge'])): ?> <span class="state attendance-state"><?= $escape($block['badge']) ?></span><?php endif ?></h2><?php endif ?>
    <?php if (isset($block['schedule'])) { $schedule=$block['schedule']; require $src.'/GiaoVien/giao-vien-lich-day.php'; } ?>
    <?php if (!empty($block['text'])): ?><p class="preserve"><?= $escape($block['text']) ?></p><?php endif ?>
    <?php foreach ($block['links'] ?? [] as $link): ?>
        <a class="workspace-link" href="<?= $escape($link[1]) ?>"><?= $escape($link[0]) ?></a>
    <?php endforeach ?>
    <?php if (isset($block['rows'])): ?>
        <?php if ($block['rows']): ?>
        <form class="table-tools" method="get" role="search">
            <label for="table-search-<?= (int)$index ?>">Tìm trong bảng</label>
            <input type="search" id="table-search-<?= (int)$index ?>" name="q" value="<?= $escape($search) ?>" placeholder="Nhập từ khóa">
            <?php foreach ($_GET as $key=>$value): if ($key!=='q' && is_string($value)): ?><input type="hidden" name="<?= $escape($key) ?>" value="<?= $escape($value) ?>"><?php endif; endforeach ?>
            <button type="submit">Tìm</button>
            <?php if ($search!==''): ?><a href="<?= $escape(parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH) ?: '/') ?>">Xóa lọc</a><?php endif ?>
            <span><?= count($displayRows) ?> / <?= count($block['rows']) ?> dòng</span>
        </form>
        <?php endif ?>
        <?php if (!$displayRows): ?><p class="empty-state"><?= $search!==''?'Không có kết quả phù hợp.':'Chưa có dữ liệu.' ?></p><?php else: ?>
        <table <?= !empty($block['mobileRows']) ? 'class="mobile-rows" role="table"' : '' ?>><thead role="rowgroup"><tr role="row">
            <?php foreach ($block['headers'] as $label): ?><th scope="col" role="columnheader"><?= $escape($label) ?></th><?php endforeach ?>
        </tr></thead><tbody role="rowgroup">
        <?php foreach ($displayRows as $row): ?><tr role="row">
            <?php foreach ($row as $column => $cell): ?><td role="cell"><?php if (!empty($block['mobileRows'])): ?><span class="mobile-cell-label" aria-hidden="true"><?= $escape($block['headers'][$column]) ?></span><?php endif ?><span class="cell-content"><?php if (is_array($cell)): ?>
                <a href="<?= $escape($cell[1]) ?>"><?= $escape($cell[0]) ?></a>
            <?php elseif (in_array($block['headers'][$column] ?? '', ['Trạng thái', 'Điểm danh', 'Hiệu lực', 'Lý do kết thúc'], true) && $cell !== null): ?>
                <span class="state"><?= $escape(\SongKEdu\GiaoVienHocSinh\Shared\DisplayState::label($cell)) ?></span>
            <?php else: ?><?= $escape($cell ?? '—') ?><?php endif ?></span></td><?php endforeach ?>
        </tr><?php endforeach ?>
        </tbody></table>
        <?php endif ?>
    <?php endif ?>
    <?php if (isset($block['gradeTable'])) {
        $gradeTable=$block['gradeTable'];
        require $src.'/GiaoVien/giao-vien-bang-diem.php';
    } ?>
    <?php if (isset($block['roll'])) {
        $roll=$block['roll'];
        require $src.'/GiaoVien/giao-vien-bieu-mau-diem-danh.php';
    } ?>
    <?php foreach ($block['forms'] ?? [] as $form): ?>
        <?php
        $method=$form['method'] ?? 'post';
        $feedback=$formFeedback && ($form['key'] ?? null)===$formFeedback['key'] ? $formFeedback : null;
        ?>
        <form class="workspace-form" method="<?= $escape($method) ?>" action="<?= $escape($form['action']) ?>"
            <?= !empty($form['upload']) ? 'enctype="multipart/form-data"' : '' ?>>
            <?php if ($method === 'post'): ?><input type="hidden" name="_csrf" value="<?= $escape(Csrf::token()) ?>"><?php endif ?>
            <?php if ($feedback): ?><p class="alert error workspace-form-error" role="alert" tabindex="-1"><?= $escape($feedback['message']) ?></p><?php endif ?>
            <?php foreach ($form['fields'] ?? [] as $field):
                [$name,$label,$type,$value,$choices,$required]=array_pad($field,6,null);
                $restored=$feedback['values'][$name] ?? null;
                if (is_string($restored) || ($type==='checklist' && is_array($restored))) { $value=$restored; } ?>
                <?php if ($type==='hidden'): ?>
                    <input type="hidden" name="<?= $escape($name) ?>" value="<?= $escape($value) ?>">
                <?php elseif ($type==='checklist'): ?>
                    <fieldset><legend><?= $escape($label) ?></legend><div class="checks">
                    <?php foreach ($choices as $key=>$choice): ?>
                        <label><input type="checkbox" name="<?= $escape($name) ?>[]" value="<?= $escape($key) ?>"
                            <?= is_array($value) && in_array((string)$key,$value,true)?'checked':'' ?>><?= $escape($choice) ?></label>
                    <?php endforeach ?>
                    </div></fieldset>
                <?php else: ?>
                    <label><?= $escape($label) ?>
                    <?php if ($required): ?><span class="required-mark" aria-hidden="true">*</span><?php endif ?>
                    <?php if ($type==='select'): ?>
                        <select name="<?= $escape($name) ?>" <?= $required?'required':'' ?>>
                        <option value="">Chọn</option>
                        <?php foreach ($choices as $key=>$choice): ?>
                            <option value="<?= $escape($key) ?>" <?= (string)$key===(string)$value?'selected':'' ?>><?= $escape($choice) ?></option>
                        <?php endforeach ?>
                        </select>
                    <?php elseif ($type==='textarea'): ?>
                        <textarea name="<?= $escape($name) ?>" rows="3" <?= $required?'required':'' ?>><?= $escape($value ?? '') ?></textarea>
                    <?php else: ?>
                        <input type="<?= $escape($type) ?>" name="<?= $escape($name) ?>"
                            <?php if ($type==='file'): ?>accept="<?= $escape($field[6] ?? '.pdf,.docx,.pptx,.jpg,.jpeg,.png') ?>" <?php else: ?>value="<?= $escape($value ?? '') ?>" <?php endif ?>
                            <?= $required?'required':'' ?>>
                    <?php endif ?>
                    </label>
                <?php endif ?>
            <?php endforeach ?>
            <div class="actions">
            <?php foreach ($form['buttons'] as $button):
                [$label,$name,$value,$variant]=array_pad($button,4,null); ?>
                <button type="submit" <?= $variant==='secondary'?'class="secondary"':'' ?> <?= $name!==null ? 'name="'.$escape($name).'" value="'.$escape($value).'"' : '' ?>><?= $escape($label) ?></button>
            <?php endforeach ?>
            </div>
        </form>
    <?php endforeach ?>
    <?php if ($compact): ?></div></details><?php endif ?>
    </section>
<?php endforeach ?>
