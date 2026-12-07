<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Requests;

use PDO;
use SongKEdu\QuanTriTaiKhoan\Core\HttpException;

final class StudentRequestRepository
{
    public function __construct(private PDO $db) {}

    public function list(StudentRequestType $type, ?int $studentId = null): array
    {
        $sql = 'SELECT y.*, h.ma_hoc_sinh, h.ho_ten, t.ten_hien_thi AS nguoi_gui
            FROM yeu_cau y JOIN hoc_sinh h ON h.id = y.hoc_sinh_id
            JOIN tai_khoan t ON t.id = y.nguoi_gui_id WHERE y.loai = ?';
        $query = $this->db->prepare($sql . ($studentId === null ? '' : ' AND y.hoc_sinh_id = ?')
            . " ORDER BY (y.trang_thai = 'CHO_XU_LY') DESC, y.id DESC");
        $query->execute($studentId === null ? [$type->value] : [$type->value, $studentId]);
        return $query->fetchAll();
    }

    public function get(StudentRequestType $type, int $id, bool $lock = false): array
    {
        $query = $this->db->prepare('SELECT * FROM yeu_cau WHERE id = ? AND loai = ? AND hoc_sinh_id IS NOT NULL'
            . ($lock ? ' FOR UPDATE' : ''));
        $query->execute([$id, $type->value]);
        $row = $query->fetch() ?: throw new HttpException('Không tìm thấy yêu cầu.', 404);
        $row['payload'] = json_decode($row['noi_dung'], true, 512, JSON_THROW_ON_ERROR);
        return $row;
    }

    public function hasPending(StudentRequestType $type, int $studentId): bool
    {
        $query = $this->db->prepare("SELECT 1 FROM yeu_cau WHERE loai = ? AND hoc_sinh_id = ? AND trang_thai = 'CHO_XU_LY'");
        $query->execute([$type->value, $studentId]);
        return (bool) $query->fetchColumn();
    }

    public function create(StudentRequestType $type, int $studentId, int $senderId, array $payload): void
    {
        $query = $this->db->prepare('INSERT INTO yeu_cau (loai, hoc_sinh_id, nguoi_gui_id, noi_dung) VALUES (?, ?, ?, ?)');
        $query->execute([$type->value, $studentId, $senderId, json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }

    public function resolve(int $id, int $reviewer, bool $approved, ?string $reason): void
    {
        $query = $this->db->prepare('UPDATE yeu_cau SET trang_thai = ?, nguoi_xu_ly_id = ?,
            xu_ly_luc = CURRENT_TIMESTAMP, phan_hoi = ? WHERE id = ?');
        $query->execute([$approved ? 'DA_DUYET' : 'TU_CHOI', $reviewer, $reason, $id]);
    }
}
