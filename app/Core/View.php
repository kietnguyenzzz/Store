<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\CartRepository;
use App\Services\SettingService;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $viewFile = APP_PATH . '/Views/' . ltrim($template, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new AppException('Không tìm thấy template: ' . $template, 500);
        }

        $shared = self::sharedData();
        $vars = array_merge($shared, $data);

        $content = self::renderFile($viewFile, $vars);
        if ($layout === null) {
            return $content;
        }

        $layoutFile = APP_PATH . '/Views/' . ltrim($layout, '/') . '.php';
        if (!is_file($layoutFile)) {
            return $content;
        }
        $vars['content'] = $content;
        return self::renderFile($layoutFile, $vars);
    }

    public static function partial(string $partial, array $data = []): string
    {
        $file = APP_PATH . '/Views/' . ltrim($partial, '/') . '.php';
        if (!is_file($file)) {
            return '';
        }
        return self::renderFile($file, $data);
    }

    private static function renderFile(string $file, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    private static function sharedData(): array
    {
        $user = Auth::user();
        $cartCount = 0;
        $storeSettings = [];
        try {
            $settingService = new SettingService();
            $storeSettings = $settingService->publicSettings();
            if ($user !== null) {
                $cartCount = (new CartRepository())->countByUser((int) $user['id']);
            }
        } catch (\Throwable) {
            // Gracefully handle DB errors on error pages
        }

        return [
            'currentUser' => $user,
            'isAuthenticated' => $user !== null,
            'isAdmin' => $user !== null && ($user['role'] ?? '') === 'ADMIN',
            'cartCount' => $cartCount,
            'storeSettings' => $storeSettings,
            'flashSuccess' => Session::pullFlash('success'),
            'flashError' => Session::pullFlash('error'),
            'currentPath' => Request::capture()->path(),
        ];
    }
}
