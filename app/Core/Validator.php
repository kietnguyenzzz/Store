<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function requireNonEmpty(string $value, string $label, int $maxLen = 255): string
    {
        $v = trim($value);
        if ($v === '') {
            throw new AppException($label . ' không được để trống.', 422);
        }
        if (mb_strlen($v) > $maxLen) {
            throw new AppException($label . ' không được vượt quá ' . $maxLen . ' ký tự.', 422);
        }
        return $v;
    }

    public static function email(string $value): string
    {
        $v = strtolower(trim($value));
        if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
            throw new AppException('Địa chỉ email không hợp lệ.', 422);
        }
        return $v;
    }

    public static function username(string $value): string
    {
        $v = trim($value);
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $v)) {
            throw new AppException('Tên đăng nhập phải từ 3–40 ký tự (chữ, số, _, ., -).', 422);
        }
        return $v;
    }

    public static function optionalUrl(?string $value, string $label): ?string
    {
        $v = trim((string) ($value ?? ''));
        if ($v === '') {
            return null;
        }
        if (str_starts_with($v, '/')) {
            return $v;
        }
        if (!filter_var($v, FILTER_VALIDATE_URL)) {
            throw new AppException($label . ' phải là một URL hợp lệ (https://...).', 422);
        }
        $scheme = strtolower((string) parse_url($v, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new AppException($label . ' chỉ chấp nhận giao thức http hoặc https.', 422);
        }
        return $v;
    }

    public static function positiveNumber(mixed $value, string $label): float
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            throw new AppException($label . ' phải lớn hơn 0.', 422);
        }
        return round((float) $value, 2);
    }

    public static function optionalPositiveNumber(mixed $value, string $label): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        return self::positiveNumber($value, $label);
    }
}
