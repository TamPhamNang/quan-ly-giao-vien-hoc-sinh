<?php
// Nghiệp vụ lớp học dùng chung: đăng ký, chuyển lớp, ngừng học, kiểm tra trùng lịch.
// Các hàm ném DomainException kèm thông báo tiếng Việt khi vi phạm quy tắc;
// nơi gọi bọc trong tx() để mọi thay đổi cùng thành công hoặc cùng hủy.

/** Chạy $fn trong một giao dịch (dùng lại giao dịch đang mở nếu có). */
function tx(callable $fn): mixed
{
    $pdo = db();
    if ($pdo->inTransaction()) return $fn();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Số đăng ký đang hiệu lực của lớp. */
function class_size(int $lopId): int
{
    return (int)q_val("SELECT COUNT(*) FROM dang_ky WHERE lop_hoc_id = ? AND trang_thai = 'hieu_luc'", [$lopId]);
}

/** Mô tả ngắn một buổi: "Thứ 2, 08/12 18:00–19:30". */
function session_text(array $b): string
{
    return thu_ngay($b['ngay']) . ' ' . fmt_time($b['gio_bat_dau']) . '–' . fmt_time($b['gio_ket_thuc']);
}

/**
 * Buổi sắp tới của lớp $lopId trùng giờ với lớp khác mà học sinh đang học.
 * $ignoreLopId: bỏ qua lớp này (lớp cũ khi chuyển lớp).
 */
function student_conflicts(int $hsId, int $lopId, ?int $ignoreLopId = null): array
{
    return q_all(
        "SELECT b.ngay, b.gio_bat_dau, b.gio_ket_thuc, l.ma, l.ten
         FROM buoi_hoc a
         JOIN buoi_hoc b ON b.ngay = a.ngay AND a.gio_bat_dau < b.gio_ket_thuc AND b.gio_bat_dau < a.gio_ket_thuc
                        AND b.lop_hoc_id <> a.lop_hoc_id AND b.trang_thai <> 'da_huy'
         JOIN dang_ky d ON d.lop_hoc_id = b.lop_hoc_id AND d.hoc_sinh_id = ? AND d.trang_thai = 'hieu_luc'
         JOIN lop_hoc l ON l.id = b.lop_hoc_id
         WHERE a.lop_hoc_id = ? AND a.ngay >= CURDATE() AND a.trang_thai <> 'da_huy' AND b.lop_hoc_id <> ?
         ORDER BY a.ngay, a.gio_bat_dau LIMIT 3",
        [$hsId, $lopId, $ignoreLopId ?? 0]);
}

/** Buổi khác của giáo viên trùng khoảng thời gian (bỏ qua buổi $exceptBuoi). Trả về buổi trùng đầu tiên hoặc null. */
function teacher_busy(int $gvId, string $ngay, string $start, string $end, ?int $exceptBuoi = null): ?array
{
    return q_one(
        "SELECT b.ngay, b.gio_bat_dau, b.gio_ket_thuc, l.ma, l.ten FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
         WHERE b.giao_vien_id = ? AND b.ngay = ? AND b.gio_bat_dau < ? AND ? < b.gio_ket_thuc
               AND b.trang_thai <> 'da_huy' AND b.id <> ? LIMIT 1",
        [$gvId, $ngay, $end, $start, $exceptBuoi ?? 0]);
}

/** Câu thông báo trùng lịch. */
function conflict_msg(string $who, array $c): string
{
    return "$who trùng lịch với lớp {$c['ma']} – {$c['ten']} (" . session_text($c) . ').';
}

/**
 * Cho học sinh vào lớp. Kiểm tra: lớp còn tiếp nhận, hồ sơ đang học, chưa có trong lớp,
 * còn chỗ, không trùng lịch. Khóa dòng lớp (FOR UPDATE) để hai người thêm cùng lúc không vượt sĩ số.
 * Trả về id đăng ký mới.
 */
function enroll(int $hsId, int $lopId, string $date, int $by, ?int $fromDk = null, ?int $ignoreLopId = null): int
{
    $lop = q_one('SELECT * FROM lop_hoc WHERE id = ? FOR UPDATE', [$lopId]);
    if (!$lop) throw new DomainException('Không tìm thấy lớp.');
    $hs = q_one('SELECT ma, ho_ten, trang_thai FROM hoc_sinh WHERE id = ?', [$hsId]);
    if (!$hs) throw new DomainException('Không tìm thấy học sinh.');
    $who = "{$hs['ma']} – {$hs['ho_ten']}";

    if (!in_array($lop['trang_thai'], ['cho_lich', 'dang_hoc'], true)) {
        throw new DomainException("Lớp {$lop['ma']} đang ở trạng thái \"" . label('lop', $lop['trang_thai']) . '", không tiếp nhận học sinh.');
    }
    if ($hs['trang_thai'] !== 'dang_hoc') {
        throw new DomainException("$who đang ở trạng thái \"" . label('hs', $hs['trang_thai']) . '". Cập nhật hồ sơ trước khi xếp lớp.');
    }
    if (!valid_date($date)) throw new DomainException('Ngày hiệu lực không hợp lệ.');
    if ($lop['ngay_ket_thuc'] && $date > $lop['ngay_ket_thuc']) {
        throw new DomainException("Ngày hiệu lực sau ngày kết thúc của lớp {$lop['ma']} (" . fmt_date($lop['ngay_ket_thuc']) . ').');
    }
    if (q_val("SELECT 1 FROM dang_ky WHERE hoc_sinh_id = ? AND lop_hoc_id = ? AND trang_thai = 'hieu_luc'", [$hsId, $lopId])) {
        throw new DomainException("$who đã có trong lớp {$lop['ma']}.");
    }
    $size = class_size($lopId);
    if ($size >= (int)$lop['si_so_toi_da']) {
        throw new DomainException("Lớp {$lop['ma']} đã đủ sĩ số ($size/{$lop['si_so_toi_da']}). Hãy chọn lớp khác.");
    }
    if ($c = student_conflicts($hsId, $lopId, $ignoreLopId)) {
        throw new DomainException(conflict_msg($who, $c[0]));
    }

    q('INSERT INTO dang_ky (hoc_sinh_id, lop_hoc_id, ngay_hieu_luc, chuyen_tu_id, created_by) VALUES (?,?,?,?,?)',
        [$hsId, $lopId, $date, $fromDk, $by]);
    $id = (int)db()->lastInsertId();
    refresh_class_status($lopId);
    return $id;
}

/** Lấy đăng ký đang hiệu lực (khóa dòng). */
function active_enrollment(int $dkId): array
{
    $dk = q_one("SELECT d.*, h.ma ma_hs, h.ho_ten, l.ma ma_lop FROM dang_ky d
                 JOIN hoc_sinh h ON h.id = d.hoc_sinh_id JOIN lop_hoc l ON l.id = d.lop_hoc_id
                 WHERE d.id = ? FOR UPDATE", [$dkId]);
    if (!$dk) throw new DomainException('Không tìm thấy đăng ký.');
    if ($dk['trang_thai'] !== 'hieu_luc') throw new DomainException("Đăng ký của {$dk['ma_hs']} ở lớp {$dk['ma_lop']} không còn hiệu lực.");
    return $dk;
}

/**
 * Chuyển lớp: kết thúc đăng ký cũ (giữ lịch sử điểm danh, điểm) và tạo đăng ký mới, trong một giao dịch.
 * Trả về id đăng ký mới.
 */
function transfer(int $dkId, int $newLopId, string $date, int $by): int
{
    return tx(function () use ($dkId, $newLopId, $date, $by) {
        $dk = active_enrollment($dkId);
        if ((int)$dk['lop_hoc_id'] === $newLopId) throw new DomainException('Lớp mới trùng với lớp hiện tại.');
        if (!valid_date($date) || $date < $dk['ngay_hieu_luc']) {
            throw new DomainException('Ngày chuyển phải từ ngày vào lớp cũ (' . fmt_date($dk['ngay_hieu_luc']) . ') trở đi.');
        }
        q("UPDATE dang_ky SET trang_thai = 'da_chuyen', ngay_ket_thuc = ? WHERE id = ?", [$date, $dkId]);
        return enroll((int)$dk['hoc_sinh_id'], $newLopId, $date, $by, $dkId, (int)$dk['lop_hoc_id']);
    });
}

/**
 * Kết thúc đăng ký (ngừng học / hủy). Nếu $markStudent và học sinh không còn lớp nào,
 * hồ sơ chuyển sang "Ngừng học".
 */
function end_enrollment(int $dkId, string $status, string $date, bool $markStudent = false): array
{
    return tx(function () use ($dkId, $status, $date, $markStudent) {
        $dk = active_enrollment($dkId);
        if ($date < $dk['ngay_hieu_luc']) $date = $dk['ngay_hieu_luc'];
        q('UPDATE dang_ky SET trang_thai = ?, ngay_ket_thuc = ? WHERE id = ?', [$status, $date, $dkId]);
        if ($markStudent && !q_val("SELECT COUNT(*) FROM dang_ky WHERE hoc_sinh_id = ? AND trang_thai = 'hieu_luc'", [$dk['hoc_sinh_id']])) {
            q("UPDATE hoc_sinh SET trang_thai = 'ngung_hoc' WHERE id = ?", [$dk['hoc_sinh_id']]);
        }
        return $dk;
    });
}

/**
 * Lớp "Chờ lịch" tự chuyển sang "Đang học" khi đủ sĩ số tối thiểu và đã có lịch.
 * Gọi sau khi thêm học sinh hoặc giáo viên lập lịch.
 */
function refresh_class_status(int $lopId): void
{
    $lop = q_one('SELECT trang_thai, si_so_toi_thieu, giao_vien_id FROM lop_hoc WHERE id = ?', [$lopId]);
    if (!$lop || $lop['trang_thai'] !== 'cho_lich' || !$lop['giao_vien_id']) return;
    $hasSchedule = q_val("SELECT 1 FROM buoi_hoc WHERE lop_hoc_id = ? AND trang_thai <> 'da_huy' LIMIT 1", [$lopId]);
    if ($hasSchedule && class_size($lopId) >= (int)$lop['si_so_toi_thieu']) {
        q("UPDATE lop_hoc SET trang_thai = 'dang_hoc' WHERE id = ?", [$lopId]);
    }
}

/** Lớp còn nhận học sinh, cho ô chọn: [id => "L-101 · Tên (12/15)"]. */
function open_class_options(?int $exceptId = null): array
{
    $rows = q_all("SELECT l.id, l.ma, l.ten, l.si_so_toi_da, l.loai,
                          (SELECT COUNT(*) FROM dang_ky d WHERE d.lop_hoc_id = l.id AND d.trang_thai = 'hieu_luc') si_so
                   FROM lop_hoc l WHERE l.trang_thai IN ('cho_lich','dang_hoc') AND l.id <> ? ORDER BY l.loai, l.ma", [$exceptId ?? 0]);
    $out = [];
    foreach ($rows as $r) {
        $out[$r['id']] = "{$r['ma']} · {$r['ten']} ({$r['si_so']}/{$r['si_so_toi_da']})"
            . ($r['loai'] === 'phu_dao' ? ' · phụ đạo' : '') . ($r['si_so'] >= $r['si_so_toi_da'] ? ' – đã đủ' : '');
    }
    return $out;
}

/* =====================================================================
   LỊCH HỌC: kiểm tra trùng phòng, giáo viên, lớp, học sinh
   Hai khoảng [s1,e1) và [s2,e2) chồng lấn khi s1 < e2 AND s2 < e1.
   ===================================================================== */

function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}

/** Lớp đang mở do giáo viên $gvId phụ trách, hoặc null. */
function my_class(?int $lopId, int $gvId): ?array
{
    if (!$lopId) return null;
    return q_one("SELECT * FROM lop_hoc WHERE id = ? AND giao_vien_id = ? AND trang_thai IN ('cho_lich','dang_hoc')", [$lopId, $gvId]);
}

/** Các lớp đang mở của giáo viên: [id => "L-101 · Tên"]. */
function my_class_options(int $gvId, ?string $loai = null): array
{
    $rows = q_all("SELECT id, ma, ten, loai FROM lop_hoc WHERE giao_vien_id = ? AND trang_thai IN ('cho_lich','dang_hoc')"
        . ($loai ? ' AND loai = ?' : '') . ' ORDER BY loai, ma', $loai ? [$gvId, $loai] : [$gvId]);
    $out = [];
    foreach ($rows as $r) $out[$r['id']] = "{$r['ma']} · {$r['ten']}" . ($r['loai'] === 'phu_dao' ? ' (phụ đạo)' : '');
    return $out;
}

function room_busy(int $phongId, string $ngay, string $s, string $e, ?int $except = null): ?array
{
    return q_one("SELECT b.ngay, b.gio_bat_dau, b.gio_ket_thuc, l.ma, l.ten FROM buoi_hoc b JOIN lop_hoc l ON l.id = b.lop_hoc_id
                  WHERE b.phong_hoc_id = ? AND b.ngay = ? AND b.gio_bat_dau < ? AND ? < b.gio_ket_thuc
                        AND b.trang_thai <> 'da_huy' AND b.id <> ? LIMIT 1", [$phongId, $ngay, $e, $s, $except ?? 0]);
}

function class_busy(int $lopId, string $ngay, string $s, string $e, ?int $except = null): ?array
{
    return q_one("SELECT ngay, gio_bat_dau, gio_ket_thuc FROM buoi_hoc
                  WHERE lop_hoc_id = ? AND ngay = ? AND gio_bat_dau < ? AND ? < gio_ket_thuc AND trang_thai <> 'da_huy' AND id <> ? LIMIT 1",
        [$lopId, $ngay, $e, $s, $except ?? 0]);
}

/** Học sinh của lớp $lopId đang có buổi ở lớp khác trùng khoảng thời gian. */
function students_busy(int $lopId, string $ngay, string $s, string $e, ?int $except = null): array
{
    return q_all("SELECT DISTINCT h.ma, h.ho_ten, l.ma ma_lop
                  FROM dang_ky d
                  JOIN dang_ky d2 ON d2.hoc_sinh_id = d.hoc_sinh_id AND d2.trang_thai = 'hieu_luc' AND d2.lop_hoc_id <> d.lop_hoc_id
                  JOIN buoi_hoc b ON b.lop_hoc_id = d2.lop_hoc_id AND b.ngay = ? AND b.gio_bat_dau < ? AND ? < b.gio_ket_thuc
                                 AND b.trang_thai <> 'da_huy' AND b.id <> ?
                  JOIN hoc_sinh h ON h.id = d.hoc_sinh_id JOIN lop_hoc l ON l.id = d2.lop_hoc_id
                  WHERE d.lop_hoc_id = ? AND d.trang_thai = 'hieu_luc' LIMIT 3", [$ngay, $e, $s, $except ?? 0, $lopId]);
}

/**
 * Kiểm tra một buổi học trước khi lưu. Trả về danh sách lỗi (rỗng = hợp lệ).
 * $seats: số chỗ cần (mặc định: sĩ số tối đa với lớp chính khóa, sĩ số hiện tại với lớp phụ đạo).
 */
function check_session(array $lop, int $gvId, int $phongId, string $ngay, string $s, string $e, ?int $except = null, ?int $seats = null): array
{
    $err = [];
    $when = valid_date($ngay) ? thu_ngay($ngay) . " {$s}–{$e}" : $ngay;
    if (!valid_date($ngay)) return ['Ngày học không hợp lệ.'];
    if (!valid_time($s) || !valid_time($e)) return ['Giờ học không hợp lệ (định dạng HH:MM).'];
    if ($s >= $e) return ['Giờ bắt đầu phải trước giờ kết thúc.'];
    if ($ngay < date('Y-m-d')) $err[] = "$when: không lập lịch cho ngày đã qua.";
    if ($lop['ngay_bat_dau'] && $ngay < $lop['ngay_bat_dau']) $err[] = "$when: trước ngày bắt đầu của lớp (" . fmt_date($lop['ngay_bat_dau']) . ').';
    if ($lop['ngay_ket_thuc'] && $ngay > $lop['ngay_ket_thuc']) $err[] = "$when: sau ngày kết thúc của lớp (" . fmt_date($lop['ngay_ket_thuc']) . ').';

    $room = q_one('SELECT ten, suc_chua, trang_thai FROM phong_hoc WHERE id = ?', [$phongId]);
    if (!$room) return array_merge($err, ['Phòng không hợp lệ.']);
    if ($room['trang_thai'] !== 'san_sang') $err[] = "Phòng {$room['ten']} đang bảo trì.";
    $seats ??= $lop['loai'] === 'phu_dao' ? class_size((int)$lop['id']) : (int)$lop['si_so_toi_da'];
    if ((int)$room['suc_chua'] < $seats) $err[] = "Phòng {$room['ten']} chỉ có {$room['suc_chua']} chỗ, lớp cần $seats.";

    if ($c = class_busy((int)$lop['id'], $ngay, $s, $e, $except)) $err[] = "$when: lớp đã có buổi " . fmt_time($c['gio_bat_dau']) . '–' . fmt_time($c['gio_ket_thuc']) . '.';
    if ($c = room_busy($phongId, $ngay, $s, $e, $except)) $err[] = "$when: phòng {$room['ten']} đã được lớp {$c['ma']} dùng (" . fmt_time($c['gio_bat_dau']) . '–' . fmt_time($c['gio_ket_thuc']) . ').';
    if ($c = teacher_busy($gvId, $ngay, $s, $e, $except)) $err[] = "$when: giáo viên đang dạy lớp {$c['ma']} (" . fmt_time($c['gio_bat_dau']) . '–' . fmt_time($c['gio_ket_thuc']) . ').';
    foreach (students_busy((int)$lop['id'], $ngay, $s, $e, $except) as $c) {
        $err[] = "$when: học sinh {$c['ma']} – {$c['ho_ten']} đang học lớp {$c['ma_lop']}.";
    }
    return $err;
}

/** Phòng sẵn sàng cho ô chọn. */
function room_options(): array
{
    return array_column(q_all("SELECT id, CONCAT(ten, ' (', suc_chua, ' chỗ)') t FROM phong_hoc WHERE trang_thai = 'san_sang' ORDER BY ten"), 't', 'id');
}

/** Danh sách đăng ký thuộc lớp tại một ngày (điểm danh theo đăng ký có hiệu lực ngày đó). */
function roster_on(int $lopId, string $ngay): array
{
    return q_all("SELECT d.id dk_id, h.id hs_id, h.ma, h.ho_ten FROM dang_ky d JOIN hoc_sinh h ON h.id = d.hoc_sinh_id
                  WHERE d.lop_hoc_id = ? AND d.ngay_hieu_luc <= ? AND (d.ngay_ket_thuc IS NULL OR d.ngay_ket_thuc > ?)
                  ORDER BY h.ho_ten", [$lopId, $ngay, $ngay]);
}

/* =====================================================================
   HỌC SINH: chỉ thấy buổi học nằm trong thời gian đăng ký có hiệu lực của mình
   ===================================================================== */

/** Buổi học của học sinh trong khoảng ngày [$from, $to]. */
function student_sessions(int $hsId, string $from, string $to, bool $withCancelled = false): array
{
    return q_all("SELECT b.*, l.ma ma_lop, l.ten ten_lop, l.loai, p.ten ten_phong, g.ho_ten ten_gv
                  FROM buoi_hoc b
                  JOIN dang_ky d ON d.lop_hoc_id = b.lop_hoc_id AND d.hoc_sinh_id = ?
                                 AND d.ngay_hieu_luc <= b.ngay AND (d.ngay_ket_thuc IS NULL OR d.ngay_ket_thuc > b.ngay)
                  JOIN lop_hoc l ON l.id = b.lop_hoc_id JOIN phong_hoc p ON p.id = b.phong_hoc_id JOIN giao_vien g ON g.id = b.giao_vien_id
                  WHERE b.ngay BETWEEN ? AND ?" . ($withCancelled ? '' : " AND b.trang_thai <> 'da_huy'") . "
                  ORDER BY b.ngay, b.gio_bat_dau", [$hsId, $from, $to]);
}
