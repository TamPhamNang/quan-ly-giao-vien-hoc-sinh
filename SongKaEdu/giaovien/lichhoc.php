<?php
// Lập lịch & đổi lịch cho lớp mình phụ trách. Mọi buổi đều được kiểm tra trùng lớp, phòng, giáo viên, học sinh.
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('giaovien');
$gv = (int)$u['giao_vien_id'];

$classes = my_class_options($gv);
$lopId = get_int('lop') ?? post_int('lop') ?? (array_key_first($classes) ?: null);
$lop = my_class($lopId, $gv);
$errors = [];
$old = ['ngay' => date('Y-m-d'), 'lap_den' => '', 'thu' => [], 'gio_bat_dau' => '18:00', 'gio_ket_thuc' => '19:30', 'phong' => null, 'noi_dung' => ''];
$editErr = [];

/** Buổi thuộc lớp mình phụ trách, còn đổi được. */
function editable_session(?int $id, int $gv): array
{
    $b = $id ? q_one("SELECT b.*, l.ma ma_lop FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                      WHERE b.id = ? AND l.giao_vien_id = ? AND l.trang_thai IN ('cho_lich','dang_hoc')", [$id, $gv]) : null;
    if (!$b) throw new DomainException('Không tìm thấy buổi học thuộc lớp bạn phụ trách.');
    if ($b['trang_thai'] !== 'da_len_lich' || $b['ngay'] < date('Y-m-d')) throw new DomainException('Chỉ đổi hoặc hủy được buổi chưa diễn ra.');
    if (q_val('SELECT 1 FROM diem_danh WHERE buoi_hoc_id = ? LIMIT 1', [$b['id']])) throw new DomainException('Buổi đã có điểm danh, không đổi được.');
    return $b;
}

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    if (!$lop) { flash('err', 'Lớp không thuộc phạm vi bạn phụ trách.'); redirect('giaovien/lichhoc.php'); }
    $back = 'giaovien/lichhoc.php?lop=' . $lop['id'];

    /* ---------- Thêm buổi (một buổi hoặc lặp theo tuần) ---------- */
    if ($action === 'add') {
        $old = [
            'ngay' => post_str('ngay', 10), 'lap_den' => post_str('lap_den', 10),
            'thu' => array_values(array_intersect(array_map('intval', (array)($_POST['thu'] ?? [])), [1, 2, 3, 4, 5, 6, 7])),
            'gio_bat_dau' => post_str('gio_bat_dau', 5), 'gio_ket_thuc' => post_str('gio_ket_thuc', 5),
            'phong' => post_int('phong'), 'noi_dung' => post_str('noi_dung', 255),
        ];
        $dates = [];
        if (!valid_date($old['ngay'])) $errors[] = 'Ngày bắt đầu không hợp lệ.';
        elseif ($old['lap_den'] === '') $dates = [$old['ngay']];
        elseif (!valid_date($old['lap_den']) || $old['lap_den'] < $old['ngay']) $errors[] = 'Ngày "lặp đến" phải sau ngày bắt đầu.';
        elseif ((strtotime($old['lap_den']) - strtotime($old['ngay'])) / 86400 > 366) $errors[] = 'Chỉ lập lịch lặp tối đa 1 năm mỗi lần.';
        else {
            $days = $old['thu'] ?: [(int)date('N', strtotime($old['ngay']))];
            for ($t = strtotime($old['ngay']); $t <= strtotime($old['lap_den']); $t += 86400) {
                if (in_array((int)date('N', $t), $days, true)) $dates[] = date('Y-m-d', $t);
            }
            if (!$dates) $errors[] = 'Không có ngày nào khớp các thứ đã chọn.';
        }
        if (!$old['phong']) $errors[] = 'Chọn phòng học.';
        if (count($dates) > 100) $errors[] = 'Tối đa 100 buổi mỗi lần lập lịch.';

        if (!$errors) {
            foreach ($dates as $d) {
                $errors = array_merge($errors, check_session($lop, $gv, $old['phong'], $d, $old['gio_bat_dau'], $old['gio_ket_thuc']));
                if (count($errors) >= 8) { $errors[] = 'Còn các buổi khác có thể bị trùng. Hãy điều chỉnh rồi thử lại.'; break; }
            }
        }
        if (!$errors) {
            tx(function () use ($dates, $lop, $gv, $old, $u) {
                foreach ($dates as $d) {
                    q('INSERT INTO buoi_hoc (lop_hoc_id, giao_vien_id, phong_hoc_id, ngay, gio_bat_dau, gio_ket_thuc, noi_dung, created_by) VALUES (?,?,?,?,?,?,?,?)',
                        [$lop['id'], $gv, $old['phong'], $d, $old['gio_bat_dau'], $old['gio_ket_thuc'], $old['noi_dung'] ?: null, $u['id']]);
                }
                refresh_class_status((int)$lop['id']);
            });
            write_log('Lập lịch', $lop['ma'], count($dates) . ' buổi · ' . fmt_date($dates[0]) . ' → ' . fmt_date(end($dates)) . " · {$old['gio_bat_dau']}–{$old['gio_ket_thuc']}");
            $st = q_val('SELECT trang_thai FROM lop_hoc WHERE id = ?', [$lop['id']]);
            flash('ok', 'Đã thêm ' . count($dates) . " buổi cho lớp {$lop['ma']}."
                . ($lop['trang_thai'] === 'cho_lich' && $st === 'dang_hoc' ? ' Lớp đã chuyển sang "Đang học".' : '')
                . ($st === 'cho_lich' ? ' Lớp vẫn "Chờ lịch" vì chưa đủ sĩ số tối thiểu.' : ''));
            redirect($back . '&tuan=' . $dates[0]);
        }
    }

    /* ---------- Đổi buổi ---------- */
    if ($action === 'edit') {
        try {
            $b = editable_session(post_int('buoi'), $gv);
            $ngay = post_str('ngay', 10); $s = post_str('gio_bat_dau', 5); $e = post_str('gio_ket_thuc', 5);
            $phong = post_int('phong') ?? 0; $reason = post_str('ly_do', 255);
            if ($reason === '') $editErr[] = 'Nhập lý do đổi lịch.';
            $editErr = array_merge($editErr, check_session($lop, (int)$b['giao_vien_id'], $phong, $ngay, $s, $e, (int)$b['id']));
            if (!$editErr) {
                q('UPDATE buoi_hoc SET ngay = ?, gio_bat_dau = ?, gio_ket_thuc = ?, phong_hoc_id = ?, noi_dung = ?, ly_do_doi = ? WHERE id = ?',
                    [$ngay, $s, $e, $phong, post_str('noi_dung', 255) ?: null, $reason, $b['id']]);
                write_log('Đổi lịch', $b['ma_lop'], session_text($b) . ' → ' . thu_ngay($ngay) . " {$s}–{$e} · $reason");
                flash('ok', 'Đã đổi buổi ' . session_text($b) . ' sang ' . thu_ngay($ngay) . " {$s}–{$e}. Phòng cũ đã được giải phóng.");
                redirect($back . '&tuan=' . $ngay);
            }
        } catch (DomainException $ex) {
            flash('err', $ex->getMessage());
            redirect($back);
        }
    }

    /* ---------- Hủy buổi ---------- */
    if ($action === 'cancel') {
        try {
            $b = editable_session(post_int('buoi'), $gv);
            $reason = post_str('ly_do', 255);
            if ($reason === '') throw new DomainException('Nhập lý do hủy buổi.');
            q("UPDATE buoi_hoc SET trang_thai = 'da_huy', ly_do_doi = ? WHERE id = ?", [$reason, $b['id']]);
            write_log('Hủy buổi học', $b['ma_lop'], session_text($b) . " · $reason");
            flash('ok', 'Đã hủy buổi ' . session_text($b) . '.');
        } catch (DomainException $ex) {
            flash('err', $ex->getMessage());
        }
        redirect($back);
    }
}

/* ---------- Giao diện ---------- */
render_header('Lập lịch & đổi lịch', 'giaovien/lichhoc.php');
echo page_head('Lập lịch & đổi lịch', 'Hệ thống kiểm tra trùng lớp, giáo viên, phòng và học sinh trước khi lưu.');

if (!$classes) {
    echo panel('Chưa có lớp', '<p class="empty">Bạn chưa được phân công lớp nào đang mở.</p>');
    render_footer();
    exit;
}
if (!$lop) { echo '<div class="alert err">Lớp không thuộc phạm vi bạn phụ trách.</div>'; $lop = my_class(array_key_first($classes), $gv); }

// Chọn lớp
echo '<form class="tools" method="get"><select name="lop" aria-label="Chọn lớp" onchange="this.form.submit()">';
foreach ($classes as $id => $t) echo '<option value="' . e($id) . '"' . ((int)$id === (int)$lop['id'] ? ' selected' : '') . '>' . e($t) . '</option>';
echo '</select><noscript><button class="btn ghost">Xem</button></noscript></form>';

$size = class_size((int)$lop['id']);
$count = (int)q_val("SELECT COUNT(*) FROM buoi_hoc WHERE lop_hoc_id = ? AND trang_thai <> 'da_huy'", [$lop['id']]);
$rooms = room_options();

// Form sửa buổi
if (($sua = get_int('sua') ?? post_int('buoi')) && ($b = q_one("SELECT * FROM buoi_hoc WHERE id = ? AND lop_hoc_id = ?", [$sua, $lop['id']]))
    && (get_int('sua') || $editErr)) {
    $src = is_post() ? $_POST : $b;
    $val = fn($k) => is_post() ? post_str($k, 255) : (in_array($k, ['gio_bat_dau', 'gio_ket_thuc'], true) ? fmt_time($b[$k]) : ($b[$k] ?? ''));
    echo panel('Đổi buổi ' . session_text($b), errors_html($editErr)
        . '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="edit"><input type="hidden" name="lop" value="' . e($lop['id']) . '"><input type="hidden" name="buoi" value="' . e($b['id']) . '">'
        . input_field('ngay', 'Ngày học mới', $val('ngay'), ['type' => 'date', 'required' => true, 'attrs' => ' min="' . date('Y-m-d') . '"'])
        . select_field('phong', 'Phòng', $rooms, is_post() ? post_int('phong') : $b['phong_hoc_id'])
        . input_field('gio_bat_dau', 'Giờ bắt đầu', $val('gio_bat_dau'), ['type' => 'time', 'required' => true])
        . input_field('gio_ket_thuc', 'Giờ kết thúc', $val('gio_ket_thuc'), ['type' => 'time', 'required' => true])
        . input_field('noi_dung', 'Nội dung buổi học', $val('noi_dung'))
        . input_field('ly_do', 'Lý do đổi', is_post() ? post_str('ly_do') : '', ['required' => true])
        . '<div class="full"><button class="btn" type="submit">Lưu thay đổi</button> <a class="btn ghost" href="?lop=' . e($lop['id']) . '">Hủy</a></div></form>');
}

// Form thêm buổi
$thuLabels = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
$thuBoxes = '<div class="full"><label>Lặp vào các thứ <span class="note" style="font-weight:400">(chỉ dùng khi có "lặp đến"; bỏ trống = cùng thứ với ngày bắt đầu)</span></label><div class="tools" style="margin:0">';
foreach ($thuLabels as $k => $t) {
    $thuBoxes .= '<label style="font-weight:500;margin:0"><input type="checkbox" name="thu[]" value="' . $k . '" style="width:auto"' . (in_array($k, $old['thu'], true) ? ' checked' : '') . '> ' . $t . '</label>';
}
$thuBoxes .= '</div></div>';

echo panel("Lớp {$lop['ma']} – {$lop['ten']} · " . ($count ? "$count buổi" : 'chưa có lịch'),
    '<p class="note">Sĩ số ' . $size . '/' . (int)$lop['si_so_toi_da'] . ' (tối thiểu ' . (int)$lop['si_so_toi_thieu'] . ') · '
    . status_tag('lop', $lop['trang_thai']) . ($lop['ngay_bat_dau'] ? ' · ' . fmt_date($lop['ngay_bat_dau']) . ' – ' . fmt_date($lop['ngay_ket_thuc']) : '') . '</p>'
    . errors_html($errors)
    . '<form method="post" class="form" novalidate>' . csrf_field()
    . '<input type="hidden" name="action" value="add"><input type="hidden" name="lop" value="' . e($lop['id']) . '">'
    . input_field('ngay', 'Ngày học (bắt đầu)', $old['ngay'], ['type' => 'date', 'required' => true, 'attrs' => ' min="' . date('Y-m-d') . '"'])
    . input_field('lap_den', 'Lặp hằng tuần đến ngày', $old['lap_den'], ['type' => 'date', 'hint' => 'Bỏ trống nếu chỉ thêm một buổi.'])
    . $thuBoxes
    . select_field('phong', 'Phòng', $rooms, $old['phong'], ['placeholder' => '— Chọn phòng —'])
    . input_field('noi_dung', 'Nội dung buổi học', $old['noi_dung'], ['hint' => 'Không bắt buộc, vd: Writing Task 1'])
    . input_field('gio_bat_dau', 'Giờ bắt đầu', $old['gio_bat_dau'], ['type' => 'time', 'required' => true])
    . input_field('gio_ket_thuc', 'Giờ kết thúc', $old['gio_ket_thuc'], ['type' => 'time', 'required' => true])
    . '<div class="full"><button class="btn" type="submit">Thêm buổi học</button></div></form>');

// Lịch tuần của lớp
$tuan = get_str('tuan');
$mon = week_monday(valid_date($tuan) ? $tuan : null);
$sat = date('Y-m-d', strtotime("$mon +5 day"));
$week = q_all("SELECT b.ngay, b.gio_bat_dau, b.gio_ket_thuc, l.ten ten_lop, p.ten ten_phong FROM buoi_hoc b
               JOIN lop_hoc l ON l.id = b.lop_hoc_id JOIN phong_hoc p ON p.id = b.phong_hoc_id
               WHERE b.lop_hoc_id = ? AND b.ngay BETWEEN ? AND ? AND b.trang_thai <> 'da_huy'", [$lop['id'], $mon, $sat]);
$nav = '<div class="tools">'
    . '<a class="btn sm ghost" href="?lop=' . $lop['id'] . '&tuan=' . date('Y-m-d', strtotime("$mon -7 day")) . '">← Tuần trước</a>'
    . '<a class="btn sm ghost" href="?lop=' . $lop['id'] . '">Tuần này</a>'
    . '<a class="btn sm ghost" href="?lop=' . $lop['id'] . '&tuan=' . date('Y-m-d', strtotime("$mon +7 day")) . '">Tuần sau →</a></div>';
echo panel('Lịch tuần ' . date('d/m', strtotime($mon)) . ' – ' . date('d/m', strtotime($sat)), $nav . week_grid($week, $mon));

// Buổi sắp tới
$upcoming = q_all("SELECT b.*, p.ten ten_phong, g.ho_ten ten_gv FROM buoi_hoc b JOIN phong_hoc p ON p.id = b.phong_hoc_id JOIN giao_vien g ON g.id = b.giao_vien_id
                   WHERE b.lop_hoc_id = ? AND b.ngay >= CURDATE() ORDER BY b.ngay, b.gio_bat_dau LIMIT 40", [$lop['id']]);
echo panel('Buổi sắp tới', table(['Ngày', 'Giờ', 'Phòng', 'Nội dung', 'Giáo viên', 'Trạng thái', 'Thao tác'], array_map(function ($b) use ($lop, $gv) {
    $act = '';
    if ($b['trang_thai'] === 'da_len_lich') {
        $act = '<a class="btn sm ghost" href="?lop=' . $lop['id'] . '&sua=' . $b['id'] . '">Đổi</a> '
            . '<form method="post" style="display:inline-flex;gap:4px">' . csrf_field()
            . '<input type="hidden" name="action" value="cancel"><input type="hidden" name="lop" value="' . e($lop['id']) . '"><input type="hidden" name="buoi" value="' . e($b['id']) . '">'
            . '<input name="ly_do" placeholder="Lý do hủy" aria-label="Lý do hủy" required style="width:130px;padding:.25rem .5rem">'
            . '<button class="btn sm ghost" type="submit">Hủy buổi</button></form>';
    }
    return [e(thu_ngay($b['ngay'])), e(fmt_time($b['gio_bat_dau']) . '–' . fmt_time($b['gio_ket_thuc'])), e($b['ten_phong']),
        e($b['noi_dung'] ?? '—'), e($b['ten_gv']) . ((int)$b['giao_vien_id'] !== $gv ? ' ' . tag('Dạy thay', 'y') : ''),
        status_tag('buoi', $b['trang_thai']) . ($b['ly_do_doi'] ? '<br><span class="note">' . e($b['ly_do_doi']) . '</span>' : ''), $act];
}, $upcoming), 'Chưa có buổi học sắp tới.'));

render_footer();
