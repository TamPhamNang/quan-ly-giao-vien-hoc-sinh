<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Profiles;

use PDO;
use SongKEdu\QuanTriTaiKhoan\Core\RecordCode;
use SongKEdu\QuanTriTaiKhoan\Core\Transaction;

final class StudentService
{
    public function __construct(private PDO $db, private StudentRepository $students) {}

    public function save(?int $id, array $input): int
    {
        $keys = array_keys(StudentFields::FIELDS);
        $fields = StudentFields::validate($input, array_values(array_diff($keys,['ma_hoc_sinh'])));
        if ($id === null) {
            return RecordCode::Student->create($this->db,
                fn (string $code): int => $this->students->create(['ma_hoc_sinh'=>$code]+$fields));
        }
        Transaction::run($this->db, function () use ($id, $fields): void {
            $this->students->get($id, true);
            $this->students->update($id, $fields);
        });
        return $id;
    }

    public function updateContact(int $id, array $input): void
    {
        $this->students->get($id);
        $this->students->update($id, StudentFields::validate($input, StudentFields::CONTACT));
    }
}
