<?php
// Tài khoản & vai trò: tạo, khóa/mở khóa, đổi vai trò, đặt lại mật khẩu.
// Khóa / đổi vai trò / đặt lại mật khẩu đều tăng phien_ban_quyen -> phiên đang mở của tài khoản đó bị đăng xuất.
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('admin');

const PW_MIN = 8;

$errors = [];
$form = get_str('form');            // 'new' | 'role' | 'pw'
$old = [];

/** Hồ sơ chưa có tài khoản, để gắn khi tạo / đổi vai trò. */
function free_profiles(string $role): array
{
    if ($role === 'hocsinh') {
        return q_all("SELECT h.id, CONCAT(h.ma, ' · ', h.ho_ten) txt, h.ma, h.ho_ten FROM hoc_sinh h
                      LEFT JOIN tai_khoan t ON t.hoc_sinh_id = h.id WHERE t.id IS NULL AND h.trang_thai <> 'ngung_hoc' ORDER BY h.ma");
    }
    if ($role === 'giaovien') {
        return q_all("SELECT g.id, CONCAT(g.ma, ' · ', g.ho_ten) txt, g.ma, g.ho_ten FROM giao_vien g
                      LEFT JOIN tai_khoan t ON t.giao_vien_id = g.id WHERE t.id IS NULL AND g.trang_thai <> 'nghi_viec' ORDER BY g.ma");
    }
    return [];
}

/** Kiểm tra hồ sơ được chọn còn trống. Trả về [hoc_sinh_id, giao_vien_id, ho_ten] hoặc null. */
function pick_profile(string $role, ?int $pid): ?array
{
    if (!$pid) return null;
    foreach (free_profiles($role) as $p) {
        if ((int)$p['id'] === $pid) {
            return [$role === 'hocsinh' ? $pid : null, $role === 'giaovien' ? $pid : null, $p['ho_ten'], $p['ma']];
        }
    }
    return null;
}

function check_password(string $pw, string $pw2, array &$errors): void
{
    if (mb_strlen($pw) < PW_MIN) $errors['mat_khau'] = 'Mật khẩu tối thiểu ' . PW_MIN . ' ký tự.';
    elseif (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors['mat_khau'] = 'Mật khẩu cần có cả chữ và số.';
    elseif ($pw !== $pw2) $errors['mat_khau2'] = 'Nhập lại mật khẩu không khớp.';
}

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    $id = post_int('id');
    $target = $id ? q_one('SELECT * FROM tai_khoan WHERE id = ?', [$id]) : null;
    $self = $target && (int)$target['id'] === (int)$u['id'];

    /* ---------- Tạo tài khoản ---------- */
    if ($action === 'create') {
        $form = 'new';
        $old = [
            'vai_tro' => post_str('vai_tro', 10),
            'ho_so' => post_int('ho_so'),
            'ten_dang_nhap' => strtolower(post_str('ten_dang_nhap', 50)),
            'ho_ten' => post_str('ho_ten', 100),
        ];
        $pw = (string)($_POST['mat_khau'] ?? '');
        if (!array_key_exists($old['vai_tro'], LABELS['vai_tro'])) $errors['vai_tro'] = 'Chọn vai trò.';
        if (!preg_match('/^[a-z0-9_.]{3,50}$/', $old['ten_dang_nhap'])) $errors['ten_dang_nhap'] = 'Tên đăng nhập 3–50 ký tự: chữ thường không dấu, số, dấu _ hoặc dấu chấm.';
        check_password($pw, (string)($_POST['mat_khau2'] ?? ''), $errors);

        $hsId = $gvId = null;
        $hoTen = $old['ho_ten'];
        if ($old['vai_tro'] === 'admin') {
            if ($hoTen === '') $errors['ho_ten'] = 'Nhập họ tên quản trị viên.';
        } elseif (!isset($errors['vai_tro'])) {
            $p = pick_profile($old['vai_tro'], $old['ho_so']);
            if (!$p) $errors['ho_so'] = 'Chọn hồ sơ ' . mb_strtolower(label('vai_tro', $old['vai_tro'])) . ' chưa có tài khoản.';
            else [$hsId, $gvId, $hoTen] = $p;
        }

        if (!$errors) {
            try {
                q('INSERT INTO tai_khoan (ten_dang_nhap, mat_khau, ho_ten, vai_tro, hoc_sinh_id, giao_vien_id) VALUES (?,?,?,?,?,?)',
                    [$old['ten_dang_nhap'], password_hash($pw, PASSWORD_DEFAULT), $hoTen, $old['vai_tro'], $hsId, $gvId]);
                write_log('Tạo tài khoản', $old['ten_dang_nhap'], label('vai_tro', $old['vai_tro']) . ' – ' . $hoTen);
                flash('ok', "Đã tạo tài khoản {$old['ten_dang_nhap']}. Hãy giao mật khẩu cho người dùng và đề nghị họ đổi sau lần đăng nhập đầu.");
                redirect('admin/taikhoan.php');
            } catch (PDOException $e) {
                if (!is_duplicate($e)) throw $e;
                // Có thể trùng tên đăng nhập, hoặc hồ sơ vừa được người khác gắn tài khoản
                $errors['ten_dang_nhap'] = 'Tên đăng nhập đã tồn tại hoặc hồ sơ đã có tài khoản.';
            }
        }
    }

    /* ---------- Khóa / mở khóa ---------- */
    elseif ($action === 'lock' && $target) {
        if ($self) flash('err', 'Không thể tự khóa tài khoản đang dùng.');
        elseif ($target['trang_thai'] === 'bi_khoa') flash('info', 'Tài khoản đã ở trạng thái bị khóa.');
        else {
            q("UPDATE tai_khoan SET trang_thai = 'bi_khoa', phien_ban_quyen = phien_ban_quyen + 1 WHERE id = ?", [$id]);
            write_log('Khóa tài khoản', $target['ten_dang_nhap']);
            flash('ok', "Đã khóa {$target['ten_dang_nhap']}. Dữ liệu và lịch sử vẫn được giữ nguyên.");
        }
        redirect('admin/taikhoan.php' . qs());
    }
    elseif ($action === 'unlock' && $target) {
        q("UPDATE tai_khoan SET trang_thai = 'hoat_dong', so_lan_sai = 0, tam_khoa_den = NULL WHERE id = ?", [$id]);
        write_log('Mở khóa tài khoản', $target['ten_dang_nhap']);
        flash('ok', "Đã mở khóa {$target['ten_dang_nhap']}.");
        redirect('admin/taikhoan.php' . qs());
    }

    /* ---------- Đổi vai trò ---------- */
    elseif ($action === 'role' && $target) {
        $form = 'role';
        $old = ['id' => $id, 'vai_tro' => post_str('vai_tro', 10), 'ho_so' => post_int('ho_so'), 'ho_ten' => post_str('ho_ten', 100)];
        if ($self) $errors[] = 'Không thể tự đổi vai trò của tài khoản đang dùng.';
        if (!array_key_exists($old['vai_tro'], LABELS['vai_tro'])) $errors['vai_tro'] = 'Chọn vai trò.';
        elseif ($old['vai_tro'] === $target['vai_tro']) $errors['vai_tro'] = 'Tài khoản đã có vai trò này.';

        $hsId = $gvId = null;
        $hoTen = $old['ho_ten'] ?: $target['ho_ten'];
        if (!$errors && $old['vai_tro'] !== 'admin') {
            $p = pick_profile($old['vai_tro'], $old['ho_so']);
            if (!$p) $errors['ho_so'] = 'Chọn hồ sơ chưa có tài khoản để gắn với vai trò mới.';
            else [$hsId, $gvId, $hoTen] = $p;
        }
        if (!$errors) {
            q('UPDATE tai_khoan SET vai_tro = ?, hoc_sinh_id = ?, giao_vien_id = ?, ho_ten = ?, phien_ban_quyen = phien_ban_quyen + 1 WHERE id = ?',
                [$old['vai_tro'], $hsId, $gvId, $hoTen, $id]);
            write_log('Đổi vai trò', $target['ten_dang_nhap'], label('vai_tro', $target['vai_tro']) . ' → ' . label('vai_tro', $old['vai_tro']));
            flash('ok', "Đã đổi vai trò của {$target['ten_dang_nhap']} sang " . label('vai_tro', $old['vai_tro']) . '. Phiên đang mở của tài khoản này đã bị đăng xuất.');
            redirect('admin/taikhoan.php');
        }
    }

    /* ---------- Đặt lại mật khẩu ---------- */
    elseif ($action === 'pw' && $target) {
        $form = 'pw';
        $old = ['id' => $id];
        $pw = (string)($_POST['mat_khau'] ?? '');
        check_password($pw, (string)($_POST['mat_khau2'] ?? ''), $errors);
        if (!$errors) {
            q('UPDATE tai_khoan SET mat_khau = ?, so_lan_sai = 0, tam_khoa_den = NULL, phien_ban_quyen = phien_ban_quyen + 1 WHERE id = ?',
                [password_hash($pw, PASSWORD_DEFAULT), $id]);
            write_log('Đặt lại mật khẩu', $target['ten_dang_nhap']);
            if ($self) {   // tự đặt lại -> giữ phiên hiện tại
                $_SESSION['pv'] = (int)$target['phien_ban_quyen'] + 1;
            }
            flash('ok', "Đã đặt lại mật khẩu cho {$target['ten_dang_nhap']}.");
            redirect('admin/taikhoan.php');
        }
    }
}

/* ---------- Tài khoản đang thao tác (form đổi vai trò / mật khẩu) ---------- */
$editId = $old['id'] ?? get_int('id');
$editAcc = in_array($form, ['role', 'pw'], true) && $editId ? q_one('SELECT * FROM tai_khoan WHERE id = ?', [$editId]) : null;
if (in_array($form, ['role', 'pw'], true) && !$editAcc) { flash('err', 'Không tìm thấy tài khoản.'); redirect('admin/taikhoan.php'); }

/* ---------- Danh sách ---------- */
$where = ['1=1']; $params = [];
if ($q = get_str('q_tk')) { $where[] = '(t.ten_dang_nhap LIKE ? OR t.ho_ten LIKE ? OR h.ma LIKE ? OR g.ma LIKE ?)'; array_push($params, like($q), like($q), like($q), like($q)); }
if (($tt = get_str('tt_tk')) && in_labels('tk', $tt)) { $where[] = 't.trang_thai = ?'; $params[] = $tt; }
$vt = get_str('vt');
if (array_key_exists($vt, LABELS['vai_tro'])) { $where[] = 't.vai_tro = ?'; $params[] = $vt; }
$from = 'FROM tai_khoan t LEFT JOIN hoc_sinh h ON h.id = t.hoc_sinh_id LEFT JOIN giao_vien g ON g.id = t.giao_vien_id WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) $from", $params);
[$off, $pager] = paginate($total, 'p_tk');
$rows = q_all("SELECT t.*, COALESCE(h.ma, g.ma) ma_ho_so $from ORDER BY t.vai_tro, t.ten_dang_nhap LIMIT " . PER_PAGE . " OFFSET $off", $params);

$v = fn($k, $d = '') => $old[$k] ?? $d;
$err = fn($k) => $errors[$k] ?? null;
$back = e(url('admin/taikhoan.php'));
$generalErrors = errors_html(array_filter($errors, 'is_int', ARRAY_FILTER_USE_KEY));

/** Ô chọn hồ sơ theo vai trò; JS ẩn/hiện theo vai trò đang chọn. */
function profile_selects(?string $selRole, ?int $selId, ?string $err, string $adminName = ''): string
{
    $h = '';
    foreach (['hocsinh', 'giaovien'] as $r) {
        $opts = array_column(free_profiles($r), 'txt', 'id');
        $h .= '<div class="full" data-role="' . $r . '"' . ($selRole === $r ? '' : ' hidden') . '>'
            . '<label for="hs_' . $r . '">Hồ sơ ' . e(mb_strtolower(label('vai_tro', $r))) . ' liên kết</label>'
            . '<select id="hs_' . $r . '" name="ho_so"' . ($selRole === $r ? '' : ' disabled') . '><option value="">— Chọn hồ sơ chưa có tài khoản —</option>';
        foreach ($opts as $id => $txt) $h .= '<option value="' . e($id) . '"' . ((int)$id === $selId ? ' selected' : '') . '>' . e($txt) . '</option>';
        $h .= '</select>' . (!$opts ? '<small class="note">Không còn hồ sơ trống. Thêm hồ sơ ở trang Hồ sơ trước.</small>' : '')
            . ($err && $selRole === $r ? '<small style="color:var(--red)">' . e($err) . '</small>' : '') . '</div>';
    }
    $h .= '<div class="full" data-role="admin"' . ($selRole === 'admin' ? '' : ' hidden') . '>'
        . '<label for="f_ho_ten">Họ tên quản trị viên</label><input id="f_ho_ten" name="ho_ten" maxlength="100" value="' . e($adminName) . '">'
        . ($err && $selRole === 'admin' ? '<small style="color:var(--red)">' . e($err) . '</small>' : '') . '</div>';
    return $h;
}

$pwFields = fn() => input_field('mat_khau', 'Mật khẩu', '', ['type' => 'text', 'required' => true, 'err' => $err('mat_khau'),
        'attrs' => ' autocomplete="new-password" minlength="' . PW_MIN . '"', 'hint' => 'Tối thiểu ' . PW_MIN . ' ký tự, có chữ và số.'])
    . input_field('mat_khau2', 'Nhập lại mật khẩu', '', ['type' => 'text', 'required' => true, 'err' => $err('mat_khau2'), 'attrs' => ' autocomplete="new-password"'])
    . '<div class="full"><button type="button" class="btn sm ghost" data-genpw>Tạo mật khẩu ngẫu nhiên</button></div>';

render_header('Tài khoản & vai trò', 'admin/taikhoan.php');
echo page_head('Tài khoản & vai trò', 'Tạo, khóa, mở khóa tài khoản và gán vai trò. Khóa chỉ ngăn đăng nhập, không xóa hồ sơ hay lịch sử.');

if ($form === 'new') {
    echo panel('Tạo tài khoản', $generalErrors
        . '<form method="post" class="form" novalidate autocomplete="off">' . csrf_field() . '<input type="hidden" name="action" value="create">'
        . select_field('vai_tro', 'Vai trò', LABELS['vai_tro'], $v('vai_tro'), ['placeholder' => '— Chọn vai trò —', 'err' => $err('vai_tro'), 'attrs' => ' data-rolesel'])
        . input_field('ten_dang_nhap', 'Tên đăng nhập', $v('ten_dang_nhap'), ['required' => true, 'err' => $err('ten_dang_nhap'), 'attrs' => ' maxlength="50" autocomplete="off"', 'hint' => 'vd: hs0412, gv_chau'])
        . profile_selects($v('vai_tro') ?: null, $v('ho_so') ?: null, $err('ho_so') ?? $err('ho_ten'), $v('ho_ten'))
        . $pwFields()
        . '<div class="full"><button class="btn" type="submit">Tạo tài khoản</button> <a class="btn ghost" href="' . $back . '">Hủy</a></div></form>');
}

if ($form === 'role' && $editAcc) {
    $isSelf = (int)$editAcc['id'] === (int)$u['id'];
    echo panel('Đổi vai trò · ' . $editAcc['ten_dang_nhap'], $generalErrors
        . '<p class="note">Hiện tại: <b>' . e(label('vai_tro', $editAcc['vai_tro'])) . '</b> – ' . e($editAcc['ho_ten'])
        . '. Vai trò giáo viên/học sinh phải gắn với một hồ sơ chưa có tài khoản. Tài khoản sẽ bị đăng xuất khỏi phiên đang mở.</p>'
        . ($isSelf ? '<div class="alert err">Không thể tự đổi vai trò của tài khoản đang dùng.</div>' :
          '<form method="post" class="form" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="role"><input type="hidden" name="id" value="' . e($editAcc['id']) . '">'
        . select_field('vai_tro', 'Vai trò mới', array_diff_key(LABELS['vai_tro'], [$editAcc['vai_tro'] => 1]), $v('vai_tro'), ['placeholder' => '— Chọn vai trò —', 'err' => $err('vai_tro'), 'attrs' => ' data-rolesel'])
        . '<div></div>'
        . profile_selects($v('vai_tro') ?: null, $v('ho_so') ?: null, $err('ho_so'))
        . '<div class="full"><button class="btn" type="submit">Đổi vai trò</button> <a class="btn ghost" href="' . $back . '">Hủy</a></div></form>'));
}

if ($form === 'pw' && $editAcc) {
    echo panel('Đặt lại mật khẩu · ' . $editAcc['ten_dang_nhap'], $generalErrors
        . '<p class="note">Phiên đang mở của tài khoản này sẽ bị đăng xuất; tạm khóa do nhập sai (nếu có) được gỡ.</p>'
        . '<form method="post" class="form" novalidate autocomplete="off">' . csrf_field()
        . '<input type="hidden" name="action" value="pw"><input type="hidden" name="id" value="' . e($editAcc['id']) . '">'
        . $pwFields()
        . '<div class="full"><button class="btn" type="submit">Đặt lại mật khẩu</button> <a class="btn ghost" href="' . $back . '">Hủy</a></div></form>');
}

// Lọc theo vai trò
$roleTabs = '<div class="tools">';
foreach (['' => 'Tất cả'] + LABELS['vai_tro'] as $k => $t) {
    $roleTabs .= '<a class="btn sm ' . ($vt === $k ? '' : 'ghost') . '" href="' . e(qs(['vt' => $k ?: null, 'p_tk' => null])) . '">' . e($t) . '</a>';
}
$roleTabs .= '</div>';

echo panel('Danh sách tài khoản',
    filter_bar('tk', LABELS['tk'], 'Tên đăng nhập, họ tên, mã hồ sơ...', 'Tạo tài khoản', qs(['form' => 'new', 'id' => null]))
    . $roleTabs
    . table(['Tên đăng nhập', 'Họ tên', 'Vai trò', 'Hồ sơ liên kết', 'Đăng nhập cuối', 'Trạng thái', 'Thao tác'], array_map(function ($r) use ($u) {
        $self = (int)$r['id'] === (int)$u['id'];
        $tempLocked = $r['tam_khoa_den'] && strtotime($r['tam_khoa_den']) > time();
        $status = status_tag('tk', $r['trang_thai']) . ($tempLocked ? ' ' . tag('Tạm khóa đến ' . fmt_date($r['tam_khoa_den'], 'H:i'), 'y') : '');
        $act = [];
        if ($r['trang_thai'] === 'hoat_dong' && !$self) {
            $act[] = action_button('lock', ['id' => $r['id']], 'Khóa', 'btn sm ghost', "Khóa tài khoản {$r['ten_dang_nhap']}? Người dùng sẽ bị đăng xuất ngay.");
        }
        if ($r['trang_thai'] === 'bi_khoa' || $tempLocked) {
            $act[] = action_button('unlock', ['id' => $r['id']], 'Mở khóa', 'btn sm');
        }
        if (!$self) $act[] = '<a class="btn sm ghost" href="' . e(qs(['form' => 'role', 'id' => $r['id']])) . '">Đổi vai trò</a>';
        $act[] = '<a class="btn sm ghost" href="' . e(qs(['form' => 'pw', 'id' => $r['id']])) . '">Đặt lại mật khẩu</a>';
        return [
            e($r['ten_dang_nhap']) . ($self ? ' ' . tag('Bạn') : ''), e($r['ho_ten']), e(label('vai_tro', $r['vai_tro'])),
            e($r['ma_ho_so'] ?? '—'), e($r['dang_nhap_cuoi'] ? fmt_date($r['dang_nhap_cuoi'], 'd/m/Y H:i') : 'Chưa'),
            $status, implode(' ', $act),
        ];
    }, $rows), 'Không có tài khoản phù hợp.') . $pager);
?>
<script>
// Hiện ô hồ sơ đúng vai trò; tạo mật khẩu ngẫu nhiên
document.querySelectorAll('[data-rolesel]').forEach(sel => {
  const form = sel.form;
  const sync = () => form.querySelectorAll('[data-role]').forEach(box => {
    const on = box.dataset.role === sel.value;
    box.hidden = !on;
    box.querySelectorAll('select,input').forEach(x => x.disabled = !on);
  });
  sel.addEventListener('change', sync); sync();
});
document.querySelectorAll('[data-genpw]').forEach(b => b.addEventListener('click', () => {
  const abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ', num = '23456789', all = abc + num;
  const r = n => crypto.getRandomValues(new Uint32Array(1))[0] % n;
  let p = abc[r(abc.length)] + num[r(num.length)];
  for (let i = 0; i < 8; i++) p += all[r(all.length)];
  p = [...p].sort(() => r(3) - 1).join('');
  b.form.mat_khau.value = b.form.mat_khau2.value = p;
}));
</script>
<?php
render_footer();
