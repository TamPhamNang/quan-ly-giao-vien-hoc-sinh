<?php
// Khóa học & phòng học – danh mục dùng chung khi mở lớp và xếp lịch.
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('admin');

$errors = [];
$form = get_str('form');          // 'kh' | 'ph'
$old = [];

if (is_post()) {
    csrf_check();
    $action = post_str('action');

    /* ---------- Khóa học ---------- */
    if ($action === 'save_kh') {
        $form = 'kh';
        $id = post_int('id');
        $old = [
            'id' => $id,
            'ma' => strtoupper(post_str('ma', 20)),
            'ten' => post_str('ten', 120),
            'trinh_do' => post_str('trinh_do', 50),
            'so_buoi' => post_str('so_buoi', 5),
            'hoc_phi' => post_str('hoc_phi', 15),
            'mo_ta' => post_str('mo_ta', 2000),
            'trang_thai' => post_str('trang_thai', 20) ?: 'dang_mo',
        ];
        $cur = $id ? q_one('SELECT * FROM khoa_hoc WHERE id = ?', [$id]) : null;
        if ($id && !$cur) $errors[] = 'Không tìm thấy khóa học.';
        if ($old['ma'] !== '' && !preg_match('/^[A-Z0-9][A-Z0-9\-]{1,19}$/', $old['ma'])) $errors['ma'] = 'Mã chỉ gồm chữ không dấu, số và dấu gạch.';
        if ($old['ten'] === '') $errors['ten'] = 'Tên khóa học không được để trống.';
        if (!preg_match('/^\d{1,4}$/', $old['so_buoi']) || (int)$old['so_buoi'] < 1) $errors['so_buoi'] = 'Số buổi phải là số nguyên dương.';
        $fee = preg_replace('/[.,\s]/', '', $old['hoc_phi']);
        if (!preg_match('/^\d{1,12}$/', $fee)) $errors['hoc_phi'] = 'Học phí là số tiền (đồng), không âm.';
        if (!in_labels('khoa', $old['trang_thai'])) $errors[] = 'Trạng thái không hợp lệ.';

        if (!$errors) {
            $ma = $old['ma'] !== '' ? $old['ma'] : ($cur['ma'] ?? next_code('khoa_hoc', 'KH-', 2));
            $vals = [$ma, $old['ten'], $old['trinh_do'] ?: null, (int)$old['so_buoi'], $fee, $old['mo_ta'] ?: null, $old['trang_thai']];
            try {
                if ($cur) {
                    q('UPDATE khoa_hoc SET ma=?, ten=?, trinh_do=?, so_buoi=?, hoc_phi=?, mo_ta=?, trang_thai=? WHERE id=?', [...$vals, $id]);
                    write_log('Sửa khóa học', $ma);
                } else {
                    q('INSERT INTO khoa_hoc (ma, ten, trinh_do, so_buoi, hoc_phi, mo_ta, trang_thai) VALUES (?,?,?,?,?,?,?)', $vals);
                    write_log('Thêm khóa học', $ma, $old['ten']);
                }
                flash('ok', "Đã lưu khóa học $ma – {$old['ten']}.");
                redirect('admin/khoahoc.php');
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                $errors['ma'] = "Mã $ma đã tồn tại.";
            }
        }
    }

    if ($action === 'del_kh' && ($id = post_int('id'))) {
        $kh = q_one('SELECT ma FROM khoa_hoc WHERE id = ?', [$id]);
        try {
            q('DELETE FROM khoa_hoc WHERE id = ?', [$id]);
            write_log('Xóa khóa học', $kh['ma'] ?? (string)$id);
            flash('ok', 'Đã xóa khóa học ' . ($kh['ma'] ?? '') . '.');
        } catch (PDOException $e) {
            if (!is_fk_blocked($e)) throw $e;
            flash('err', 'Khóa học đã có lớp nên không xóa được. Hãy chuyển sang "Tạm ngưng" để không mở lớp mới.');
        }
        redirect('admin/khoahoc.php' . qs(['form' => null, 'id' => null]));
    }

    /* ---------- Phòng học ---------- */
    if ($action === 'save_ph') {
        $form = 'ph';
        $id = post_int('id');
        $old = [
            'id' => $id,
            'ten' => post_str('ten', 30),
            'suc_chua' => post_str('suc_chua', 4),
            'trang_thai' => post_str('trang_thai', 20) ?: 'san_sang',
        ];
        $cur = $id ? q_one('SELECT * FROM phong_hoc WHERE id = ?', [$id]) : null;
        if ($id && !$cur) $errors[] = 'Không tìm thấy phòng.';
        if ($old['ten'] === '') $errors['ten'] = 'Tên phòng không được để trống.';
        if (!preg_match('/^\d{1,4}$/', $old['suc_chua']) || (int)$old['suc_chua'] < 1) $errors['suc_chua'] = 'Sức chứa phải là số nguyên dương.';
        if (!in_labels('phong', $old['trang_thai'])) $errors[] = 'Trạng thái không hợp lệ.';

        if ($cur && !$errors) {
            // Buổi học sắp tới đang dùng phòng này
            $future = q_one("SELECT COUNT(*) n, MAX(l.si_so_toi_da) max_si_so FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                             WHERE b.phong_hoc_id = ? AND b.ngay >= CURDATE() AND b.trang_thai = 'da_len_lich'", [$id]);
            if ($old['trang_thai'] === 'bao_tri' && $cur['trang_thai'] !== 'bao_tri' && $future['n']) {
                $errors[] = "Phòng còn {$future['n']} buổi học sắp tới. Hãy đổi phòng cho các buổi đó trước khi chuyển sang Bảo trì.";
            }
            if ($future['n'] && (int)$old['suc_chua'] < (int)$future['max_si_so']) {
                $errors['suc_chua'] = "Phòng đang được xếp cho lớp có sĩ số tối đa {$future['max_si_so']}, không thể giảm sức chứa xuống thấp hơn.";
            }
        }

        if (!$errors) {
            try {
                if ($cur) {
                    q('UPDATE phong_hoc SET ten=?, suc_chua=?, trang_thai=? WHERE id=?', [$old['ten'], (int)$old['suc_chua'], $old['trang_thai'], $id]);
                    write_log('Sửa phòng học', $old['ten']);
                } else {
                    q('INSERT INTO phong_hoc (ten, suc_chua, trang_thai) VALUES (?,?,?)', [$old['ten'], (int)$old['suc_chua'], $old['trang_thai']]);
                    write_log('Thêm phòng học', $old['ten']);
                }
                flash('ok', "Đã lưu phòng {$old['ten']}.");
                redirect('admin/khoahoc.php');
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                $errors['ten'] = "Phòng {$old['ten']} đã tồn tại.";
            }
        }
    }

    if ($action === 'del_ph' && ($id = post_int('id'))) {
        $ph = q_one('SELECT ten FROM phong_hoc WHERE id = ?', [$id]);
        try {
            q('DELETE FROM phong_hoc WHERE id = ?', [$id]);
            write_log('Xóa phòng học', $ph['ten'] ?? (string)$id);
            flash('ok', 'Đã xóa phòng ' . ($ph['ten'] ?? '') . '.');
        } catch (PDOException $e) {
            if (!is_fk_blocked($e)) throw $e;
            flash('err', 'Phòng đã có lịch học nên không xóa được. Hãy chuyển sang "Bảo trì" nếu không dùng nữa.');
        }
        redirect('admin/khoahoc.php' . qs(['form' => null, 'id' => null]));
    }
}

if (!is_post() && ($id = get_int('id'))) {
    if ($form === 'kh') $old = q_one('SELECT * FROM khoa_hoc WHERE id = ?', [$id]) ?? [];
    if ($form === 'ph') $old = q_one('SELECT * FROM phong_hoc WHERE id = ?', [$id]) ?? [];
    if (!$old) { flash('err', 'Không tìm thấy dữ liệu.'); redirect('admin/khoahoc.php'); }
}

/* ---------- Danh sách ---------- */
$where = ['1=1']; $params = [];
if ($q = get_str('q_kh')) { $where[] = '(k.ma LIKE ? OR k.ten LIKE ? OR k.trinh_do LIKE ?)'; array_push($params, like($q), like($q), like($q)); }
if (($tt = get_str('tt_kh')) && in_labels('khoa', $tt)) { $where[] = 'k.trang_thai = ?'; $params[] = $tt; }
$khRows = q_all("SELECT k.*, (SELECT COUNT(*) FROM lop_hoc l WHERE l.khoa_hoc_id = k.id AND l.trang_thai IN ('cho_lich','dang_hoc')) so_lop
                 FROM khoa_hoc k WHERE " . implode(' AND ', $where) . ' ORDER BY k.ma', $params);

$where = ['1=1']; $params = [];
if ($q = get_str('q_ph')) { $where[] = 'p.ten LIKE ?'; $params[] = like($q); }
if (($tt = get_str('tt_ph')) && in_labels('phong', $tt)) { $where[] = 'p.trang_thai = ?'; $params[] = $tt; }
$phRows = q_all("SELECT p.*, (SELECT COUNT(*) FROM buoi_hoc b WHERE b.phong_hoc_id = p.id AND b.ngay >= CURDATE() AND b.trang_thai = 'da_len_lich') sap_toi
                 FROM phong_hoc p WHERE " . implode(' AND ', $where) . ' ORDER BY p.ten', $params);

$v = fn($k, $d = '') => $old[$k] ?? $d;
$err = fn($k) => $errors[$k] ?? null;
$back = e(url('admin/khoahoc.php') . qs(['form' => null, 'id' => null]));
$generalErrors = errors_html(array_filter($errors, 'is_int', ARRAY_FILTER_USE_KEY));

render_header('Khóa học & phòng học', 'admin/khoahoc.php');
echo page_head('Khóa học & phòng học', 'Danh mục dùng chung khi mở lớp và xếp lịch.');

if ($form === 'kh') {
    $isEdit = !empty($old['id']);
    echo panel($isEdit ? 'Sửa khóa học ' . $v('ma') : 'Thêm khóa học', $generalErrors
        . '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="save_kh"><input type="hidden" name="id" value="' . e($v('id')) . '">'
        . input_field('ma', 'Mã khóa học', $v('ma'), ['err' => $err('ma'), 'hint' => $isEdit ? '' : 'Để trống để hệ thống tự cấp mã.'])
        . input_field('ten', 'Tên khóa', $v('ten'), ['required' => true, 'err' => $err('ten')])
        . input_field('trinh_do', 'Trình độ', $v('trinh_do'), ['hint' => 'vd: 5.0 – 5.5, A2 – B1'])
        . input_field('so_buoi', 'Số buổi', $v('so_buoi'), ['type' => 'number', 'required' => true, 'err' => $err('so_buoi'), 'attrs' => ' min="1"'])
        . input_field('hoc_phi', 'Học phí (đồng)', $v('hoc_phi'), ['type' => 'number', 'required' => true, 'err' => $err('hoc_phi'), 'attrs' => ' min="0" step="1000"'])
        . select_field('trang_thai', 'Trạng thái', LABELS['khoa'], $v('trang_thai', 'dang_mo'))
        . input_field('mo_ta', 'Mô tả', $v('mo_ta'), ['type' => 'textarea', 'full' => true])
        . '<div class="full"><button class="btn" type="submit">Lưu khóa học</button> <a class="btn ghost" href="' . $back . '">Hủy</a>'
        . ' <span class="note">Khóa "Tạm ngưng" không mở được lớp mới; các lớp đang học không bị ảnh hưởng.</span></div></form>');
}

if ($form === 'ph') {
    $isEdit = !empty($old['id']);
    echo panel($isEdit ? 'Sửa phòng ' . $v('ten') : 'Thêm phòng', $generalErrors
        . '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="save_ph"><input type="hidden" name="id" value="' . e($v('id')) . '">'
        . input_field('ten', 'Tên phòng', $v('ten'), ['required' => true, 'err' => $err('ten'), 'hint' => 'vd: P.201'])
        . input_field('suc_chua', 'Sức chứa', $v('suc_chua'), ['type' => 'number', 'required' => true, 'err' => $err('suc_chua'), 'attrs' => ' min="1"'])
        . select_field('trang_thai', 'Trạng thái', LABELS['phong'], $v('trang_thai', 'san_sang'))
        . '<div class="full"><button class="btn" type="submit">Lưu phòng</button> <a class="btn ghost" href="' . $back . '">Hủy</a></div></form>');
}

$actions = fn($f, $r, $label) => '<a class="btn sm ghost" href="' . e(qs(['form' => $f, 'id' => $r['id']])) . '">Sửa</a> '
    . action_button("del_$f", ['id' => $r['id']], 'Xóa', 'btn sm ghost', "Xóa $label? Chỉ xóa được khi chưa được sử dụng.");

echo panel('Khóa học',
    filter_bar('kh', LABELS['khoa'], 'Mã, tên, trình độ...', 'Thêm khóa học', qs(['form' => 'kh', 'id' => null]))
    . table(['Mã', 'Tên khóa', 'Trình độ', 'Số buổi', 'Học phí', 'Lớp đang mở', 'Trạng thái', ''], array_map(fn($r) => [
        e($r['ma']), e($r['ten']), e($r['trinh_do'] ?? '—'), e($r['so_buoi']), e(number_format((float)$r['hoc_phi'], 0, ',', '.')),
        e($r['so_lop']), status_tag('khoa', $r['trang_thai']), $actions('kh', $r, 'khóa học ' . $r['ma']),
    ], $khRows), 'Không có khóa học phù hợp.'));

echo panel('Phòng học',
    filter_bar('ph', LABELS['phong'], 'Tên phòng...', 'Thêm phòng', qs(['form' => 'ph', 'id' => null]))
    . table(['Phòng', 'Sức chứa', 'Buổi sắp tới', 'Trạng thái', ''], array_map(fn($r) => [
        e($r['ten']), e($r['suc_chua']), e($r['sap_toi']), status_tag('phong', $r['trang_thai']), $actions('ph', $r, 'phòng ' . $r['ten']),
    ], $phRows), 'Không có phòng phù hợp.'));

render_footer();
