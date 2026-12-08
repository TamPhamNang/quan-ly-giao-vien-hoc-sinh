<?php
// Điểm danh theo buổi: danh sách lấy từ đăng ký có hiệu lực tại ngày học.
// Lưu nháp được thiếu; chốt điểm danh cần đủ mọi học sinh, sau khi chốt không sửa được và buổi chuyển "Hoàn tất".
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('giaovien');
$gv = (int)$u['giao_vien_id'];

/** Buổi do giáo viên này dạy (kể cả dạy thay), đã tới ngày, chưa hủy. */
function my_session(?int $id, int $gv): ?array
{
    if (!$id) return null;
    return q_one("SELECT b.*, l.ma ma_lop, l.ten ten_lop, p.ten ten_phong FROM buoi_hoc b
                  JOIN lop_hoc l ON l.id = b.lop_hoc_id JOIN phong_hoc p ON p.id = b.phong_hoc_id
                  WHERE b.id = ? AND b.giao_vien_id = ? AND b.trang_thai <> 'da_huy' AND b.ngay <= CURDATE()", [$id, $gv]);
}

// Các buổi có thể điểm danh: 30 ngày gần nhất
$sessions = q_all("SELECT b.id, b.ngay, b.gio_bat_dau, b.gio_ket_thuc, b.diem_danh_chot, l.ma ma_lop, l.ten ten_lop
                   FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                   WHERE b.giao_vien_id = ? AND b.trang_thai <> 'da_huy' AND b.ngay <= CURDATE() AND b.ngay >= CURDATE() - INTERVAL 30 DAY
                   ORDER BY b.ngay DESC, b.gio_bat_dau DESC", [$gv]);
$defaultId = null;
foreach ($sessions as $s) if (!$s['diem_danh_chot']) { $defaultId = (int)$s['id']; break; }
$buoi = my_session(get_int('buoi') ?? post_int('buoi') ?? $defaultId ?? ($sessions[0]['id'] ?? null), $gv);

$errors = [];
if (is_post() && $buoi) {
    csrf_check();
    $finalize = post_str('action') === 'chot';
    if ($buoi['diem_danh_chot']) {
        flash('err', 'Buổi này đã chốt điểm danh, không sửa được.');
        redirect('giaovien/diemdanh.php?buoi=' . $buoi['id']);
    }
    $roster = roster_on((int)$buoi['lop_hoc_id'], $buoi['ngay']);
    $st = (array)($_POST['tt'] ?? []);
    $notes = (array)($_POST['gc'] ?? []);
    $missing = 0;
    foreach ($roster as $r) {
        $v = $st[$r['dk_id']] ?? '';
        if (!is_string($v) || $v === '') { $missing++; continue; }
        if (!in_labels('dd', $v)) $errors[] = 'Trạng thái không hợp lệ.';
    }
    if ($finalize && $missing) $errors[] = "Chưa đánh dấu đủ trạng thái cho các học sinh (còn $missing).";
    if ($finalize && !$roster) $errors[] = 'Buổi không có học sinh nào để điểm danh.';

    if (!$errors) {
        tx(function () use ($roster, $st, $notes, $buoi, $u, $finalize) {
            foreach ($roster as $r) {
                $v = $st[$r['dk_id']] ?? '';
                $note = mb_substr(trim((string)($notes[$r['dk_id']] ?? '')), 0, 255) ?: null;
                if (!is_string($v) || $v === '') {
                    q('DELETE FROM diem_danh WHERE buoi_hoc_id = ? AND dang_ky_id = ?', [$buoi['id'], $r['dk_id']]);
                    continue;
                }
                q('INSERT INTO diem_danh (buoi_hoc_id, dang_ky_id, trang_thai, ghi_chu, nguoi_ghi_id) VALUES (?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE trang_thai = VALUES(trang_thai), ghi_chu = VALUES(ghi_chu), nguoi_ghi_id = VALUES(nguoi_ghi_id)',
                    [$buoi['id'], $r['dk_id'], $v, $note, $u['id']]);
            }
            q('UPDATE buoi_hoc SET noi_dung = ? WHERE id = ?', [post_str('noi_dung', 255) ?: null, $buoi['id']]);
            if ($finalize) q("UPDATE buoi_hoc SET diem_danh_chot = 1, chot_luc = NOW(), trang_thai = 'hoan_tat' WHERE id = ?", [$buoi['id']]);
        });
        if ($finalize) write_log('Chốt điểm danh', $buoi['ma_lop'], session_text($buoi));
        flash('ok', $finalize ? 'Đã chốt điểm danh buổi ' . session_text($buoi) . '.' : 'Đã lưu nháp điểm danh.');
        redirect('giaovien/diemdanh.php?buoi=' . $buoi['id']);
    }
}

render_header('Điểm danh', 'giaovien/diemdanh.php');

if (!$sessions || !$buoi) {
    echo page_head('Điểm danh', 'Chọn buổi học bạn dạy để điểm danh.');
    echo panel('Không có buổi học', '<p class="empty">Không có buổi học nào trong 30 ngày qua để điểm danh. Buổi tương lai chỉ điểm danh được từ ngày học.</p>');
    render_footer();
    exit;
}

echo page_head('Điểm danh', "{$buoi['ten_lop']} · " . session_text($buoi) . " · {$buoi['ten_phong']}");

// Chọn buổi
echo '<form class="tools" method="get"><select name="buoi" aria-label="Chọn buổi" onchange="this.form.submit()" style="min-width:320px">';
foreach ($sessions as $s) {
    echo '<option value="' . e($s['id']) . '"' . ((int)$s['id'] === (int)$buoi['id'] ? ' selected' : '') . '>'
        . e("{$s['ma_lop']} · " . session_text($s) . ($s['diem_danh_chot'] ? ' · đã chốt' : '')) . '</option>';
}
echo '</select></form>';

$roster = roster_on((int)$buoi['lop_hoc_id'], $buoi['ngay']);
$saved = [];
foreach (q_all('SELECT dang_ky_id, trang_thai, ghi_chu FROM diem_danh WHERE buoi_hoc_id = ?', [$buoi['id']]) as $r) $saved[$r['dang_ky_id']] = $r;
$locked = (bool)$buoi['diem_danh_chot'];
$posted = is_post() ? (array)($_POST['tt'] ?? []) : [];
$postedNotes = is_post() ? (array)($_POST['gc'] ?? []) : [];

$rows = [];
foreach ($roster as $r) {
    $cur = $posted[$r['dk_id']] ?? ($saved[$r['dk_id']]['trang_thai'] ?? '');
    $note = $postedNotes[$r['dk_id']] ?? ($saved[$r['dk_id']]['ghi_chu'] ?? '');
    if ($locked) {
        $rows[] = [e($r['ma']), e($r['ho_ten']), $cur ? status_tag('dd', $cur) : '—', e($note ?: '')];
        continue;
    }
    $sel = '<select name="tt[' . e($r['dk_id']) . ']" aria-label="Trạng thái ' . e($r['ho_ten']) . '" style="width:auto"><option value="">— Chọn —</option>';
    foreach (LABELS['dd'] as $k => [$t]) $sel .= '<option value="' . $k . '"' . ($cur === $k ? ' selected' : '') . '>' . e($t) . '</option>';
    $sel .= '</select>';
    $rows[] = [e($r['ma']), e($r['ho_ten']), $sel, '<input name="gc[' . e($r['dk_id']) . ']" value="' . e($note) . '" aria-label="Ghi chú ' . e($r['ho_ten']) . '" maxlength="255">'];
}

$body = errors_html($errors);
if ($locked) {
    $body .= '<div class="alert info">Đã chốt lúc ' . e(fmt_date($buoi['chot_luc'], 'H:i d/m/Y')) . '. Điểm danh đã chốt không sửa được.</div>'
        . '<p class="note">Nội dung buổi: ' . e($buoi['noi_dung'] ?? '—') . '</p>'
        . table(['Mã', 'Học sinh', 'Trạng thái tham gia', 'Ghi chú'], $rows);
} else {
    $body .= '<form method="post" novalidate>' . csrf_field() . '<input type="hidden" name="buoi" value="' . e($buoi['id']) . '">'
        . '<div class="tools"><button type="button" class="btn sm ghost" data-allpresent>Đánh dấu tất cả có mặt</button></div>'
        . table(['Mã', 'Học sinh', 'Trạng thái tham gia', 'Ghi chú'], $rows, 'Không có học sinh có đăng ký hiệu lực vào ngày này.')
        . '<div style="margin-top:14px">' . input_field('noi_dung', 'Nội dung / nhận xét buổi học', is_post() ? post_str('noi_dung') : ($buoi['noi_dung'] ?? '')) . '</div>'
        . '<div class="tools" style="margin-top:14px"><button class="btn ghost" name="action" value="nhap">Lưu nháp</button>'
        . '<button class="btn" name="action" value="chot" onclick="return confirm(\'Chốt điểm danh? Sau khi chốt không sửa được.\')">Chốt điểm danh</button></div></form>';
}
echo panel('Danh sách học sinh có đăng ký hiệu lực', $body);
?>
<script>
document.querySelector('[data-allpresent]')?.addEventListener('click', e =>
  e.target.form.querySelectorAll('select[name^="tt["]').forEach(s => { if (!s.value) s.value = 'co_mat'; }));
</script>
<?php
render_footer();
