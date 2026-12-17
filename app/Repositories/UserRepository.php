<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    private static bool $columnsEnsured = false;

    public static function resetEnsured(): void
    {
        self::$columnsEnsured = false;
    }

    public function ensureAuthColumns(): void
    {
        if (self::$columnsEnsured) {
            return;
        }
        $pdo = Database::connection();
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        try {
            if ($driver === 'sqlite') {
                $cols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
                if (!in_array('phone', $cols, true)) {
                    $pdo->exec('ALTER TABLE users ADD COLUMN phone TEXT NULL');
                }
                if (!in_array('google_id', $cols, true)) {
                    $pdo->exec('ALTER TABLE users ADD COLUMN google_id TEXT NULL');
                }
                if (!in_array('avatar_url', $cols, true)) {
                    $pdo->exec('ALTER TABLE users ADD COLUMN avatar_url TEXT NULL');
                }
            } else {
                $cols = array_column($pdo->query('SHOW COLUMNS FROM users')->fetchAll(), 'Field');
                if (!in_array('phone', $cols, true)) {
                    $pdo->exec('ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL UNIQUE AFTER email');
                }
                if (!in_array('google_id', $cols, true)) {
                    $pdo->exec('ALTER TABLE users ADD COLUMN google_id VARCHAR(120) NULL UNIQUE AFTER phone');
                }
                if (!in_array('avatar_url', $cols, true)) {
                    $pdo->exec('ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500) NULL AFTER google_id');
                }
            }
        } catch (\Throwable) {
            // Ignore if columns already exist concurrently
        }
        self::$columnsEnsured = true;
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUsernameOrEmail(string $identifier): ?array
    {
        $this->ensureAuthColumns();
        $normalizedPhone = self::normalizePhone($identifier);
        $sql = 'SELECT * FROM users WHERE LOWER(username) = LOWER(:u) OR LOWER(email) = LOWER(:e)';
        $params = ['u' => $identifier, 'e' => $identifier];
        if ($normalizedPhone !== null) {
            $sql .= ' OR phone = :p';
            $params['p'] = $normalizedPhone;
        }
        $stmt = Database::connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByGoogleId(string $googleId): ?array
    {
        $this->ensureAuthColumns();
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE google_id = :gid LIMIT 1');
        $stmt->execute(['gid' => $googleId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByUsername(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE LOWER(username) = LOWER(:u)';
        $params = ['u' => $username];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = Database::connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function existsByEmail(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE LOWER(email) = LOWER(:e)';
        $params = ['e' => $email];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = Database::connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function existsByPhone(string $phone, ?int $excludeId = null): bool
    {
        $this->ensureAuthColumns();
        $sql = 'SELECT 1 FROM users WHERE phone = :p';
        $params = ['p' => $phone];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = Database::connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $this->ensureAuthColumns();
        $now = now_utc();
        $stmt = Database::connection()->prepare(
            'INSERT INTO users (username, full_name, email, phone, google_id, avatar_url, password_hash, role, enabled, created_at, updated_at)
             VALUES (:username, :full_name, :email, :phone, :google_id, :avatar_url, :password_hash, :role, :enabled, :created_at, :updated_at)'
        );
        $stmt->execute([
            'username' => $data['username'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'google_id' => $data['google_id'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
            'password_hash' => $data['password_hash'],
            'role' => $data['role'] ?? 'CUSTOMER',
            'enabled' => $data['enabled'] ?? 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function linkGoogleAccount(int $id, string $googleId, ?string $avatarUrl = null): void
    {
        $this->ensureAuthColumns();
        $stmt = Database::connection()->prepare(
            'UPDATE users SET google_id = :gid, avatar_url = COALESCE(:av, avatar_url), updated_at = :u WHERE id = :id'
        );
        $stmt->execute(['gid' => $googleId, 'av' => $avatarUrl, 'u' => now_utc(), 'id' => $id]);
    }

    public function updateProfile(int $id, string $fullName, string $email, ?string $phone = null): void
    {
        $this->ensureAuthColumns();
        $stmt = Database::connection()->prepare(
            'UPDATE users SET full_name = :f, email = :e, phone = :p, updated_at = :u WHERE id = :id'
        );
        $stmt->execute(['f' => $fullName, 'e' => $email, 'p' => $phone, 'u' => now_utc(), 'id' => $id]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET password_hash = :p, updated_at = :u WHERE id = :id'
        );
        $stmt->execute(['p' => $passwordHash, 'u' => now_utc(), 'id' => $id]);
    }

    public function setEnabled(int $id, bool $enabled): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET enabled = :en, updated_at = :u WHERE id = :id'
        );
        $stmt->execute(['en' => $enabled ? 1 : 0, 'u' => now_utc(), 'id' => $id]);
    }

    public function allWithStats(): array
    {
        $sql = 'SELECT u.*,
                       COALESCE(o.paid_orders, 0) AS paid_orders,
                       COALESCE(o.total_spent, 0) AS total_spent
                FROM users u
                LEFT JOIN (
                    SELECT user_id, COUNT(*) AS paid_orders, SUM(total) AS total_spent
                    FROM orders WHERE status = "PAID"
                    GROUP BY user_id
                ) o ON o.user_id = u.id
                ORDER BY u.created_at DESC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function countAll(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public static function normalizePhone(?string $raw): ?string
    {
        $digits = preg_replace('/[^0-9+]+/', '', trim((string) $raw)) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '+84')) {
            $digits = '0' . substr($digits, 3);
        } elseif (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0' . substr($digits, 2);
        }
        $digits = preg_replace('/\D+/', '', $digits) ?? '';
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return null;
        }
        return $digits;
    }
}
