<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Session;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('format_vnd')) {
    function format_vnd(float|int|string|null $amount): string
    {
        $num = (float) ($amount ?? 0);
        return number_format($num, 0, ',', '.') . '₫';
    }
}

if (!function_exists('effective_price')) {
    function effective_price(array $product): float
    {
        $price = (float) ($product['price'] ?? 0);
        $sale = isset($product['sale_price']) && $product['sale_price'] !== null && $product['sale_price'] !== ''
            ? (float) $product['sale_price']
            : null;
        if ($sale !== null && $sale > 0 && $sale < $price) {
            return $sale;
        }
        return $price;
    }
}

if (!function_exists('has_discount')) {
    function has_discount(array $product): bool
    {
        return effective_price($product) < (float) ($product['price'] ?? 0);
    }
}

if (!function_exists('discount_percent')) {
    function discount_percent(array $product): int
    {
        $price = (float) ($product['price'] ?? 0);
        if ($price <= 0) {
            return 0;
        }
        $eff = effective_price($product);
        if ($eff >= $price) {
            return 0;
        }
        return (int) round((($price - $eff) / $price) * 100);
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
            'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a','Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
            'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
            'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
            'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o','Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
            'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u','Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
            'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Đ'=>'d',
        ];
        $text = strtr(trim($text), $map);
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'item-' . bin2hex(random_bytes(3));
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        $old = Session::getOldInput();
        return (string) ($old[$key] ?? $default);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim(Env::get('APP_URL', ''), '/');
        if ($path === '' || $path === '/') {
            return $base !== '' ? $base . '/' : '/';
        }
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('full_url')) {
    function full_url(string $path = ''): string
    {
        $base = rtrim(Env::get('APP_URL', 'http://127.0.0.1:8000'), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        $file = PUBLIC_PATH . '/assets/' . $clean;
        $ver = is_file($file) ? ('?v=' . filemtime($file)) : '';
        return '/assets/' . $clean . $ver;
    }
}

if (!function_exists('now_utc')) {
    function now_utc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $datetime): string
    {
        if (!$datetime) {
            return '—';
        }
        $ts = strtotime($datetime . ' UTC');
        if ($ts === false) {
            return $datetime;
        }
        return date('d/m/Y H:i', $ts + 7 * 3600);
    }
}

if (!function_exists('split_csv')) {
    function split_csv(?string $csv): array
    {
        if (!$csv) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $csv)), static fn(string $v): bool => $v !== ''));
    }
}

if (!function_exists('format_bytes')) {
    function format_bytes(?int $bytes): string
    {
        if (!$bytes || $bytes <= 0) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }
}

if (!function_exists('order_status_meta')) {
    function order_status_meta(string $status): array
    {
        return match ($status) {
            'PAID' => ['label' => 'Đã thanh toán', 'class' => 'badge-success'],
            'PENDING_PAYMENT' => ['label' => 'Chờ thanh toán', 'class' => 'badge-warning'],
            'EXPIRED' => ['label' => 'Hết hạn', 'class' => 'badge-muted'],
            'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'badge-danger'],
            'REFUNDED' => ['label' => 'Đã hoàn tiền', 'class' => 'badge-info'],
            default => ['label' => $status, 'class' => 'badge-muted'],
        };
    }
}

if (!function_exists('app_log')) {
    function app_log(string $channel, string $message, array $context = []): void
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] [%s] %s %s\n",
            gmdate('Y-m-d H:i:s'),
            strtoupper($channel),
            $message,
            $context === [] ? '' : json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        @file_put_contents($dir . '/' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('svg_icon')) {
    function svg_icon(string $name, int $size = 18): string
    {
        $paths = [
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/>',
            'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2.5 3.5h2.7l2.2 11a1.5 1.5 0 0 0 1.5 1.2h9.2a1.5 1.5 0 0 0 1.45-1.15L21 7.5H6.2"/>',
            'eye' => '<path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
            'arrow-right' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
            'check' => '<path d="m5 12.5 4.2 4.2L19 7"/>',
            'star' => '<path d="m12 2.8 2.8 5.68 6.27.91-4.53 4.42 1.07 6.24L12 17.1l-5.61 2.95 1.07-6.24L2.93 9.39l6.27-.91L12 2.8Z"/>',
            'download' => '<path d="M12 4v11m0 0-4-4m4 4 4-4M4 19h16"/>',
            'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.7 7.5 9.8 4.3-1.1 7.5-5.2 7.5-9.8V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
            'code' => '<path d="m8 8-4 4 4 4m8-8 4 4-4 4m-5 2 2-12"/>',
            'zap' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
            'layers' => '<path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Z"/><path d="m3 12 9 4.5 9-4.5M3 16.5 12 21l9-4.5"/>',
            'support' => '<path d="M4 12a8 8 0 0 1 16 0v5a2 2 0 0 1-2 2h-2v-6h4M4 12v5a2 2 0 0 0 2 2h2v-6H4"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>',
            'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m11 12 9-9m-2 2 2.5 2.5M15 8l2 2"/>',
        ];
        $d = $paths[$name] ?? $paths['code'];
        return sprintf(
            '<svg class="cv-icon" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
            $size,
            $size,
            $d
        );
    }
}
