<?php
// Hồ sơ học sinh & giáo viên (BM01, BM02). Không xóa hồ sơ – chỉ đổi trạng thái để giữ lịch sử.
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('admin');

$errors = [];
$dupes = [];                       // hồ sơ nghi trùng cần đối chiếu
$form = get_str('form');           // 'hs' | 'gv' | ''
$old = [];

/* ================= XỬ LÝ LƯU ================= */
if (is_post()) {
    csrf_check();
    $action = post_str('action');

    if ($action === 'save_hs') {
        $form = 'hs';
        $id = post_int('id');
        $old = [
            'id' => $id,
            'ma' => strtoupper(post_str('ma', 20)),
            'ho_ten' => preg_replace('/\s+/u', ' ', post_str('ho_ten', 100)),
            'ngay_sinh' => post_str('ngay_sinh', 10),
            'dien_thoai' => post_str('dien_thoai', 20),
            'email' => post_str('email', 120),
            'nguoi_lien_he' => post_str('nguoi_lien_he', 100),
            'sdt_lien_he' => post_str('sdt_lien_he', 20),
            'trang_thai' => post_str('trang_thai', 20) ?: 'dang_hoc',
            'ghi_chu' => post_str('ghi_chu', 255),
        ];
        $cur = $id ? q_one('SELECT * FROM hoc_sinh WHERE id = ?', [$id]) : null;
        if ($id && !$cur) $errors[] = 'Không tìm thấy hồ sơ cần sửa.';

        if ($old['ma'] !== '' && !preg_match('/^[A-Z0-9][A-Z0-9\-]{1,19}$/', $old['ma'])) $errors['ma'] = 'Mã chỉ gồm chữ không dấu, số và dấu gạch.';
        if ($old['ho_ten'] === '') $errors['ho_ten'] = 'Họ tên không được để trống.';
        if (!valid_date($old['ngay_sinh']) || $old['ngay_sinh'] > date('Y-m-d') || $old['ngay_sinh'] < '1900-01-01') $errors['ngay_sinh'] = 'Ngày sinh không hợp lệ.';
        $phone = normalize_phone($old['dien_thoai']);
        if (!$phone) $errors['dien_thoai'] = 'Số điện thoại phải có 10–11 chữ số, bắt đầu bằng 0.';
        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email không hợp lệ.';
        $phoneLh = $old['sdt_lien_he'] === '' ? null : normalize_phone($old['sdt_lien_he']);
        if ($old['sdt_lien_he'] !== '' && !$phoneLh) $errors['sdt_lien_he'] = 'Số liên hệ không hợp lệ.';
        if (!isset($errors['ngay_sinh']) && (new DateTime($old['ngay_sinh']))->diff(new DateTime())->y < 18
            && ($old['nguoi_lien_he'] === '' || !$phoneLh)) {
            $errors['nguoi_lien_he'] = 'Học sinh dưới 18 tuổi cần có người liên hệ và số liên hệ.';
        }
        if (!in_labels('hs', $old['trang_thai'])) $errors[] = 'Trạng thái không hợp lệ.';
        if ($cur && $old['trang_thai'] === 'ngung_hoc' && $cur['trang_thai'] !== 'ngung_hoc') {
            $n = q_val("SELECT COUNT(*) FROM dang_ky WHERE hoc_sinh_id = ? AND trang_thai = 'hieu_luc'", [$id]);
            if ($n) $errors[] = "Học sinh còn $n lớp đang hiệu lực. Hãy kết thúc đăng ký ở trang Xếp lớp trước khi chuyển sang Ngừng học.";
        }

        // Đối chiếu hồ sơ nghi trùng: cùng số điện thoại, hoặc cùng họ tên + ngày sinh.
        if (!$errors) {
            $dupes = q_all(
                'SELECT id, ma, ho_ten, ngay_sinh, dien_thoai, nguoi_lien_he FROM hoc_sinh
                 WHERE id <> ? AND (dien_thoai = ? OR sdt_lien_he = ? OR (ho_ten = ? AND ngay_sinh = ?)) LIMIT 10',
                [$id ?? 0, $phone, $phone, $old['ho_ten'], $old['ngay_sinh']]);
            // Chỉ hỏi khi tạo mới, hoặc khi sửa làm thay đổi tên/ngày sinh/điện thoại.
            $changed = !$cur || $cur['ho_ten'] !== $old['ho_ten'] || $cur['ngay_sinh'] !== $old['ngay_sinh'] || $cur['dien_thoai'] !== $phone;
            if (!$changed || !empty($_POST['xac_nhan_trung'])) $dupes = [];
        }

        if (!$errors && !$dupes) {
            $ma = $old['ma'] !== '' ? $old['ma'] : ($cur['ma'] ?? next_code('hoc_sinh', 'HS-', 4));
            $vals = [$ma, $old['ho_ten'], $old['ngay_sinh'], $phone, $old['email'] ?: null,
                     $old['nguoi_lien_he'] ?: null, $phoneLh, $old['trang_thai'], $old['ghi_chu'] ?: null];
            try {
                if ($cur) {
                    q('UPDATE hoc_sinh SET ma=?, ho_ten=?, ngay_sinh=?, dien_thoai=?, email=?, nguoi_lien_he=?, sdt_lien_he=?, trang_thai=?, ghi_chu=? WHERE id=?',
                        [...$vals, $id]);
                    // Giữ họ tên tài khoản liên kết đồng bộ với hồ sơ
                    q('UPDATE tai_khoan SET ho_ten = ? WHERE hoc_sinh_id = ?', [$old['ho_ten'], $id]);
                    write_log('Sửa hồ sơ học sinh', $ma);
                    flash('ok', "Đã cập nhật hồ sơ $ma.");
                } else {
                    q('INSERT INTO hoc_sinh (ma, ho_ten, ngay_sinh, dien_thoai, email, nguoi_lien_he, sdt_lien_he, trang_thai, ghi_chu) VALUES (?,?,?,?,?,?,?,?,?)', $vals);
                    write_log('Thêm hồ sơ học sinh', $ma, $old['ho_ten']);
                    flash('ok', "Đã thêm học sinh $ma – {$old['ho_ten']}.");
                }
                redirect('admin/hoso.php');
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                $errors['ma'] = "Mã $ma đã được dùng cho hồ sơ khác.";
            }
        }
    }

    if ($action === 'save_gv') {
        $form = 'gv';
        $id = post_int('id');
        $old = [
            'id' => $id,
            'ma' => strtoupper(post_str('ma', 20)),
            'ho_ten' => preg_replace('/\s+/u', ' ', post_str('ho_ten', 100)),
            'dien_thoai' => post_str('dien_thoai', 20),
            'email' => post_str('email', 120),
            'chuyen_mon' => post_str('chuyen_mon', 150),
            'trang_thai' => post_str('trang_thai', 20) ?: 'dang_day',
        ];
        $cur = $id ? q_one('SELECT * FROM giao_vien WHERE id = ?', [$id]) : null;
        if ($id && !$cur) $errors[] = 'Không tìm thấy hồ sơ cần sửa.';

        if ($old['ma'] !== '' && !preg_match('/^[A-Z0-9][A-Z0-9\-]{1,19}$/', $old['ma'])) $errors['ma'] = 'Mã chỉ gồm chữ không dấu, số và dấu gạch.';
        if ($old['ho_ten'] === '') $errors['ho_ten'] = 'Họ tên không được để trống.';
        $phone = normalize_phone($old['dien_thoai']);
        if (!$phone) $errors['dien_thoai'] = 'Số điện thoại phải có 10–11 chữ số, bắt đầu bằng 0.';
        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email không hợp lệ.';
        if (!in_labels('gv', $old['trang_thai'])) $errors[] = 'Trạng thái không hợp lệ.';
        if ($cur && $old['trang_thai'] !== 'dang_day' && $cur['trang_thai'] === 'dang_day') {
            $n = q_val("SELECT COUNT(*) FROM lop_hoc WHERE giao_vien_id = ? AND trang_thai IN ('cho_lich','dang_hoc')", [$id]);
            if ($n) $errors[] = "Giáo viên đang phụ trách $n lớp. Hãy phân công giáo viên khác ở trang Lớp học trước.";
        }
        if (!$errors) {
            $dupes = q_all('SELECT id, ma, ho_ten, dien_thoai, chuyen_mon FROM giao_vien WHERE id <> ? AND (dien_thoai = ? OR ho_ten = ?) LIMIT 10',
                [$id ?? 0, $phone, $old['ho_ten']]);
            $changed = !$cur || $cur['ho_ten'] !== $old['ho_ten'] || $cur['dien_thoai'] !== $phone;
            if (!$changed || !empty($_POST['xac_nhan_trung'])) $dupes = [];
        }

        if (!$errors && !$dupes) {
            $ma = $old['ma'] !== '' ? $old['ma'] : ($cur['ma'] ?? next_code('giao_vien', 'GV-', 3));
            $vals = [$ma, $old['ho_ten'], $phone, $old['email'] ?: null, $old['chuyen_mon'] ?: null, $old['trang_thai']];
            try {
                if ($cur) {
                    q('UPDATE giao_vien SET ma=?, ho_ten=?, dien_thoai=?, email=?, chuyen_mon=?, trang_thai=? WHERE id=?', [...$vals, $id]);
                    q('UPDATE tai_khoan SET ho_ten = ? WHERE giao_vien_id = ?', [$old['ho_ten'], $id]);
                    write_log('Sửa hồ sơ giáo viên', $ma);
                    flash('ok', "Đã cập nhật hồ sơ $ma.");
                } else {
                    q('INSERT INTO giao_vien (ma, ho_ten, dien_thoai, email, chuyen_mon, trang_thai) VALUES (?,?,?,?,?,?)', $vals);
                    write_log('Thêm hồ sơ giáo viên', $ma, $old['ho_ten']);
                    flash('ok', "Đã thêm giáo viên $ma – {$old['ho_ten']}.");
                }
                redirect('admin/hoso.php');
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                $errors['ma'] = "Mã $ma đã được dùng cho hồ sơ khác.";
            }
        }
    }
}

/* ================= MỞ FORM SỬA (GET) ================= */
if (!is_post() && ($id = get_int('id'))) {
    if ($form === 'hs') $old = q_one('SELECT * FROM hoc_sinh WHERE id = ?', [$id]) ?? [];
    if ($form === 'gv') $old = q_one('SELECT * FROM giao_vien WHERE id = ?', [$id]) ?? [];
    if (!$old) { flash('err', 'Không tìm thấy hồ sơ.'); redirect('admin/hoso.php'); }
}

/* ================= DANH SÁCH ================= */
function list_profiles(string $table, string $prefix, string $accCol): array
{
    $where = ['1=1'];
    $params = [];
    if ($q = get_str("q_$prefix")) {
        $where[] = '(p.ma LIKE ? OR p.ho_ten LIKE ? OR p.dien_thoai LIKE ?)';
        array_push($params, like($q), like($q), like(preg_replace('/\D/', '', $q) ?: $q));
    }
    if (($tt = get_str("tt_$prefix")) && in_labels($prefix, $tt)) {
        $where[] = 'p.trang_thai = ?';
        $params[] = $tt;
    }
    $w = implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) FROM `$table` p WHERE $w", $params);
    [$off, $pager] = paginate($total, "p_$prefix");
    $rows = q_all("SELECT p.*, t.ten_dang_nhap FROM `$table` p LEFT JOIN tai_khoan t ON t.$accCol = p.id
                   WHERE $w ORDER BY p.ma DESC LIMIT " . PER_PAGE . " OFFSET $off", $params);
    return [$rows, $pager];
}

[$hsRows, $hsPager] = list_profiles('hoc_sinh', 'hs', 'hoc_sinh_id');
[$gvRows, $gvPager] = list_profiles('giao_vien', 'gv', 'giao_vien_id');

$v = fn($k, $d = '') => $old[$k] ?? $d;
$err = fn($k) => $errors[$k] ?? null;
$back = e(url('admin/hoso.php') . qs(['form' => null, 'id' => null]));

/* ================= GIAO DIỆN ================= */
render_header('Hồ sơ học sinh & giáo viên', 'admin/hoso.php');
echo page_head('Hồ sơ học sinh & giáo viên', 'Mã duy nhất. Đối chiếu hồ sơ nghi trùng trước khi tạo mới. Hồ sơ không bị xóa, chỉ đổi trạng thái.');

$dupeBox = function (array $cols) use ($dupes): string {
    if (!$dupes) return '';
    $rows = array_map(fn($d) => array_map(fn($c) => e($c === 'ngay_sinh' ? fmt_date($d[$c]) : ($c === 'dien_thoai' ? fmt_phone($d[$c]) : $d[$c])), $cols), $dupes);
    return '<div class="full alert info"><b>Có ' . count($dupes) . ' hồ sơ nghi trùng.</b> Hãy đối chiếu trước khi lưu – không gộp hai người chỉ vì trùng tên hoặc dùng chung số điện thoại.'
        . table(array_map(fn($c) => ['ma' => 'Mã', 'ho_ten' => 'Họ tên', 'ngay_sinh' => 'Ngày sinh', 'dien_thoai' => 'Điện thoại', 'nguoi_lien_he' => 'Người liên hệ', 'chuyen_mon' => 'Chuyên môn'][$c], $cols), $rows)
        . '<label style="margin-top:10px;font-weight:500"><input type="checkbox" name="xac_nhan_trung" value="1" style="width:auto"> Tôi đã đối chiếu, đây là người khác – vẫn lưu hồ sơ</label></div>';
};

if ($form === 'hs') {
    $isEdit = !empty($old['id']);
    echo panel($isEdit ? 'Sửa hồ sơ học sinh ' . $v('ma') : 'Thêm học sinh',
        errors_html(array_filter($errors, 'is_int', ARRAY_FILTER_USE_KEY))
        . '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="save_hs"><input type="hidden" name="id" value="' . e($v('id')) . '">'
        . $dupeBox(['ma', 'ho_ten', 'ngay_sinh', 'dien_thoai', 'nguoi_lien_he'])
        . input_field('ma', 'Mã học sinh', $v('ma'), ['err' => $err('ma'), 'hint' => $isEdit ? '' : 'Để trống để hệ thống tự cấp mã.', 'attrs' => ' maxlength="20"'])
        . input_field('ho_ten', 'Họ tên', $v('ho_ten'), ['required' => true, 'err' => $err('ho_ten'), 'attrs' => ' maxlength="100"'])
        . input_field('ngay_sinh', 'Ngày sinh', $v('ngay_sinh'), ['type' => 'date', 'required' => true, 'err' => $err('ngay_sinh'), 'attrs' => ' max="' . date('Y-m-d') . '"'])
        . input_field('dien_thoai', 'Điện thoại', $v('dien_thoai'), ['type' => 'tel', 'required' => true, 'err' => $err('dien_thoai')])
        . input_field('email', 'Email', $v('email'), ['type' => 'email', 'err' => $err('email')])
        . select_field('trang_thai', 'Trạng thái', LABELS['hs'], $v('trang_thai', 'dang_hoc'))
        . input_field('nguoi_lien_he', 'Người liên hệ', $v('nguoi_lien_he'), ['err' => $err('nguoi_lien_he'), 'hint' => 'Bắt buộc với học sinh dưới 18 tuổi, vd "Mẹ – Nguyễn Thị A".'])
        . input_field('sdt_lien_he', 'Số liên hệ', $v('sdt_lien_he'), ['type' => 'tel', 'err' => $err('sdt_lien_he')])
        . input_field('ghi_chu', 'Ghi chú', $v('ghi_chu'), ['full' => true, 'attrs' => ' maxlength="255"'])
        . '<div class="full"><button class="btn" type="submit">Lưu hồ sơ</button> <a class="btn ghost" href="' . $back . '">Hủy</a></div>'
        . '</form>');
}

if ($form === 'gv') {
    $isEdit = !empty($old['id']);
    echo panel($isEdit ? 'Sửa hồ sơ giáo viên ' . $v('ma') : 'Thêm giáo viên',
        errors_html(array_filter($errors, 'is_int', ARRAY_FILTER_USE_KEY))
        . '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="save_gv"><input type="hidden" name="id" value="' . e($v('id')) . '">'
        . $dupeBox(['ma', 'ho_ten', 'dien_thoai', 'chuyen_mon'])
        . input_field('ma', 'Mã giáo viên', $v('ma'), ['err' => $err('ma'), 'hint' => $isEdit ? '' : 'Để trống để hệ thống tự cấp mã.', 'attrs' => ' maxlength="20"'])
        . input_field('ho_ten', 'Họ tên', $v('ho_ten'), ['required' => true, 'err' => $err('ho_ten'), 'attrs' => ' maxlength="100"'])
        . input_field('dien_thoai', 'Điện thoại', $v('dien_thoai'), ['type' => 'tel', 'required' => true, 'err' => $err('dien_thoai')])
        . input_field('email', 'Email', $v('email'), ['type' => 'email', 'err' => $err('email')])
        . input_field('chuyen_mon', 'Chuyên môn', $v('chuyen_mon'), ['hint' => 'vd: IELTS, Giao tiếp'])
        . select_field('trang_thai', 'Trạng thái', LABELS['gv'], $v('trang_thai', 'dang_day'))
        . '<div class="full"><button class="btn" type="submit">Lưu hồ sơ</button> <a class="btn ghost" href="' . $back . '">Hủy</a></div>'
        . '</form>');
}

$editLink = fn($f, $id) => '<a class="btn sm ghost" href="' . e(qs(['form' => $f, 'id' => $id])) . '">Sửa</a>';
$accCell = fn($r) => $r['ten_dang_nhap'] ? e($r['ten_dang_nhap']) : '<span class="note">Chưa có</span>';

echo panel('Học sinh',
    filter_bar('hs', LABELS['hs'], 'Mã, họ tên, điện thoại...', 'Thêm học sinh', qs(['form' => 'hs', 'id' => null]))
    . table(['Mã', 'Họ tên', 'Ngày sinh', 'Điện thoại', 'Người liên hệ', 'Tài khoản', 'Trạng thái', ''], array_map(fn($r) => [
        e($r['ma']), e($r['ho_ten']), e(fmt_date($r['ngay_sinh'])), e(fmt_phone($r['dien_thoai'])),
        $r['nguoi_lien_he'] ? e($r['nguoi_lien_he'] . ' – ' . fmt_phone($r['sdt_lien_he'])) : '—',
        $accCell($r), status_tag('hs', $r['trang_thai']), $editLink('hs', $r['id']),
    ], $hsRows), 'Không có học sinh phù hợp.') . $hsPager);

echo panel('Giáo viên',
    filter_bar('gv', LABELS['gv'], 'Mã, họ tên, điện thoại...', 'Thêm giáo viên', qs(['form' => 'gv', 'id' => null]))
    . table(['Mã', 'Họ tên', 'Điện thoại', 'Email', 'Chuyên môn', 'Tài khoản', 'Trạng thái', ''], array_map(fn($r) => [
        e($r['ma']), e($r['ho_ten']), e(fmt_phone($r['dien_thoai'])), e($r['email'] ?? '—'), e($r['chuyen_mon'] ?? '—'),
        $accCell($r), status_tag('gv', $r['trang_thai']), $editLink('gv', $r['id']),
    ], $gvRows), 'Không có giáo viên phù hợp.') . $gvPager);

render_footer();
