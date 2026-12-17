<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SettingRepository
{
    public function all(): array
    {
        $rows = Database::connection()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public function upsert(string $key, ?string $value): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT 1 FROM settings WHERE setting_key = :k LIMIT 1');
        $stmt->execute(['k' => $key]);
        if ($stmt->fetchColumn()) {
            $upd = $pdo->prepare('UPDATE settings SET setting_value = :v, updated_at = :u WHERE setting_key = :k');
            $upd->execute(['k' => $key, 'v' => $value, 'u' => now_utc()]);
            return;
        }
        $ins = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :u)');
        $ins->execute(['k' => $key, 'v' => $value, 'u' => now_utc()]);
    }
}
