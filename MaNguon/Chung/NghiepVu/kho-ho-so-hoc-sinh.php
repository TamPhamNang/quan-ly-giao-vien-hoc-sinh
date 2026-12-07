<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Profiles;

use PDO;
use SongKEdu\QuanTriTaiKhoan\Core\HttpException;

final class StudentRepository
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        return $this->db->query('SELECT h.id, h.ma_hoc_sinh, h.ho_ten, h.dien_thoai, t.ten_dang_nhap
            FROM hoc_sinh h LEFT JOIN tai_khoan t ON t.hoc_sinh_id = h.id
            ORDER BY h.ho_ten, h.id')->fetchAll();
    }

    public function get(int $id, bool $lock = false): array
    {
        $query = $this->db->prepare('SELECT * FROM hoc_sinh WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''));
        $query->execute([$id]);
        return $query->fetch() ?: throw new HttpException('Không tìm thấy hồ sơ học sinh.', 404);
    }

    public function account(int $id): ?array
    {
        $query = $this->db->prepare('SELECT ten_dang_nhap, trang_thai FROM tai_khoan WHERE hoc_sinh_id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $columns = implode(', ', array_keys(StudentFields::FIELDS));
        $query = $this->db->prepare('INSERT INTO hoc_sinh (' . $columns . ') VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $columns = array_keys($data);
        if (array_diff($columns, array_keys(StudentFields::FIELDS))) {
            throw new \LogicException('Unexpected student fields.');
        }
        $set = implode(', ', array_map(static fn (string $column) => $column . ' = ?', $columns));
        $query = $this->db->prepare('UPDATE hoc_sinh SET ' . $set . ' WHERE id = ?');
        $query->execute([...array_values($data), $id]);
        if (isset($data['ho_ten'])) {
            $query = $this->db->prepare('UPDATE tai_khoan SET ten_hien_thi = ? WHERE hoc_sinh_id = ?');
            $query->execute([$data['ho_ten'], $id]);
        }
    }
}
