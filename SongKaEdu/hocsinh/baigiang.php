<?php
// Bài giảng đã học và nộp bài tập (PDF, DOC, DOCX, tối đa 5 MB). Nộp lại được trước hạn; bài mới thay bài cũ.
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('hocsinh');
$hs = (int)$u['hoc_sinh_id'];

const MAX_UPLOAD = 5 * 1024 * 1024;
const ALLOWED = [   // phần mở rộng => kiểu MIME chấp nhận (kiểm tra nội dung tệp bằng finfo)
    'pdf'  => ['application/pdf'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'doc'  => ['application/msword', 'application/CDFV2', 'application/x-ole-storage', 'application/vnd.ms-office'],
];

/** Bài tập thuộc lớp học sinh đang học. */
function my_assignment(?int $id, int $hs): ?array
{
    return $id ? q_one("SELECT bt.*, l.ma ma_lop FROM bai_tap bt JOIN lop_hoc l ON l.id = bt.lop_hoc_id
                        JOIN dang_ky d ON d.lop_hoc_id = bt.lop_hoc_id AND d.hoc_sinh_id = ? AND d.trang_thai = 'hieu_luc'
                        WHERE bt.id = ?", [$hs, $id]) : null;
}

$errors = [];
$picked = get_int('bt');

if (is_post() && post_str('action') === 'submit') {
    csrf_check();
    $picked = post_int('bt');
    $bt = my_assignment($picked, $hs);
    $f = $_FILES['tep'] ?? null;

    if (!$bt) $errors[] = 'Chọn bài tập của lớp bạn đang học.';
    elseif (strtotime($bt['han_nop']) < time()) $errors[] = 'Đã quá hạn nộp (' . fmt_date($bt['han_nop'], 'H:i d/m/Y') . ').';
    elseif (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) $errors[] = 'Chọn tệp bài làm.';
    elseif ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > MAX_UPLOAD) $errors[] = 'Tệp vượt quá 5 MB.';
    elseif ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $errors[] = 'Tải tệp lên không thành công, vui lòng thử lại.';
    else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(ALLOWED[$ext])) $errors[] = 'Chỉ nhận tệp PDF, DOC hoặc DOCX.';
        elseif (!in_array($mime, ALLOWED[$ext], true)) $errors[] = 'Nội dung tệp không khớp định dạng .' . $ext . '.';
        elseif ($f['size'] === 0) $errors[] = 'Tệp rỗng.';
    }

    if (!$errors) {
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;        // tên ngẫu nhiên, không dùng tên người dùng đặt
        $orig = mb_substr(preg_replace('/[\x00-\x1F\/\\\\]/u', '_', basename($f['name'])), 0, 200);
        if (!move_uploaded_file($f['tmp_name'], APP_ROOT . '/uploads/' . $stored)) {
            $errors[] = 'Không lưu được tệp trên máy chủ.';
        } else {
            $prev = q_one('SELECT id, tep_luu FROM bai_nop WHERE bai_tap_id = ? AND hoc_sinh_id = ?', [$bt['id'], $hs]);
            if ($prev) {
                q('UPDATE bai_nop SET tep_luu = ?, ten_tep_goc = ?, kich_thuoc = ?, nop_luc = NOW(), diem = NULL, nhan_xet = NULL, cham_luc = NULL WHERE id = ?',
                    [$stored, $orig, $f['size'], $prev['id']]);
                @unlink(APP_ROOT . '/uploads/' . basename($prev['tep_luu']));
            } else {
                q('INSERT INTO bai_nop (bai_tap_id, hoc_sinh_id, tep_luu, ten_tep_goc, kich_thuoc) VALUES (?,?,?,?,?)', [$bt['id'], $hs, $stored, $orig, $f['size']]);
            }
            write_log($prev ? 'Nộp lại bài tập' : 'Nộp bài tập', $bt['ma_lop'], $bt['tieu_de']);
            flash('ok', ($prev ? 'Đã nộp lại' : 'Đã nộp') . " bài \"{$bt['tieu_de']}\".");
            redirect('hocsinh/baigiang.php');
        }
    }
}

// Bài giảng của các buổi học sinh có đăng ký
$lectures = q_all("SELECT g.tieu_de, g.duong_dan, g.mo_ta, b.ngay, b.noi_dung, l.ma ma_lop
                   FROM bai_giang g JOIN buoi_hoc b ON b.id = g.buoi_hoc_id JOIN lop_hoc l ON l.id = b.lop_hoc_id
                   JOIN dang_ky d ON d.lop_hoc_id = b.lop_hoc_id AND d.hoc_sinh_id = ?
                                  AND d.ngay_hieu_luc <= b.ngay AND (d.ngay_ket_thuc IS NULL OR d.ngay_ket_thuc > b.ngay)
                   ORDER BY b.ngay DESC, g.id DESC LIMIT 40", [$hs]);

$assignments = q_all("SELECT bt.*, l.ma ma_lop, n.id nop_id, n.nop_luc, n.ten_tep_goc, n.diem
                      FROM bai_tap bt JOIN lop_hoc l ON l.id = bt.lop_hoc_id
                      JOIN dang_ky d ON d.lop_hoc_id = bt.lop_hoc_id AND d.hoc_sinh_id = ? AND d.trang_thai = 'hieu_luc'
                      LEFT JOIN bai_nop n ON n.bai_tap_id = bt.id AND n.hoc_sinh_id = ?
                      ORDER BY bt.han_nop < NOW(), bt.han_nop", [$hs, $hs]);
$open = [];
foreach ($assignments as $a) {
    if (strtotime($a['han_nop']) >= time()) $open[$a['id']] = "{$a['ma_lop']} · {$a['tieu_de']} · hạn " . fmt_date($a['han_nop'], 'H:i d/m') . ($a['nop_id'] ? ' (đã nộp)' : '');
}

render_header('Bài giảng & nộp bài', 'hocsinh/baigiang.php');
echo page_head('Bài giảng & nộp bài');

echo '<div class="cols">';
echo panel('Bài giảng đã học', table(['Buổi', 'Nội dung', 'Xem'], array_map(fn($g) => [
    e(date('d/m', strtotime($g['ngay']))) . ' <span class="note">' . e($g['ma_lop']) . '</span>',
    e($g['tieu_de']) . ($g['mo_ta'] ? '<br><span class="note">' . e($g['mo_ta']) . '</span>' : ''),
    '<a class="btn sm ghost" href="' . e($g['duong_dan']) . '" target="_blank" rel="noopener noreferrer">Mở</a>',
], $lectures), 'Chưa có bài giảng nào.'));

echo panel('Nộp bài tập', errors_html($errors)
    . ($open ? '<form method="post" enctype="multipart/form-data" class="form" style="border:0;padding:0;grid-template-columns:1fr" novalidate>' . csrf_field()
        . '<input type="hidden" name="action" value="submit"><input type="hidden" name="MAX_FILE_SIZE" value="' . MAX_UPLOAD . '">'
        . select_field('bt', 'Bài tập', $open, $picked, ['placeholder' => '— Chọn bài tập —'])
        . '<div><label for="tep">Tệp bài làm (PDF, DOCX, tối đa 5 MB)</label><input id="tep" type="file" name="tep" accept=".pdf,.doc,.docx" required></div>'
        . '<div><button class="btn" type="submit">Nộp bài</button></div>'
        . '<p class="note">Nộp lại trước hạn sẽ thay bài cũ (điểm cũ, nếu có, bị xóa để giáo viên chấm lại).</p></form>'
      : '<p class="empty">Không có bài tập nào còn hạn nộp.</p>'));
echo '</div>';

echo panel('Bài tập của tôi', table(['Lớp', 'Bài tập', 'Hạn nộp', 'Bài đã nộp', 'Trạng thái'], array_map(function ($a) {
    $past = strtotime($a['han_nop']) < time();
    $status = $a['diem'] !== null ? tag('Đã chấm: ' . number_format((float)$a['diem'], 1), 'g')
        : ($a['nop_id'] ? (strtotime($a['nop_luc']) > strtotime($a['han_nop']) ? tag('Nộp muộn', 'y') : tag('Đã nộp', 'g'))
        : ($past ? tag('Quá hạn', 'r') : tag('Chưa nộp', 'y')));
    return [
        e($a['ma_lop']), e($a['tieu_de']) . ($a['mo_ta'] ? '<br><span class="note">' . e($a['mo_ta']) . '</span>' : ''),
        e(fmt_date($a['han_nop'], 'H:i d/m/Y')),
        $a['nop_id'] ? '<a href="' . e(url('tainop.php?id=' . $a['nop_id'])) . '">' . e($a['ten_tep_goc']) . '</a><br><span class="note">' . e(fmt_date($a['nop_luc'], 'H:i d/m')) . '</span>' : '—',
        $status,
    ];
}, $assignments), 'Chưa có bài tập.'));
render_footer();
