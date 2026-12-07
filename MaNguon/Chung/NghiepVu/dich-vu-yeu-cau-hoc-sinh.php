<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Requests;

use PDO;
use PDOException;
use SongKEdu\QuanTriTaiKhoan\Core\FormError;
use SongKEdu\QuanTriTaiKhoan\Core\Queries;
use SongKEdu\HocVu\Audit\Audit;
use SongKEdu\QuanTriTaiKhoan\Core\Transaction;
use SongKEdu\QuanTriTaiKhoan\Accounts\AccountRepository;
use SongKEdu\GiaoVienHocSinh\Profiles\StudentFields;
use SongKEdu\GiaoVienHocSinh\Profiles\StudentRepository;

final class StudentRequestService
{
    public function __construct(
        private PDO $db,
        private StudentRepository $students,
        private StudentRequestRepository $requests,
        private AccountRepository $accounts,
    ) {}

    public function requestAccount(int $studentId, int $sender): void
    {
        Transaction::run($this->db, function () use ($studentId, $sender): void {
            $this->students->get($studentId, true);
            $this->checkAvailable(StudentRequestType::Account, $studentId);
            if ($this->students->account($studentId) !== null) {
                throw new FormError('Hồ sơ này đã có tài khoản.');
            }
            $this->requests->create(StudentRequestType::Account, $studentId, $sender, ['vai_tro' => 'HOC_SINH']);
        });
    }

    public function requestProfile(int $studentId, int $sender, array $input): void
    {
        $desired = StudentFields::validate($input, StudentFields::PROTECTED);
        $note = self::note($input['note'] ?? '', false);
        Transaction::run($this->db, function () use ($studentId, $sender, $desired, $note, $input): void {
            $profile = $this->students->get($studentId, true);
            if (!is_string($input['profile_version'] ?? null)
                || !hash_equals(self::profileVersion($profile), $input['profile_version'])) {
                throw new FormError('Hồ sơ vừa thay đổi. Hãy tải lại biểu mẫu trước khi gửi.');
            }
            $this->checkAvailable(StudentRequestType::Profile, $studentId);
            $before = $changes = [];
            foreach ($desired as $field => $value) {
                $current = $profile[$field] === '' ? null : $profile[$field];
                if ($current !== $value) {
                    $before[$field] = $current;
                    $changes[$field] = $value;
                }
            }
            if (!$changes) {
                throw new FormError('Hãy thay đổi ít nhất một thông tin trước khi gửi.');
            }
            $this->requests->create(StudentRequestType::Profile, $studentId, $sender, [
                'before' => $before, 'changes' => $changes, 'note' => $note,
            ]);
        });
    }

    public static function profileVersion(array $profile): string
    {
        return hash('sha256', json_encode(array_intersect_key($profile, array_flip(StudentFields::PROTECTED)), JSON_THROW_ON_ERROR));
    }

    public function review(StudentRequestType $type, int $id, int $reviewer, array $input): void
    {
        $decision = $input['decision'] ?? null;
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new FormError('Hãy chọn cách xử lý yêu cầu.');
        }
        $approved = $decision === 'approve';
        $reason = self::note($input['reason'] ?? '', !$approved);
        $snapshot = $this->requests->get($type, $id);
        Transaction::run($this->db, function () use ($type, $id, $reviewer, $input, $approved, $reason, $snapshot): void {
            $student = $this->students->get((int) $snapshot['hoc_sinh_id'], true);
            $request = $this->requests->get($type, $id, true);
            if ($request['trang_thai'] !== 'CHO_XU_LY') {
                throw new FormError('Yêu cầu này đã được xử lý.');
            }
            if ($approved) {
                if ($type === StudentRequestType::Account) {
                    $this->issueAccount($student, $input);
                } else {
                    $this->applyProfile($student, $request['payload']);
                }
            }
            $this->requests->resolve($id, $reviewer, $approved, $reason);
            Audit::write(new Queries($this->db),$reviewer,$approved?'DUYET_YEU_CAU':'TU_CHOI_YEU_CAU','yeu_cau',$id,$reason);
        });
    }

    private function checkAvailable(StudentRequestType $type, int $studentId): void
    {
        if ($this->requests->hasPending($type, $studentId)) {
            throw new FormError('Hồ sơ này đã có yêu cầu cùng loại đang chờ xử lý.');
        }
    }

    private function issueAccount(array $student, array $input): void
    {
        $login = is_string($input['username'] ?? null) ? trim($input['username']) : '';
        $password = $input['password'] ?? null;
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,49}$/D', $login)) {
            throw new FormError('Tên đăng nhập cần từ 3 đến 50 ký tự, dùng chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang.');
        }
        if (!is_string($password) || !mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 8
            || strlen($password) > 72 || str_contains($password, "\0") || trim($password) === '') {
            throw new FormError('Mật khẩu cần ít nhất 8 ký tự và tối đa 72 byte.');
        }
        $id = (int) $student['id'];
        if ($this->students->account($id) !== null) {
            throw new FormError('Hồ sơ này đã có tài khoản.');
        }
        try {
            $this->accounts->createStudent($id, $student['ho_ten'], $login, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new FormError('Tên đăng nhập đã tồn tại hoặc hồ sơ đã có tài khoản.');
            }
            throw $error;
        }
    }

    private function applyProfile(array $student, array $payload): void
    {
        $changes = $payload['changes'] ?? [];
        if (!$changes || array_diff(array_keys($changes), StudentFields::PROTECTED)) {
            throw new FormError('Yêu cầu không có nội dung cập nhật hợp lệ.');
        }
        foreach ($changes as $field => $value) {
            if (($student[$field] === '' ? null : $student[$field]) !== ($payload['before'][$field] ?? null)) {
                throw new FormError('Thông tin gốc đã thay đổi. Hãy từ chối yêu cầu này để học sinh gửi lại.');
            }
        }
        $fields = StudentFields::validate($changes, array_keys($changes));
        $this->students->update((int) $student['id'], $fields);
    }

    private static function note(mixed $input, bool $required): ?string
    {
        if (!is_string($input) || !mb_check_encoding($input, 'UTF-8') || mb_strlen(trim($input)) > 500) {
            throw new FormError('Ghi chú tối đa 500 ký tự.');
        }
        $value = trim($input);
        if ($required && $value === '') {
            throw new FormError('Hãy nhập lý do từ chối.');
        }
        return $value === '' ? null : $value;
    }
}
