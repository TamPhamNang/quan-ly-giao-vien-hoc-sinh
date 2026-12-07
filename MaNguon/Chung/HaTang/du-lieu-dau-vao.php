<?php
declare(strict_types=1);
namespace SongKEdu\QuanTriTaiKhoan\Core;

final class Input
{
    public static function check(bool $valid, string $message): void
    {
        if (!$valid) {
            throw new FormError($message);
        }
    }

    public static function text(mixed $value, string $label, int $max, bool $required = true): ?string
    {
        self::check($value === null || is_string($value), "$label không hợp lệ.");
        $value = trim($value ?? '');
        self::check(mb_check_encoding($value) && mb_strlen($value) <= $max && !str_contains($value, "\0"),
            "$label không hợp lệ hoặc dài quá $max ký tự.");
        self::check(!$required || $value !== '', "Hãy nhập $label.");
        return $value !== '' ? $value : null;
    }

    public static function number(mixed $value, string $label, int $min = 1, int $max = 999999999999999999): int
    {
        $number = is_string($value) || is_int($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        self::check($number !== false && $number >= $min && $number <= $max, "$label không hợp lệ.");
        return $number;
    }

    public static function date(mixed $value, bool $future = false): string
    {
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        self::check($date !== false && $date->format('Y-m-d') === $value && $value >= '1000-01-01'
            && (!$future || $value >= date('Y-m-d')), 'Ngày không hợp lệ hoặc đã qua.');
        return $value;
    }

    public static function datetime(mixed $value): string
    {
        $time = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value) : false;
        self::check($time !== false && $time->format('Y-m-d\TH:i') === $value && $value >= '1000-01-01',
            'Ngày giờ không hợp lệ.');
        return $time->format('Y-m-d H:i:s');
    }

    public static function decimal(mixed $value, int $min, int $max, int $digits, bool $optional = false): ?string
    {
        if ($optional && ($value === null || $value === '')) {
            return null;
        }
        self::check(is_string($value) && preg_match('/^\d{1,3}(?:\.\d{1,' . $digits . '})?$/D', $value) === 1
            && (float) $value >= $min && (float) $value <= $max, "Nhập điểm từ $min đến $max, tối đa $digits chữ số thập phân.");
        return $value;
    }
}
