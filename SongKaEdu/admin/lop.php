<?php
// Lớp học: mở lớp (kèm danh sách học sinh), sửa, phân công giáo viên, hủy lớp, kết thúc lớp, xem danh sách lớp.
// Lịch học do giáo viên phụ trách tự lập.
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('admin');

$errors = [];
$form = get_str('form');          // 'new' | 'edit' | 'huy'
$old = [];

/** Giáo viên có thể phân công: đang dạy, cộng giáo viên hiện tại của lớp (nếu có). */
function teacher_options(?int $current = null): array
{
    $rows = q_all("SELECT id, ma, ho_ten, chuyen_mon FROM giao_vien WHERE trang_thai = 'dang_day' OR id = ? ORDER BY ho_ten", [$current ?? 0]);
    $out = [];
    foreach ($rows as $r) $out[$r['id']] = "{$r['ma']} · {$r['ho_ten']}" . ($r['chuyen_mon'] ? " ({$r['chuyen_mon']})" : '');
    return $out;
}

/** Đọc & kiểm tra các trường chung của form lớp. */
function read_class_form(array &$errors): array
{
    $d = [
        'ma' => strtoupper(post_str('ma', 20)),
        'ten' => post_str('ten', 120),
        'khoa_hoc_id' => post_int('khoa_hoc_id'),
        'giao_vien_id' => post_int('giao_vien_id'),
        'si_so_toi_thieu' => post_str('si_so_toi_thieu', 4),
        'si_so_toi_da' => post_str('si_so_toi_da', 4),
        'ngay_bat_dau' => post_str('ngay_bat_dau', 10),
        'ngay_ket_thuc' => post_str('ngay_ket_thuc', 10),
    ];
    if ($d['ma'] !== '' && !preg_match('/^[A-Z0-9][A-Z0-9\-]{1,19}$/', $d['ma'])) $errors['ma'] = 'Mã chỉ gồm chữ không dấu, số và dấu gạch.';
    if ($d['ten'] === '') $errors['ten'] = 'Tên lớp không được để trống.';
    if (!preg_match('/^\d{1,3}$/', $d['si_so_toi_thieu']) || (int)$d['si_so_toi_thieu'] < 1) $errors['si_so_toi_thieu'] = 'Sĩ số tối thiểu là số nguyên dương.';
    if (!preg_match('/^\d{1,3}$/', $d['si_so_toi_da']) || (int)$d['si_so_toi_da'] < 1) $errors['si_so_toi_da'] = 'Sĩ số tối đa là số nguyên dương.';
    elseif (!isset($errors['si_so_toi_thieu']) && (int)$d['si_so_toi_thieu'] > (int)$d['si_so_toi_da']) $errors['si_so_toi_thieu'] = 'Sĩ số tối thiểu không được lớn hơn tối đa.';
    foreach (['ngay_bat_dau', 'ngay_ket_thuc'] as $k) {
        if ($d[$k] !== '' && !valid_date($d[$k])) $errors[$k] = 'Ngày không hợp lệ.';
    }
    if (!isset($errors['ngay_bat_dau'], $errors['ngay_ket_thuc']) && $d['ngay_bat_dau'] !== '' && $d['ngay_ket_thuc'] !== '' && $d['ngay_bat_dau'] > $d['ngay_ket_thuc']) {
        $errors['ngay_ket_thuc'] = 'Ngày kết thúc phải sau ngày bắt đầu.';
    }
    if ($d['giao_vien_id'] && !q_val("SELECT 1 FROM giao_vien WHERE id = ?", [$d['giao_vien_id']])) $errors['giao_vien_id'] = 'Giáo viên không hợp lệ.';
    return $d;
}

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    $id = post_int('id');

    /* ---------- Mở lớp mới ---------- */
    if ($action === 'create') {
        $form = 'new';
        $old = read_class_form($errors);
        $students = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['hoc_sinh'] ?? [])))));
        $old['hoc_sinh'] = $students;

        $kh = $old['khoa_hoc_id'] ? q_one('SELECT ma, trang_thai FROM khoa_hoc WHERE id = ?', [$old['khoa_hoc_id']]) : null;
        if (!$kh) $errors['khoa_hoc_id'] = 'Chọn khóa học.';
        elseif ($kh['trang_thai'] !== 'dang_mo') $errors['khoa_hoc_id'] = 'Khóa học đang tạm ngưng, không mở được lớp mới.';
        if ($old['giao_vien_id'] && q_val("SELECT trang_thai FROM giao_vien WHERE id = ?", [$old['giao_vien_id']]) !== 'dang_day') {
            $errors['giao_vien_id'] = 'Giáo viên không ở trạng thái đang dạy.';
        }
        if (!isset($errors['si_so_toi_da']) && count($students) > (int)$old['si_so_toi_da']) {
            $errors[] = 'Đã chọn ' . count($students) . ' học sinh, vượt sĩ số tối đa ' . (int)$old['si_so_toi_da'] . '.';
        }

        if (!$errors) {
            try {
                $ma = tx(function () use ($old, $students, $u) {
                    $ma = $old['ma'] !== '' ? $old['ma'] : next_code('lop_hoc', 'L-', 3);
                    q('INSERT INTO lop_hoc (ma, ten, khoa_hoc_id, giao_vien_id, si_so_toi_thieu, si_so_toi_da, ngay_bat_dau, ngay_ket_thuc, created_by)
                       VALUES (?,?,?,?,?,?,?,?,?)', [$ma, $old['ten'], $old['khoa_hoc_id'], $old['giao_vien_id'],
                        (int)$old['si_so_toi_thieu'], (int)$old['si_so_toi_da'], $old['ngay_bat_dau'] ?: null, $old['ngay_ket_thuc'] ?: null, $u['id']]);
                    $lopId = (int)db()->lastInsertId();
                    $date = max(date('Y-m-d'), $old['ngay_bat_dau'] ?: date('Y-m-d'));
                    foreach ($students as $hs) enroll($hs, $lopId, $date, (int)$u['id']);
                    return $ma;
                });
                write_log('Mở lớp', $ma, $old['ten'] . ' · ' . count($students) . ' học sinh');
                flash('ok', "Đã mở lớp $ma – {$old['ten']} với " . count($students) . ' học sinh.'
                    . ($old['giao_vien_id'] ? ' Giáo viên phụ trách sẽ lập lịch cho lớp.' : ' Lớp chưa có giáo viên phụ trách.'));
                redirect('admin/lop.php');
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                $errors['ma'] = 'Mã lớp đã tồn tại.';
            }
        }
    }

    /* ---------- Sửa lớp / phân công giáo viên ---------- */
    elseif ($action === 'update' && $id) {
        $form = 'edit';
        $cur = q_one('SELECT * FROM lop_hoc WHERE id = ?', [$id]);
        if (!$cur) { flash('err', 'Không tìm thấy lớp.'); redirect('admin/lop.php'); }
        $old = ['id' => $id, 'khoa_hoc_id' => $cur['khoa_hoc_id']] + read_class_form($errors);
        if (!in_array($cur['trang_thai'], ['cho_lich', 'dang_hoc'], true)) $errors[] = 'Lớp đã kết thúc hoặc đã hủy, không sửa được.';
        $size = class_size($id);
        if (!isset($errors['si_so_toi_da']) && (int)$old['si_so_toi_da'] < $size) $errors['si_so_toi_da'] = "Lớp đang có $size học sinh, sĩ số tối đa không được nhỏ hơn.";

        $newGv = $old['giao_vien_id'];
        $oldGv = $cur['giao_vien_id'] ? (int)$cur['giao_vien_id'] : null;
        $moving = [];
        if (!$errors && $newGv !== $oldGv) {
            // Buổi sắp tới do giáo viên cũ dạy sẽ chuyển sang giáo viên mới (buổi đang có người dạy thay giữ nguyên).
            $moving = q_all("SELECT id, ngay, gio_bat_dau, gio_ket_thuc FROM buoi_hoc
                             WHERE lop_hoc_id = ? AND ngay >= CURDATE() AND trang_thai = 'da_len_lich' AND giao_vien_id <=> ?", [$id, $oldGv]);
            if (!$newGv && $moving) {
                $errors['giao_vien_id'] = 'Lớp còn ' . count($moving) . ' buổi sắp tới, cần có giáo viên phụ trách.';
            } elseif ($newGv) {
                if (q_val("SELECT trang_thai FROM giao_vien WHERE id = ?", [$newGv]) !== 'dang_day') {
                    $errors['giao_vien_id'] = 'Giáo viên không ở trạng thái đang dạy.';
                } else {
                    foreach ($moving as $b) {
                        if ($c = teacher_busy($newGv, $b['ngay'], $b['gio_bat_dau'], $b['gio_ket_thuc'], (int)$b['id'])) {
                            $errors['giao_vien_id'] = 'Giáo viên mới bận buổi ' . session_text($b) . " (đang dạy lớp {$c['ma']}).";
                            break;
                        }
                    }
                }
            }
        }

        if (!$errors) {
            try {
                tx(function () use ($old, $id, $cur, $newGv, $moving) {
                    q('UPDATE lop_hoc SET ma = ?, ten = ?, giao_vien_id = ?, si_so_toi_thieu = ?, si_so_toi_da = ?, ngay_bat_dau = ?, ngay_ket_thuc = ? WHERE id = ?',
                        [$old['ma'] !== '' ? $old['ma'] : $cur['ma'], $old['ten'], $newGv, (int)$old['si_so_toi_thieu'], (int)$old['si_so_toi_da'],
                         $old['ngay_bat_dau'] ?: null, $old['ngay_ket_thuc'] ?: null, $id]);
                    foreach ($moving as $b) q('UPDATE buoi_hoc SET giao_vien_id = ? WHERE id = ?', [$newGv, $b['id']]);
                    refresh_class_status($id);
                });
                $detail = $newGv !== ($cur['giao_vien_id'] ? (int)$cur['giao_vien_id'] : null)
                    ? 'Phân công: ' . (q_val('SELECT ho_ten FROM giao_vien WHERE id = ?', [$newGv]) ?? 'bỏ trống') . ' · ' . count($moving) . ' buổi chuyển theo'
                    : null;
                write_log($detail ? 'Phân công giáo viên' : 'Sửa lớp', $cur['ma'], $detail);
                flash('ok', "Đã cập nhật lớp {$cur['ma']}." . ($moving && $newGv ? ' ' . count($moving) . ' buổi sắp tới đã chuyển sang giáo viên mới.' : ''));
                redirect('admin/lop.php?xem=' . $id);
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                $errors['ma'] = 'Mã lớp đã tồn tại.';
            }
        }
    }

    /* ---------- Hủy lớp ---------- */
    elseif ($action === 'cancel' && $id) {
        $form = 'huy';
        $cur = q_one('SELECT * FROM lop_hoc WHERE id = ?', [$id]);
        $reason = post_str('ly_do', 255);
        $old = ['id' => $id, 'ly_do' => $reason];
        if (!$cur || !in_array($cur['trang_thai'], ['cho_lich', 'dang_hoc'], true)) $errors[] = 'Lớp không ở trạng thái có thể hủy.';
        if ($reason === '') $errors['ly_do'] = 'Nhập lý do hủy lớp.';
        if (!$errors) {
            $n = tx(function () use ($id, $reason) {
                // Hủy cả các lớp phụ đạo đang mở của lớp này
                $ids = array_merge([$id], array_map('intval', array_column(
                    q_all("SELECT id FROM lop_hoc WHERE lop_chinh_id = ? AND trang_thai IN ('cho_lich','dang_hoc')", [$id]), 'id')));
                $in = implode(',', $ids);   // chỉ là số nguyên
                q("UPDATE lop_hoc SET trang_thai = 'da_huy', ly_do_huy = ? WHERE id IN ($in)", [$reason]);
                $n = q("UPDATE dang_ky SET trang_thai = 'da_huy', ngay_ket_thuc = GREATEST(ngay_hieu_luc, CURDATE())
                        WHERE lop_hoc_id IN ($in) AND trang_thai = 'hieu_luc'")->rowCount();
                q("UPDATE buoi_hoc SET trang_thai = 'da_huy', ly_do_doi = 'Hủy lớp' WHERE lop_hoc_id IN ($in) AND ngay >= CURDATE() AND trang_thai = 'da_len_lich'");
                return $n;
            });
            write_log('Hủy lớp', $cur['ma'], $reason);
            flash('ok', "Đã hủy lớp {$cur['ma']}. $n đăng ký đã kết thúc, các buổi sắp tới đã hủy; lịch sử được giữ lại.");
            redirect('admin/lop.php');
        }
    }

    /* ---------- Kết thúc lớp ---------- */
    elseif ($action === 'finish' && $id) {
        $cur = q_one('SELECT * FROM lop_hoc WHERE id = ?', [$id]);
        $problems = [];
        if (!$cur || $cur['trang_thai'] !== 'dang_hoc') $problems[] = 'Chỉ kết thúc được lớp đang học.';
        else {
            $future = q_val("SELECT COUNT(*) FROM buoi_hoc WHERE lop_hoc_id = ? AND ngay >= CURDATE() AND trang_thai = 'da_len_lich'", [$id]);
            $open = q_val("SELECT COUNT(*) FROM buoi_hoc WHERE lop_hoc_id = ? AND ngay < CURDATE() AND trang_thai <> 'da_huy' AND diem_danh_chot = 0", [$id]);
            $draft = q_val("SELECT COUNT(*) FROM dot_kiem_tra WHERE lop_hoc_id = ? AND trang_thai = 'nhap'", [$id]);
            if ($future) $problems[] = "còn $future buổi chưa diễn ra";
            if ($open) $problems[] = "$open buổi đã qua chưa chốt điểm danh";
            if ($draft) $problems[] = "$draft đợt kiểm tra chưa công bố điểm";
        }
        if ($problems) {
            flash('err', "Chưa thể kết thúc lớp: " . implode('; ', $problems) . '. Giáo viên cần hoàn thiện dữ liệu trước.');
        } else {
            tx(function () use ($id) {
                q("UPDATE lop_hoc SET trang_thai = 'ket_thuc', ngay_ket_thuc = COALESCE(ngay_ket_thuc, CURDATE()) WHERE id = ?", [$id]);
                q("UPDATE dang_ky SET trang_thai = 'ket_thuc', ngay_ket_thuc = GREATEST(ngay_hieu_luc, CURDATE()) WHERE lop_hoc_id = ? AND trang_thai = 'hieu_luc'", [$id]);
            });
            write_log('Kết thúc lớp', $cur['ma']);
            flash('ok', "Lớp {$cur['ma']} đã kết thúc. Dữ liệu được giữ để tra cứu.");
        }
        redirect('admin/lop.php?xem=' . $id);
    }

    /* ---------- Cho một học sinh ngừng học ở lớp ---------- */
    elseif ($action === 'drop' && ($dk = post_int('dk'))) {
        $lopId = post_int('lop');
        try {
            $row = end_enrollment($dk, 'ngung_hoc', date('Y-m-d'));
            write_log('Ngừng học', $row['ma_lop'], $row['ma_hs'] . ' – ' . $row['ho_ten']);
            flash('ok', "{$row['ho_ten']} đã ngừng học ở lớp {$row['ma_lop']}.");
        } catch (DomainException $e) {
            flash('err', $e->getMessage());
        }
        redirect('admin/lop.php?xem=' . $lopId);
    }
}

/* ---------- Dữ liệu cho form ---------- */
if (!is_post() && $form === 'edit' && ($id = get_int('id'))) {
    $old = q_one('SELECT * FROM lop_hoc WHERE id = ?', [$id]) ?? [];
    if (!$old) { flash('err', 'Không tìm thấy lớp.'); redirect('admin/lop.php'); }
}
if (!is_post() && $form === 'huy' && ($id = get_int('id'))) $old = ['id' => $id];

$v = fn($k, $d = '') => $old[$k] ?? $d;
$err = fn($k) => $errors[$k] ?? null;
$back = e(url('admin/lop.php'));
$generalErrors = errors_html(array_filter($errors, 'is_int', ARRAY_FILTER_USE_KEY));

render_header('Lớp học', 'admin/lop.php');
echo page_head('Lớp học', 'Mở lớp, phân công giáo viên phụ trách, hủy lớp. Giáo viên sẽ tự lập lịch cho lớp mình.');

/* ================= FORM MỞ LỚP / SỬA ================= */
if ($form === 'new' || $form === 'edit') {
    $isEdit = $form === 'edit';
    $courses = $isEdit
        ? q_all('SELECT id, CONCAT(ma, " · ", ten) t FROM khoa_hoc WHERE id = ?', [$v('khoa_hoc_id')])
        : q_all("SELECT id, CONCAT(ma, ' · ', ten, COALESCE(CONCAT(' (', trinh_do, ')'), '')) t FROM khoa_hoc WHERE trang_thai = 'dang_mo' ORDER BY ma");
    $h = $generalErrors . '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="' . ($isEdit ? 'update' : 'create') . '"><input type="hidden" name="id" value="' . e($v('id')) . '">'
        . select_field('khoa_hoc_id', 'Khóa học', array_column($courses, 't', 'id'), $v('khoa_hoc_id'),
            ['placeholder' => $isEdit ? null : '— Chọn khóa học —', 'err' => $err('khoa_hoc_id'), 'attrs' => $isEdit ? ' disabled' : ''])
        . input_field('ten', 'Tên lớp', $v('ten'), ['required' => true, 'err' => $err('ten'), 'attrs' => ' maxlength="120"', 'hint' => 'vd: IELTS 5.5 – A3'])
        . input_field('ma', 'Mã lớp', $v('ma'), ['err' => $err('ma'), 'hint' => $isEdit ? '' : 'Để trống để hệ thống tự cấp mã.'])
        . select_field('giao_vien_id', 'Giáo viên phụ trách', teacher_options($v('giao_vien_id') ? (int)$v('giao_vien_id') : null), $v('giao_vien_id'),
            ['placeholder' => '— Chưa phân công —', 'err' => $err('giao_vien_id')])
        . input_field('si_so_toi_thieu', 'Sĩ số tối thiểu', $v('si_so_toi_thieu', '8'), ['type' => 'number', 'required' => true, 'err' => $err('si_so_toi_thieu'), 'attrs' => ' min="1"'])
        . input_field('si_so_toi_da', 'Sĩ số tối đa', $v('si_so_toi_da', '15'), ['type' => 'number', 'required' => true, 'err' => $err('si_so_toi_da'), 'attrs' => ' min="1"'])
        . input_field('ngay_bat_dau', 'Ngày bắt đầu (dự kiến)', $v('ngay_bat_dau'), ['type' => 'date', 'err' => $err('ngay_bat_dau')])
        . input_field('ngay_ket_thuc', 'Ngày kết thúc (dự kiến)', $v('ngay_ket_thuc'), ['type' => 'date', 'err' => $err('ngay_ket_thuc')]);

    if (!$isEdit) {
        // Danh sách học sinh ban đầu
        $hsList = q_all("SELECT h.id, h.ma, h.ho_ten, h.ngay_sinh,
                                (SELECT GROUP_CONCAT(l.ma ORDER BY l.ma SEPARATOR ', ') FROM dang_ky d JOIN lop_hoc l ON l.id = d.lop_hoc_id
                                 WHERE d.hoc_sinh_id = h.id AND d.trang_thai = 'hieu_luc') lop
                         FROM hoc_sinh h WHERE h.trang_thai = 'dang_hoc' ORDER BY h.ho_ten");
        $picked = array_flip($old['hoc_sinh'] ?? []);
        $h .= '<div class="full"><label for="hs_filter">Danh sách học sinh của lớp <span class="note" style="font-weight:400">· đã chọn <b data-count>'
            . count($picked) . '</b></span></label>'
            . '<input id="hs_filter" type="search" placeholder="Lọc theo mã hoặc tên..." style="margin-bottom:8px">'
            . '<div class="tw" style="max-height:300px;overflow-y:auto;border:1px solid var(--line);border-radius:6px"><table><thead><tr><th></th><th>Mã</th><th>Họ tên</th><th>Ngày sinh</th><th>Đang học lớp</th></tr></thead><tbody>';
        foreach ($hsList as $s) {
            $h .= '<tr data-q="' . e(mb_strtolower($s['ma'] . ' ' . $s['ho_ten'])) . '"><td><input type="checkbox" name="hoc_sinh[]" value="' . e($s['id']) . '"'
                . (isset($picked[$s['id']]) ? ' checked' : '') . ' aria-label="Chọn ' . e($s['ho_ten']) . '" style="width:auto"></td>'
                . '<td>' . e($s['ma']) . '</td><td>' . e($s['ho_ten']) . '</td><td>' . e(fmt_date($s['ngay_sinh'])) . '</td><td>' . e($s['lop'] ?? '—') . '</td></tr>';
        }
        $h .= '</tbody></table></div><small class="note">Có thể bỏ trống và thêm từng học sinh sau ở trang Xếp lớp.</small></div>';
    }
    $h .= '<div class="full"><button class="btn" type="submit">' . ($isEdit ? 'Lưu thay đổi' : 'Lưu lớp') . '</button> <a class="btn ghost" href="' . $back . '">Hủy</a> '
        . '<span class="note">Lớp chuyển sang “Đang học” khi đủ sĩ số tối thiểu và giáo viên đã lập lịch.</span></div></form>';
    echo panel($isEdit ? 'Sửa lớp ' . $v('ma') : 'Mở lớp mới', $h);
}

/* ================= FORM HỦY LỚP ================= */
if ($form === 'huy' && ($lop = q_one('SELECT * FROM lop_hoc WHERE id = ?', [$v('id')]))) {
    $phuDao = q_val("SELECT COUNT(*) FROM lop_hoc WHERE lop_chinh_id = ? AND trang_thai IN ('cho_lich','dang_hoc')", [$lop['id']]);
    echo panel("Hủy lớp {$lop['ma']} – {$lop['ten']}", $generalErrors
        . '<p>Lớp đang có <b>' . class_size((int)$lop['id']) . '</b> học sinh. Khi hủy: các đăng ký kết thúc, các buổi sắp tới bị hủy'
        . ($phuDao ? ", $phuDao lớp phụ đạo đi kèm cũng bị hủy" : '') . '. Điểm danh và điểm đã có vẫn được giữ.</p>'
        . '<form method="post" class="form" style="grid-template-columns:1fr" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="' . e($lop['id']) . '">'
        . input_field('ly_do', 'Lý do hủy', $v('ly_do'), ['required' => true, 'err' => $err('ly_do'), 'hint' => 'vd: Không đủ sĩ số tối thiểu'])
        . '<div><button class="btn" type="submit" style="background:var(--red)">Xác nhận hủy lớp</button> <a class="btn ghost" href="' . $back . '">Quay lại</a></div></form>');
}

/* ================= XEM DANH SÁCH LỚP ================= */
if ($xem = get_int('xem')) {
    $lop = q_one("SELECT l.*, k.ten ten_khoa, g.ho_ten ten_gv, c.ma ma_chinh FROM lop_hoc l JOIN khoa_hoc k ON k.id = l.khoa_hoc_id
                  LEFT JOIN giao_vien g ON g.id = l.giao_vien_id LEFT JOIN lop_hoc c ON c.id = l.lop_chinh_id WHERE l.id = ?", [$xem]);
    if ($lop) {
        $active = q_all("SELECT d.id, d.ngay_hieu_luc, h.ma, h.ho_ten, h.dien_thoai, h.ngay_sinh FROM dang_ky d JOIN hoc_sinh h ON h.id = d.hoc_sinh_id
                         WHERE d.lop_hoc_id = ? AND d.trang_thai = 'hieu_luc' ORDER BY h.ho_ten", [$xem]);
        $history = q_all("SELECT d.*, h.ma, h.ho_ten FROM dang_ky d JOIN hoc_sinh h ON h.id = d.hoc_sinh_id
                          WHERE d.lop_hoc_id = ? AND d.trang_thai <> 'hieu_luc' ORDER BY d.ngay_ket_thuc DESC", [$xem]);
        $sess = q_one("SELECT SUM(trang_thai = 'hoan_tat') xong, SUM(trang_thai <> 'da_huy') tong FROM buoi_hoc WHERE lop_hoc_id = ?", [$xem]);
        $open = in_array($lop['trang_thai'], ['cho_lich', 'dang_hoc'], true);

        $tools = '<div class="tools">';
        if ($open) {
            $tools .= '<a class="btn" href="' . e(url('admin/xeplop.php?lop=' . $xem)) . '">Thêm học sinh</a>'
                . '<a class="btn ghost" href="?form=edit&id=' . $xem . '">Sửa / phân công</a>';
            if ($lop['trang_thai'] === 'dang_hoc') {
                $tools .= action_button('finish', ['id' => $xem], 'Kết thúc lớp', 'btn ghost', "Kết thúc lớp {$lop['ma']}? Lớp sẽ không nhận học sinh mới.");
            }
            $tools .= '<a class="btn ghost" href="?form=huy&id=' . $xem . '">Hủy lớp</a>';
        }
        $tools .= '<span style="flex:1"></span><a class="btn ghost" href="' . $back . '">Đóng</a></div>';

        echo panel("Danh sách lớp {$lop['ma']} – {$lop['ten']}",
            $tools
            . '<p class="note">' . e($lop['ten_khoa']) . ($lop['ma_chinh'] ? ' · phụ đạo của ' . e($lop['ma_chinh']) : '')
            . ' · Giáo viên: ' . e($lop['ten_gv'] ?? 'chưa phân công')
            . ' · ' . e(fmt_date($lop['ngay_bat_dau'])) . ' – ' . e(fmt_date($lop['ngay_ket_thuc']))
            . ' · Buổi đã học: ' . (int)$sess['xong'] . '/' . (int)$sess['tong'] . ' · ' . status_tag('lop', $lop['trang_thai'])
            . ($lop['ly_do_huy'] ? ' · Lý do hủy: ' . e($lop['ly_do_huy']) : '') . '</p>'
            . '<p class="note">Ngày lập danh sách: ' . date('d/m/Y') . ' · Sĩ số ' . count($active) . '/' . (int)$lop['si_so_toi_da']
            . ' (tối thiểu ' . (int)$lop['si_so_toi_thieu'] . ')</p>'
            . table(['#', 'Mã', 'Họ tên', 'Ngày sinh', 'Điện thoại', 'Vào lớp từ', ''], array_map(function ($r, $i) use ($xem, $open) {
                return [$i + 1, e($r['ma']), e($r['ho_ten']), e(fmt_date($r['ngay_sinh'])), e(fmt_phone($r['dien_thoai'])), e(fmt_date($r['ngay_hieu_luc'])),
                    $open ? '<a class="btn sm ghost" href="' . e(url('admin/xeplop.php?dk=' . $r['id'])) . '">Chuyển lớp</a> '
                        . action_button('drop', ['dk' => $r['id'], 'lop' => $xem], 'Ngừng học', 'btn sm ghost', "Cho {$r['ho_ten']} ngừng học ở lớp này? Lịch sử điểm danh và điểm được giữ.") : ''];
            }, $active, array_keys($active)), 'Lớp chưa có học sinh.')
            . ($history ? '<h3 style="margin:18px 0 10px;font-size:15px">Lịch sử đăng ký đã kết thúc</h3>'
                . table(['Mã', 'Họ tên', 'Từ ngày', 'Đến ngày', 'Trạng thái'], array_map(fn($r) => [
                    e($r['ma']), e($r['ho_ten']), e(fmt_date($r['ngay_hieu_luc'])), e(fmt_date($r['ngay_ket_thuc'])), status_tag('dk', $r['trang_thai']),
                ], $history)) : ''));
    }
}

/* ================= DANH SÁCH LỚP ================= */
$where = ['1=1']; $params = [];
if ($q = get_str('q_lop')) { $where[] = '(l.ma LIKE ? OR l.ten LIKE ? OR g.ho_ten LIKE ?)'; array_push($params, like($q), like($q), like($q)); }
if (($tt = get_str('tt_lop')) && in_labels('lop', $tt)) { $where[] = 'l.trang_thai = ?'; $params[] = $tt; }
$from = 'FROM lop_hoc l JOIN khoa_hoc k ON k.id = l.khoa_hoc_id LEFT JOIN giao_vien g ON g.id = l.giao_vien_id WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) $from", $params);
[$off, $pager] = paginate($total, 'p_lop');
$rows = q_all("SELECT l.*, k.ten ten_khoa, g.ho_ten ten_gv,
                      (SELECT COUNT(*) FROM dang_ky d WHERE d.lop_hoc_id = l.id AND d.trang_thai = 'hieu_luc') si_so
               $from ORDER BY FIELD(l.trang_thai, 'cho_lich', 'dang_hoc', 'ket_thuc', 'da_huy'), l.ma DESC
               LIMIT " . PER_PAGE . " OFFSET $off", $params);

echo panel('Danh sách lớp',
    filter_bar('lop', LABELS['lop'], 'Mã lớp, tên lớp, giáo viên...', 'Thêm lớp', '?form=new')
    . table(['Mã lớp', 'Tên lớp', 'Khóa học', 'Giáo viên', 'Sĩ số', 'Bắt đầu', 'Trạng thái', 'Thao tác'], array_map(function ($r) {
        $open = in_array($r['trang_thai'], ['cho_lich', 'dang_hoc'], true);
        $status = status_tag('lop', $r['trang_thai']);
        if ($open && $r['loai'] === 'chinh_khoa' && $r['si_so'] < $r['si_so_toi_thieu']) $status .= ' ' . tag('Chưa đủ sĩ số', 'r');
        return [
            e($r['ma']), e($r['ten']) . ($r['loai'] === 'phu_dao' ? ' ' . tag('Phụ đạo') : ''), e($r['ten_khoa']),
            $r['ten_gv'] ? e($r['ten_gv']) : tag('Chưa phân công', 'y'),
            e($r['si_so'] . '/' . $r['si_so_toi_da']), e(fmt_date($r['ngay_bat_dau'])), $status,
            '<a class="btn sm ghost" href="?xem=' . $r['id'] . '">Danh sách lớp</a>'
            . ($open ? ' <a class="btn sm ghost" href="?form=edit&id=' . $r['id'] . '">Sửa</a>' : ''),
        ];
    }, $rows), 'Không có lớp phù hợp.') . $pager);
?>
<script>
// Lọc danh sách học sinh khi mở lớp và đếm số đã chọn
const f = document.getElementById('hs_filter');
if (f) {
  const rows = f.parentElement.querySelectorAll('tbody tr');
  f.addEventListener('input', () => { const q = f.value.trim().toLowerCase(); rows.forEach(r => r.hidden = q && !r.dataset.q.includes(q)); });
  const cnt = f.parentElement.querySelector('[data-count]');
  f.parentElement.addEventListener('change', () => cnt.textContent = f.parentElement.querySelectorAll('input[type=checkbox]:checked').length);
}
</script>
<?php
render_footer();
