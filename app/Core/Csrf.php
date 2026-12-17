<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    public static function verify(?string $provided): bool
    {
        $expected = Session::get(self::KEY);
        if (!is_string($expected) || !is_string($provided) || $provided === '') {
            return false;
        }
        return hash_equals($expected, $provided);
    }

    public static function requireValid(Request $request): void
    {
        $token = $request->input('_csrf') ?? $request->header('X-CSRF-Token');
        if (!self::verify(is_string($token) ? $token : null)) {
            throw new AppException('Phiên làm việc đã hết hạn hoặc mã bảo mật CSRF không hợp lệ. Vui lòng thử lại.', 419);
        }
    }
}
