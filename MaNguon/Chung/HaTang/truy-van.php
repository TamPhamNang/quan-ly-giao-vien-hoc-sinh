<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Core;

final class Queries
{
    public function __construct(public readonly \PDO $db) {}

    public function run(string $sql, array $args = []): \PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($args);
        return $query;
    }

    public function all(string $sql, array $args = []): array
    {
        return $this->run($sql, $args)->fetchAll();
    }

    public function row(string $sql, array $args = [], string $message = 'Không tìm thấy dữ liệu.'): array
    {
        return $this->run($sql, $args)->fetch() ?: throw new HttpException($message, 404);
    }

    public function scalar(string $sql, array $args = []): mixed
    {
        return $this->run($sql, $args)->fetchColumn();
    }

    public function id(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function atomic(callable $work): mixed
    {
        return Transaction::run($this->db, $work);
    }
}
