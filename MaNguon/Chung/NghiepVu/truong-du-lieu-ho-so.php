<?php
declare(strict_types=1);

namespace SongKEdu\GiaoVienHocSinh\Profiles;

use SongKEdu\QuanTriTaiKhoan\Core\FormError;

final class StudentFields
{
    public const CONTACT = ['dien_thoai', 'email', 'dia_chi'];
    public const PROTECTED = ['ho_ten', 'ngay_sinh', 'ten_dai_dien', 'sdt_dai_dien'];
    public const FIELDS = [
        'ma_hoc_sinh' => ['Mã học sinh', 30, true, 'text'],
        'ho_ten' => ['Họ tên', 100, true, 'text'],
        'ngay_sinh' => ['Ngày sinh', 10, true, 'date'],
        'dien_thoai' => ['Số điện thoại cá nhân', 20, true, 'tel'],
        'email' => ['Email', 254, false, 'email'],
        'dia_chi' => ['Địa chỉ', 255, false, 'text'],
        'ten_dai_dien' => ['Họ tên người đại diện', 100, false, 'text'],
        'sdt_dai_dien' => ['Số điện thoại người đại diện', 20, false, 'tel'],
    ];

    public static function validate(array $input, array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            [$label, $limit, $required, $type] = self::FIELDS[$key];
            $raw = array_key_exists($key, $input) ? $input[$key] : null;
            $value = is_string($raw) ? trim($raw) : '';
            if (($raw !== null && !is_string($raw)) || !mb_check_encoding($value, 'UTF-8')
                || mb_strlen($value) > $limit || ($required && $value === '')) {
                throw new FormError($label . ' không hợp lệ.');
            }
            if ($value !== '') {
                $valid = match ($type) {
                    'date' => self::validDate($value),
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                    'tel' => preg_match('/^\+?[0-9][0-9 .()-]*$/D', $value) === 1
                        && strlen(preg_replace('/\D/', '', $value)) >= 7,
                    default => true,
                };
                if (!$valid) {
                    throw new FormError($label . ' không hợp lệ.');
                }
            }
            $result[$key] = $value === '' ? null : $value;
        }
        return $result;
    }

    private static function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value
            && $value >= '1000-01-01' && $value <= date('Y-m-d');
    }
}
