<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public static function hit(string $key, int $maxAttempts = 8, int $decaySeconds = 300): void
    {
        $bucket = self::read($key);
        $now = time();
        $attempts = array_values(array_filter($bucket, static fn(int $ts): bool => ($now - $ts) < $decaySeconds));
        if (count($attempts) >= $maxAttempts) {
            $wait = $decaySeconds - ($now - $attempts[0]);
            throw new AppException('Bạn thao tác quá nhanh. Vui lòng thử lại sau ' . max(1, (int) ceil($wait / 60)) . ' phút.', 429);
        }
        $attempts[] = $now;
        self::write($key, $attempts);
    }

    public static function clear(string $key): void
    {
        $file = self::path($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function read(string $key): array
    {
        $file = self::path($key);
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($file), true);
        return is_array($data) ? array_map('intval', $data) : [];
    }

    private static function write(string $key, array $timestamps): void
    {
        $dir = STORAGE_PATH . '/logs/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(self::path($key), json_encode($timestamps), LOCK_EX);
    }

    private static function path(string $key): string
    {
        return STORAGE_PATH . '/logs/ratelimit/' . hash('sha256', $key) . '.json';
    }
}
