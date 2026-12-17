<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepository;

final class Auth
{
    private const SESSION_KEY = 'auth_user_id';
    private static ?array $cachedUser = null;
    private static bool $resolved = false;

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set(self::SESSION_KEY, (int) $user['id']);
        self::$cachedUser = $user;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        self::$resolved = false;
        Session::destroy();
    }

    public static function resetCache(): void
    {
        self::$cachedUser = null;
        self::$resolved = false;
    }

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$cachedUser;
        }
        self::$resolved = true;
        $id = Session::get(self::SESSION_KEY);
        if (!$id) {
            return self::$cachedUser = null;
        }
        $user = (new UserRepository())->findById((int) $id);
        if (!$user || !(int) ($user['enabled'] ?? 0)) {
            Session::forget(self::SESSION_KEY);
            return self::$cachedUser = null;
        }
        return self::$cachedUser = $user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'ADMIN';
    }

    public static function requireAuth(?Request $request = null): array
    {
        $user = self::user();
        if ($user === null) {
            if ($request && $request->expectsJson()) {
                throw new AppException('Vui lòng đăng nhập để tiếp tục.', 401);
            }
            $next = $request ? $request->path() : '/';
            Session::flash('error', 'Vui lòng đăng nhập để truy cập trang này.');
            Response::redirect('/login?next=' . urlencode($next));
        }
        return $user;
    }

    public static function requireAdmin(?Request $request = null): array
    {
        $user = self::requireAuth($request);
        if (($user['role'] ?? '') !== 'ADMIN') {
            throw new AppException('Bạn không có quyền truy cập khu vực quản trị.', 403);
        }
        return $user;
    }
}
