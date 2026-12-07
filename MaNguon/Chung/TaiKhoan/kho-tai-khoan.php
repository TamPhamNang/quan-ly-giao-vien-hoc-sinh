<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Accounts;

use PDO;

final class AccountRepository
{
    public function __construct(private PDO $db) {}

    public function activeByLogin(string $login): ?array
    {
        $query = $this->db->prepare("SELECT id, ten_hien_thi, vai_tro, hoc_sinh_id, giao_vien_id, can_doi_mat_khau, mat_khau_bam FROM tai_khoan
            WHERE ten_dang_nhap = ? AND trang_thai = 'HOAT_DONG'");
        $query->execute([$login]);
        return $query->fetch() ?: null;
    }

    public function activeById(int $id): ?array
    {
        $query = $this->db->prepare("SELECT id, ten_hien_thi, vai_tro, hoc_sinh_id, giao_vien_id, can_doi_mat_khau, mat_khau_bam FROM tai_khoan
            WHERE id = ? AND trang_thai = 'HOAT_DONG'");
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function createStudent(int $studentId, string $name, string $login, string $hash): void
    {
        $query = $this->db->prepare("INSERT INTO tai_khoan
            (ten_dang_nhap, mat_khau_bam, ten_hien_thi, vai_tro, hoc_sinh_id) VALUES (?, ?, ?, 'HOC_SINH', ?)");
        $query->execute([$login, $hash, $name, $studentId]);
    }
}
