<?php
// Bài giảng (đường dẫn video/tài liệu theo buổi đã học) và bài tập (giao, xem bài nộp, chấm điểm).
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('giaovien');
$gv = (int)$u['giao_vien_id'];

$classes = my_class_options($gv);
$errors = ['bg' => [], 'bt' => [], 'cham' => []];
$old = ['buoi' => null, 'tieu_de' => '', 'duong_dan' => '', 'mo_ta' => '', 'lop' => null, 'bt_tieu_de' => '', 'bt_mo_ta' => '', 'han_nop' => date('Y-m-d\T23:59', strtotime('+7 day')), 'bt_buoi' => null];

/** Bài tập thuộc lớp giáo viên phụ trách. */
function my_assignment(?int $id, int $gv): ?array
{
    return $id ? q_one('SELECT bt.*, l.ma ma_lop, l.ten ten_lop FROM bai_tap bt JOIN lop_hoc l ON l.id = bt.lop_hoc_id
                        WHERE bt.id = ? AND l.giao_vien_id = ?', [$id, $gv]) : null;
}

if (is_post()) {
    csrf_check();
    $action = post_str('action');

    if ($action === 'lecture') {
        $old = array_merge($old, ['buoi' => post_int('buoi'), 'tieu_de' => post_str('tieu_de', 200), 'duong_dan' => post_str('duong_dan', 500), 'mo_ta' => post_str('mo_ta', 2000)]);
        $b = $old['buoi'] ? q_one("SELECT b.*, l.ma ma_lop FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                                    WHERE b.id = ? AND b.giao_vien_id = ? AND b.ngay <= CURDATE() AND b.trang_thai <> 'da_huy'", [$old['buoi'], $gv]) : null;
        if (!$b) $errors['bg'][] = 'Chọn buổi học bạn đã dạy.';
        if ($old['tieu_de'] === '') $errors['bg'][] = 'Nhập tiêu đề bài giảng.';
        if (!filter_var($old['duong_dan'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $old['duong_dan'])) $errors['bg'][] = 'Đường dẫn phải là địa chỉ http:// hoặc https:// hợp lệ.';
        if (!$errors['bg']) {
            q('INSERT INTO bai_giang (buoi_hoc_id, tieu_de, duong_dan, mo_ta, giao_vien_id) VALUES (?,?,?,?,?)',
                [$b['id'], $old['tieu_de'], $old['duong_dan'], $old['mo_ta'] ?: null, $gv]);
            write_log('Gửi bài giảng', $b['ma_lop'], $old['tieu_de']);
            flash('ok', 'Đã gửi bài giảng "' . $old['tieu_de'] . '". Học sinh của lớp đã xem được.');
            redirect('giaovien/baigiang.php');
        }
    }

    if ($action === 'del_lecture' && ($id = post_int('id'))) {
        $n = q('DELETE FROM bai_giang WHERE id = ? AND giao_vien_id = ?', [$id, $gv])->rowCount();
        flash($n ? 'ok' : 'err', $n ? 'Đã xóa bài giảng.' : 'Không xóa được bài giảng này.');
        redirect('giaovien/baigiang.php');
    }

    if ($action === 'assign') {
        $old = array_merge($old, ['lop' => post_int('lop'), 'bt_tieu_de' => post_str('bt_tieu_de', 200), 'bt_mo_ta' => post_str('bt_mo_ta', 5000),
                                  'han_nop' => post_str('han_nop', 16), 'bt_buoi' => post_int('bt_buoi')]);
        $lop = my_class($old['lop'], $gv);
        if (!$lop) $errors['bt'][] = 'Chọn lớp bạn phụ trách.';
        if ($old['bt_tieu_de'] === '') $errors['bt'][] = 'Nhập tiêu đề bài tập.';
        $due = DateTime::createFromFormat('Y-m-d\TH:i', $old['han_nop']);
        if (!$due) $errors['bt'][] = 'Hạn nộp không hợp lệ.';
        elseif ($due->getTimestamp() <= time()) $errors['bt'][] = 'Hạn nộp phải ở tương lai.';
        if ($lop && $old['bt_buoi'] && !q_val('SELECT 1 FROM buoi_hoc WHERE id = ? AND lop_hoc_id = ?', [$old['bt_buoi'], $lop['id']])) $errors['bt'][] = 'Buổi học không thuộc lớp đã chọn.';
        if (!$errors['bt']) {
            q('INSERT INTO bai_tap (lop_hoc_id, buoi_hoc_id, tieu_de, mo_ta, han_nop, giao_vien_id) VALUES (?,?,?,?,?,?)',
                [$lop['id'], $old['bt_buoi'], $old['bt_tieu_de'], $old['bt_mo_ta'] ?: null, $due->format('Y-m-d H:i:00'), $gv]);
            $id = db()->lastInsertId();
            write_log('Giao bài tập', $lop['ma'], $old['bt_tieu_de']);
            flash('ok', "Đã giao bài tập \"{$old['bt_tieu_de']}\" cho lớp {$lop['ma']}.");
            redirect('giaovien/baigiang.php?bt=' . $id);
        }
    }

    if ($action === 'grade' && ($bt = my_assignment(post_int('bt'), $gv))) {
        $in = (array)($_POST['g'] ?? []);
        $subs = q_all('SELECT id FROM bai_nop WHERE bai_tap_id = ?', [$bt['id']]);
        $updates = [];
        foreach ($subs as $s) {
            $row = (array)($in[$s['id']] ?? []);
            $raw = str_replace(',', '.', trim((string)($row['diem'] ?? '')));
            if ($raw !== '' && (!is_numeric($raw) || (float)$raw < 0 || (float)$raw > 10)) { $errors['cham'][] = 'Điểm bài tập từ 0 đến 10.'; break; }
            $updates[] = [$raw === '' ? null : round((float)$raw, 1), mb_substr(trim((string)($row['nhan_xet'] ?? '')), 0, 500) ?: null, $s['id']];
        }
        if (!$errors['cham']) {
            tx(function () use ($updates) {
                foreach ($updates as [$d, $nx, $id]) {
                    q('UPDATE bai_nop SET diem = ?, nhan_xet = ?, cham_luc = IF(? IS NULL, NULL, COALESCE(cham_luc, NOW())) WHERE id = ?', [$d, $nx, $d, $id]);
                }
            });
            flash('ok', 'Đã lưu điểm bài tập.');
            redirect('giaovien/baigiang.php?bt=' . $bt['id']);
        }
    }
}

/* ---------- Dữ liệu ---------- */
$mySessions = q_all("SELECT b.id, b.ngay, b.gio_bat_dau, b.gio_ket_thuc, b.noi_dung, l.ma ma_lop, l.ten ten_lop FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                     WHERE b.giao_vien_id = ? AND b.ngay <= CURDATE() AND b.ngay >= CURDATE() - INTERVAL 60 DAY AND b.trang_thai <> 'da_huy'
                     ORDER BY b.ngay DESC, b.gio_bat_dau DESC", [$gv]);
$sessionOpts = [];
foreach ($mySessions as $s) $sessionOpts[$s['id']] = "{$s['ten_lop']} · " . date('d/m', strtotime($s['ngay'])) . ($s['noi_dung'] ? " · {$s['noi_dung']}" : '');

$lectures = q_all("SELECT g.*, b.ngay, l.ma ma_lop FROM bai_giang g JOIN buoi_hoc b ON b.id = g.buoi_hoc_id JOIN lop_hoc l ON l.id = b.lop_hoc_id
                   WHERE g.giao_vien_id = ? ORDER BY g.created_at DESC LIMIT 15", [$gv]);

$assignments = q_all("SELECT bt.*, l.ma ma_lop,
                             (SELECT COUNT(*) FROM bai_nop n WHERE n.bai_tap_id = bt.id) da_nop,
                             (SELECT COUNT(*) FROM dang_ky d WHERE d.lop_hoc_id = bt.lop_hoc_id AND d.trang_thai = 'hieu_luc') si_so
                      FROM bai_tap bt JOIN lop_hoc l ON l.id = bt.lop_hoc_id
                      WHERE l.giao_vien_id = ? ORDER BY bt.han_nop DESC LIMIT 30", [$gv]);
$bt = my_assignment(get_int('bt') ?? post_int('bt') ?? ($assignments[0]['id'] ?? null), $gv);

// Buổi sắp tới của lớp phụ trách, để gắn bài tập
$classSessions = [];
foreach (q_all("SELECT b.id, b.ngay, b.lop_hoc_id, l.ma FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                WHERE l.giao_vien_id = ? AND b.trang_thai <> 'da_huy' AND b.ngay >= CURDATE() - INTERVAL 14 DAY ORDER BY b.ngay", [$gv]) as $s) {
    $classSessions[$s['id']] = "{$s['ma']} · " . thu_ngay($s['ngay']);
}

render_header('Bài giảng & bài tập', 'giaovien/baigiang.php');
echo page_head('Bài giảng & bài tập', 'Gửi bài giảng sau buổi học, giao bài tập và chấm bài học sinh nộp.');

echo '<div class="cols">';
echo panel('Gửi bài giảng online', errors_html($errors['bg'])
    . ($sessionOpts ? '<form method="post" class="form" style="border:0;padding:0;grid-template-columns:1fr" novalidate>' . csrf_field()
    . '<input type="hidden" name="action" value="lecture">'
    . select_field('buoi', 'Buổi học', $sessionOpts, $old['buoi'], ['placeholder' => '— Chọn buổi đã dạy —'])
    . input_field('tieu_de', 'Tiêu đề', $old['tieu_de'], ['required' => true, 'attrs' => ' maxlength="200"'])
    . input_field('duong_dan', 'Đường dẫn video / tài liệu', $old['duong_dan'], ['type' => 'url', 'required' => true, 'attrs' => ' placeholder="https://"'])
    . input_field('mo_ta', 'Ghi chú', $old['mo_ta'], ['type' => 'textarea'])
    . '<div><button class="btn" type="submit">Gửi bài giảng</button></div></form>'
    : '<p class="empty">Chưa có buổi đã dạy trong 60 ngày qua.</p>'));

echo panel('Giao bài tập', errors_html($errors['bt'])
    . ($classes ? '<form method="post" class="form" style="border:0;padding:0;grid-template-columns:1fr" novalidate>' . csrf_field()
    . '<input type="hidden" name="action" value="assign">'
    . select_field('lop', 'Lớp', $classes, $old['lop'], ['placeholder' => '— Chọn lớp —'])
    . select_field('bt_buoi', 'Gắn với buổi (không bắt buộc)', $classSessions, $old['bt_buoi'], ['placeholder' => '— Không gắn buổi —'])
    . input_field('bt_tieu_de', 'Tiêu đề', $old['bt_tieu_de'], ['required' => true, 'attrs' => ' maxlength="200"'])
    . input_field('bt_mo_ta', 'Yêu cầu', $old['bt_mo_ta'], ['type' => 'textarea'])
    . input_field('han_nop', 'Hạn nộp', $old['han_nop'], ['type' => 'datetime-local', 'required' => true])
    . '<div><button class="btn" type="submit">Giao bài tập</button></div></form>'
    : '<p class="empty">Bạn chưa phụ trách lớp nào đang mở.</p>'));
echo '</div>';

/* ---------- Bài nộp & chấm ---------- */
if ($bt) {
    $sel = '<form class="tools" method="get"><select name="bt" aria-label="Chọn bài tập" onchange="this.form.submit()" style="min-width:320px">';
    foreach ($assignments as $a) $sel .= '<option value="' . e($a['id']) . '"' . ((int)$a['id'] === (int)$bt['id'] ? ' selected' : '') . '>'
        . e("{$a['ma_lop']} · {$a['tieu_de']} · {$a['da_nop']}/{$a['si_so']} đã nộp") . '</option>';
    $sel .= '</select></form>';

    $subs = q_all("SELECT h.ma, h.ho_ten, n.id nop_id, n.nop_luc, n.ten_tep_goc, n.kich_thuoc, n.diem, n.nhan_xet
                   FROM dang_ky d JOIN hoc_sinh h ON h.id = d.hoc_sinh_id
                   LEFT JOIN bai_nop n ON n.bai_tap_id = ? AND n.hoc_sinh_id = h.id
                   WHERE d.lop_hoc_id = ? AND (d.trang_thai = 'hieu_luc' OR n.id IS NOT NULL)
                   ORDER BY n.nop_luc IS NULL, h.ho_ten", [$bt['id'], $bt['lop_hoc_id']]);
    $rows = array_map(function ($s) use ($bt) {
        if (!$s['nop_id']) return [e($s['ho_ten']), tag('Chưa nộp', 'y'), '—', '—', ''];
        $late = strtotime($s['nop_luc']) > strtotime($bt['han_nop']);
        return [
            e($s['ho_ten']),
            e(fmt_date($s['nop_luc'], 'd/m H:i')) . ($late ? ' ' . tag('Nộp muộn', 'r') : ''),
            '<a href="' . e(url('tainop.php?id=' . $s['nop_id'])) . '">' . e($s['ten_tep_goc']) . '</a> <span class="note">' . e(number_format($s['kich_thuoc'] / 1024, 0)) . ' KB</span>',
            '<input type="number" min="0" max="10" step="0.1" name="g[' . e($s['nop_id']) . '][diem]" value="' . e($s['diem'] ?? '') . '" style="width:74px" aria-label="Điểm ' . e($s['ho_ten']) . '">',
            '<input name="g[' . e($s['nop_id']) . '][nhan_xet]" value="' . e($s['nhan_xet'] ?? '') . '" maxlength="500" aria-label="Nhận xét ' . e($s['ho_ten']) . '">',
        ];
    }, $subs);
    $hasSubs = (bool)array_filter($subs, fn($s) => $s['nop_id']);

    echo panel('Bài tập đã nộp', $sel
        . '<p class="note">' . e($bt['tieu_de']) . ' · hạn nộp ' . e(fmt_date($bt['han_nop'], 'H:i d/m/Y')) . ($bt['mo_ta'] ? ' · ' . e($bt['mo_ta']) : '') . '</p>'
        . errors_html($errors['cham'])
        . '<form method="post" novalidate>' . csrf_field() . '<input type="hidden" name="action" value="grade"><input type="hidden" name="bt" value="' . e($bt['id']) . '">'
        . table(['Học sinh', 'Nộp lúc', 'Bài làm', 'Điểm (0–10)', 'Nhận xét'], $rows, 'Lớp chưa có học sinh.')
        . ($hasSubs ? '<div class="tools" style="margin-top:14px"><button class="btn" type="submit">Lưu điểm</button></div>' : '') . '</form>');
}

echo panel('Bài giảng đã gửi', table(['Buổi', 'Lớp', 'Tiêu đề', 'Đường dẫn', ''], array_map(fn($g) => [
    e(fmt_date($g['ngay'], 'd/m')), e($g['ma_lop']), e($g['tieu_de']),
    '<a href="' . e($g['duong_dan']) . '" target="_blank" rel="noopener noreferrer">Mở</a>',
    action_button('del_lecture', ['id' => $g['id']], 'Xóa', 'btn sm ghost', 'Xóa bài giảng này?'),
], $lectures), 'Chưa gửi bài giảng nào.'));

render_footer();
