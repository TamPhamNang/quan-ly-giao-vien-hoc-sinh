<?php
// Lớp phụ đạo: buổi bổ trợ gắn với lớp chính khóa giáo viên đang dạy, chọn học sinh cần phụ đạo.
// Các buổi tiếp theo của lớp phụ đạo thêm ở trang Lập lịch (lớp phụ đạo xuất hiện trong danh sách lớp của bạn).
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('giaovien');
$gv = (int)$u['giao_vien_id'];

$mains = my_class_options($gv, 'chinh_khoa');
$mainId = get_int('lop') ?? post_int('lop') ?? (array_key_first($mains) ?: null);
$main = my_class($mainId, $gv);
if ($main && $main['loai'] !== 'chinh_khoa') $main = null;

$errors = [];
$old = ['ten' => '', 'ngay' => date('Y-m-d', strtotime('+1 day')), 'gio_bat_dau' => '18:00', 'gio_ket_thuc' => '19:30', 'phong' => null, 'hs' => []];

if (is_post() && post_str('action') === 'create') {
    csrf_check();
    if (!$main) { flash('err', 'Lớp chính khóa không thuộc phạm vi bạn phụ trách.'); redirect('giaovien/phudao.php'); }
    $old = [
        'ten' => post_str('ten', 120), 'ngay' => post_str('ngay', 10),
        'gio_bat_dau' => post_str('gio_bat_dau', 5), 'gio_ket_thuc' => post_str('gio_ket_thuc', 5),
        'phong' => post_int('phong'),
        'hs' => array_values(array_unique(array_filter(array_map('intval', (array)($_POST['hs'] ?? []))))),
    ];
    if ($old['ten'] === '') $errors[] = 'Nhập tên lớp phụ đạo.';
    if (!$old['hs']) $errors[] = 'Chọn ít nhất một học sinh cần phụ đạo.';
    if (!$old['phong']) $errors[] = 'Chọn phòng.';
    // Học sinh phải đang học lớp chính khóa
    $valid = array_map('intval', array_column(q_all("SELECT hoc_sinh_id FROM dang_ky WHERE lop_hoc_id = ? AND trang_thai = 'hieu_luc'", [$main['id']]), 'hoc_sinh_id'));
    if (array_diff($old['hs'], $valid)) $errors[] = 'Chỉ chọn học sinh đang học lớp chính khóa.';

    if (!$errors) {
        // Lớp tạm để kiểm tra phòng/giáo viên (học sinh được kiểm tra khi thêm vào lớp)
        $probe = ['id' => 0, 'loai' => 'phu_dao', 'si_so_toi_da' => count($old['hs']), 'ngay_bat_dau' => null, 'ngay_ket_thuc' => $main['ngay_ket_thuc']];
        $errors = check_session($probe, $gv, $old['phong'], $old['ngay'], $old['gio_bat_dau'], $old['gio_ket_thuc'], null, count($old['hs']));
    }
    if (!$errors) {
        try {
            $ma = tx(function () use ($main, $old, $gv, $u) {
                $ma = next_code('lop_hoc', 'PD-', 3);
                q("INSERT INTO lop_hoc (ma, ten, loai, khoa_hoc_id, lop_chinh_id, giao_vien_id, si_so_toi_thieu, si_so_toi_da, ngay_bat_dau, ngay_ket_thuc, created_by)
                   VALUES (?,?,'phu_dao',?,?,?,1,?,?,?,?)",
                    [$ma, $old['ten'], $main['khoa_hoc_id'], $main['id'], $gv, max(count($old['hs']), (int)$main['si_so_toi_da']), $old['ngay'], $main['ngay_ket_thuc'], $u['id']]);
                $id = (int)db()->lastInsertId();
                q('INSERT INTO buoi_hoc (lop_hoc_id, giao_vien_id, phong_hoc_id, ngay, gio_bat_dau, gio_ket_thuc, noi_dung, created_by) VALUES (?,?,?,?,?,?,?,?)',
                    [$id, $gv, $old['phong'], $old['ngay'], $old['gio_bat_dau'], $old['gio_ket_thuc'], $old['ten'], $u['id']]);
                foreach ($old['hs'] as $hs) enroll($hs, $id, date('Y-m-d'), (int)$u['id']);   // kiểm tra trùng lịch từng học sinh
                return $ma;
            });
            write_log('Tạo lớp phụ đạo', $ma, "{$old['ten']} · lớp chính {$main['ma']} · " . count($old['hs']) . ' học sinh');
            flash('ok', "Đã tạo lớp phụ đạo $ma – {$old['ten']} với " . count($old['hs']) . ' học sinh. Thêm buổi tiếp theo ở trang Lập lịch.');
            redirect('giaovien/phudao.php?lop=' . $main['id']);
        } catch (DomainException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

render_header('Lớp phụ đạo', 'giaovien/phudao.php');
echo page_head('Lớp phụ đạo', 'Mở buổi bổ trợ gắn với lớp chính khóa bạn đang dạy.');

if (!$mains) {
    echo panel('Chưa có lớp', '<p class="empty">Bạn chưa phụ trách lớp chính khóa nào đang mở.</p>');
    render_footer();
    exit;
}
$main ??= my_class(array_key_first($mains), $gv);

// Học sinh lớp chính kèm điểm gần nhất từng kỹ năng (để chọn người cần phụ đạo)
$students = q_all("SELECT h.id, h.ma, h.ho_ten,
                          (SELECT CONCAT_WS('|', k.nghe, k.noi, k.doc, k.viet) FROM ket_qua k JOIN dot_kiem_tra t ON t.id = k.dot_kiem_tra_id
                           WHERE k.dang_ky_id = d.id ORDER BY t.ngay DESC, t.id DESC LIMIT 1) diem
                   FROM dang_ky d JOIN hoc_sinh h ON h.id = d.hoc_sinh_id
                   WHERE d.lop_hoc_id = ? AND d.trang_thai = 'hieu_luc' ORDER BY h.ho_ten", [$main['id']]);
$picked = array_flip($old['hs']);

$sel = '<form class="tools" method="get"><select name="lop" aria-label="Lớp chính khóa" onchange="this.form.submit()">';
foreach ($mains as $id => $t) $sel .= '<option value="' . e($id) . '"' . ((int)$id === (int)$main['id'] ? ' selected' : '') . '>' . e($t) . '</option>';
$sel .= '</select></form>';
echo $sel;

$rows = array_map(function ($s) use ($picked) {
    $d = $s['diem'] ? explode('|', $s['diem']) : [];
    $cell = fn($i) => isset($d[$i]) && $d[$i] !== '' ? e(number_format((float)$d[$i], 1)) : '—';
    return ['<input type="checkbox" name="hs[]" value="' . e($s['id']) . '" form="pd" style="width:auto"' . (isset($picked[$s['id']]) ? ' checked' : '')
        . ' aria-label="Chọn ' . e($s['ho_ten']) . '">', e($s['ma']), e($s['ho_ten']), $cell(0), $cell(1), $cell(2), $cell(3)];
}, $students);

echo '<div class="cols">';
echo panel('Thêm lớp phụ đạo', errors_html($errors)
    . '<form id="pd" method="post" class="form" style="border:0;padding:0;grid-template-columns:1fr" novalidate>' . csrf_field()
    . '<input type="hidden" name="action" value="create"><input type="hidden" name="lop" value="' . e($main['id']) . '">'
    . '<p class="note" style="margin:0">Lớp chính khóa: <b>' . e($main['ma'] . ' · ' . $main['ten']) . '</b></p>'
    . input_field('ten', 'Tên lớp phụ đạo', $old['ten'], ['required' => true, 'attrs' => ' placeholder="Ôn Writing Task 1"'])
    . input_field('ngay', 'Ngày buổi đầu', $old['ngay'], ['type' => 'date', 'required' => true, 'attrs' => ' min="' . date('Y-m-d') . '"'])
    . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">'
    . input_field('gio_bat_dau', 'Giờ bắt đầu', $old['gio_bat_dau'], ['type' => 'time'])
    . input_field('gio_ket_thuc', 'Giờ kết thúc', $old['gio_ket_thuc'], ['type' => 'time']) . '</div>'
    . select_field('phong', 'Phòng', room_options(), $old['phong'], ['placeholder' => '— Chọn phòng —'])
    . '<div><button class="btn" type="submit">Tạo lớp phụ đạo</button></div></form>');
echo panel('Chọn học sinh cần phụ đạo', '<p class="note">Điểm kỳ kiểm tra gần nhất.</p>'
    . table(['', 'Mã', 'Học sinh', 'Nghe', 'Nói', 'Đọc', 'Viết'], $rows, 'Lớp chưa có học sinh.'));
echo '</div>';

// Lớp phụ đạo hiện có của lớp chính này
$list = q_all("SELECT l.*, (SELECT COUNT(*) FROM dang_ky d WHERE d.lop_hoc_id = l.id AND d.trang_thai = 'hieu_luc') si_so,
                      (SELECT MIN(CONCAT(b.ngay, ' ', b.gio_bat_dau)) FROM buoi_hoc b WHERE b.lop_hoc_id = l.id AND b.ngay >= CURDATE() AND b.trang_thai = 'da_len_lich') tiep
               FROM lop_hoc l WHERE l.lop_chinh_id = ? ORDER BY l.id DESC", [$main['id']]);
echo panel('Lớp phụ đạo của ' . $main['ma'], table(['Mã', 'Tên', 'Học sinh', 'Buổi tiếp theo', 'Trạng thái', ''], array_map(fn($l) => [
    e($l['ma']), e($l['ten']), e($l['si_so']), e($l['tiep'] ? fmt_date($l['tiep'], 'd/m H:i') : '—'), status_tag('lop', $l['trang_thai']),
    in_array($l['trang_thai'], ['cho_lich', 'dang_hoc'], true) ? '<a class="btn sm ghost" href="' . e(url('giaovien/lichhoc.php?lop=' . $l['id'])) . '">Lịch</a>' : '',
], $list), 'Chưa có lớp phụ đạo.'));

render_footer();
