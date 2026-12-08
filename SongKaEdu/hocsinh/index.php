<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$u = require_role('hocsinh');
$hs = (int)$u['hoc_sinh_id'];

$hoSo = q_one('SELECT ma, ho_ten FROM hoc_sinh WHERE id = ?', [$hs]);
$lop  = q_all(
    "SELECT l.ten FROM dang_ky d JOIN lop_hoc l ON l.id = d.lop_hoc_id
     WHERE d.hoc_sinh_id = ? AND d.trang_thai = 'hieu_luc' ORDER BY l.ten", [$hs]);

// Chuyên cần: chỉ tính buổi đã chốt điểm danh, không tính buổi hủy
$cc = q_one(
    "SELECT COUNT(*) tong, SUM(dd.trang_thai IN ('co_mat','di_muon')) dimat
     FROM diem_danh dd JOIN dang_ky d ON d.id = dd.dang_ky_id JOIN buoi_hoc b ON b.id = dd.buoi_hoc_id
     WHERE d.hoc_sinh_id = ? AND b.diem_danh_chot = 1 AND b.trang_thai <> 'da_huy'", [$hs]);
$chuyenCan = $cc['tong'] ? round($cc['dimat'] * 100 / $cc['tong']) . '%' : '—';

$tb = q_val(
    "SELECT AVG(k.trung_binh) FROM ket_qua k JOIN dot_kiem_tra t ON t.id = k.dot_kiem_tra_id JOIN dang_ky d ON d.id = k.dang_ky_id
     WHERE d.hoc_sinh_id = ? AND t.trang_thai = 'cong_bo' AND k.trung_binh IS NOT NULL", [$hs]);

$baiTap = q_all(
    "SELECT bt.tieu_de, bt.han_nop, l.ten ten_lop
     FROM bai_tap bt JOIN lop_hoc l ON l.id = bt.lop_hoc_id
     JOIN dang_ky d ON d.lop_hoc_id = l.id AND d.hoc_sinh_id = ? AND d.trang_thai = 'hieu_luc'
     LEFT JOIN bai_nop n ON n.bai_tap_id = bt.id AND n.hoc_sinh_id = ?
     WHERE n.id IS NULL AND bt.han_nop >= NOW() ORDER BY bt.han_nop", [$hs, $hs]);

$sapToi = q_all(
    "SELECT b.ngay, b.gio_bat_dau, b.gio_ket_thuc, p.ten ten_phong, l.ten ten_lop
     FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id JOIN phong_hoc p ON p.id = b.phong_hoc_id
     JOIN dang_ky d ON d.lop_hoc_id = l.id AND d.hoc_sinh_id = ? AND d.trang_thai = 'hieu_luc'
     WHERE b.ngay >= CURDATE() AND b.trang_thai <> 'da_huy'
     ORDER BY b.ngay, b.gio_bat_dau LIMIT 5", [$hs]);

$parts = preg_split('/\s+/u', $hoSo['ho_ten']);
$goiTen = implode(' ', array_slice($parts, -2));

render_header('Tổng quan', 'hocsinh/index.php');
echo page_head('Xin chào, ' . $goiTen, 'Mã học sinh ' . $hoSo['ma'] . ($lop ? ' · Lớp ' . implode(', ', array_column($lop, 'ten')) : ' · Chưa có lớp đang học'));
echo stats([[$chuyenCan, 'Chuyên cần'], [$tb !== null ? number_format((float)$tb, 1) : '—', 'Điểm trung bình'], [count($baiTap), 'Bài tập cần nộp']]);
echo '<div class="cols">';
echo panel('Buổi học sắp tới', table(['Ngày', 'Giờ', 'Lớp', 'Phòng'], array_map(fn($b) => [
    e(thu_ngay($b['ngay'])), e(fmt_time($b['gio_bat_dau']) . '–' . fmt_time($b['gio_ket_thuc'])), e($b['ten_lop']), e($b['ten_phong']),
], $sapToi), 'Chưa có buổi học sắp tới.'));
echo panel('Bài tập cần nộp', $baiTap
    ? '<ul class="plain">' . implode('', array_map(fn($b) => '<li>' . e($b['tieu_de']) . ' <span class="note">· ' . e($b['ten_lop'])
        . ' · hạn ' . e(fmt_date($b['han_nop'], 'H:i d/m')) . '</span></li>', $baiTap)) . '</ul>'
    : '<p class="empty">Bạn đã nộp đủ bài tập.</p>');
echo '</div>';
render_footer();
