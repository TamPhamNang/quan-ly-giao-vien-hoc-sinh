<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Core;

use PDO;
use PDOException;

enum RecordCode: string
{
    case Student = 'HS';
    case Teacher = 'GV';
    case Course = 'KH';
    case Room = 'PH';
    case ClassGroup = 'LOP';

    public function create(PDO $db, callable $insert): int
    {
        [$table,$column] = match ($this) {
            self::Student => ['hoc_sinh','ma_hoc_sinh'],
            self::Teacher => ['giao_vien','ma_giao_vien'],
            self::Course => ['khoa_hoc','ma_khoa_hoc'],
            self::Room => ['phong_hoc','ma_phong'],
            self::ClassGroup => ['lop_hoc','ma_lop'],
        };
        return Transaction::run($db, function () use ($db,$insert,$table,$column): int {
            $id = $insert('~'.bin2hex(random_bytes(12)));
            $code = $this->value.'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT);
            $query = $db->prepare("UPDATE $table SET $column=? WHERE id=?");
            try {
                $query->execute([$code,$id]);
            } catch (PDOException $error) {
                if ((int)($error->errorInfo[1] ?? 0)!==1062) {
                    throw $error;
                }
                // A legacy manually assigned code may already match this ID.
                $alternative = $code.'-'.strtoupper(bin2hex(random_bytes(2)));
                $query->execute([$alternative,$id]);
            }
            return $id;
        });
    }
}
