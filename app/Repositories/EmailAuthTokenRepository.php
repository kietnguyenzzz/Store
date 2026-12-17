<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class EmailAuthTokenRepository
{
    private static bool $ensured = false;

    public function ensureTable(): void
    {
        if (self::$ensured) {
            return;
        }
        $pdo = Database::connection();
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS email_auth_tokens (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    email TEXT NOT NULL,
                    purpose TEXT NOT NULL DEFAULT \'LOGIN_OTP\',
                    code_hash TEXT NOT NULL,
                    expires_at TEXT NOT NULL,
                    attempts INTEGER NOT NULL DEFAULT 0,
                    consumed_at TEXT NULL,
                    created_at TEXT NOT NULL
                )'
            );
        } else {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS email_auth_tokens (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(160) NOT NULL,
                    purpose VARCHAR(30) NOT NULL DEFAULT \'LOGIN_OTP\',
                    code_hash VARCHAR(255) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
                    consumed_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    INDEX idx_email_auth_lookup (email, purpose, consumed_at, expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        }
        self::$ensured = true;
    }

    public static function resetEnsured(): void
    {
        self::$ensured = false;
    }

    public function invalidatePending(string $email, string $purpose): void
    {
        $this->ensureTable();
        $stmt = Database::connection()->prepare(
            'UPDATE email_auth_tokens SET consumed_at = :now WHERE LOWER(email) = LOWER(:email) AND purpose = :purpose AND consumed_at IS NULL'
        );
        $stmt->execute([
            'now' => now_utc(),
            'email' => $email,
            'purpose' => $purpose,
        ]);
    }

    public function create(string $email, string $purpose, string $codeHash, string $expiresAt): int
    {
        $this->ensureTable();
        $stmt = Database::connection()->prepare(
            'INSERT INTO email_auth_tokens (email, purpose, code_hash, expires_at, attempts, created_at)
             VALUES (:email, :purpose, :code_hash, :expires_at, 0, :created_at)'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'purpose' => $purpose,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt,
            'created_at' => now_utc(),
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function findLatestActive(string $email, string $purpose): ?array
    {
        $this->ensureTable();
        $stmt = Database::connection()->prepare(
            'SELECT * FROM email_auth_tokens
             WHERE LOWER(email) = LOWER(:email) AND purpose = :purpose AND consumed_at IS NULL
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'purpose' => $purpose,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function incrementAttempts(int $id): void
    {
        $this->ensureTable();
        $stmt = Database::connection()->prepare(
            'UPDATE email_auth_tokens SET attempts = attempts + 1 WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public function markConsumed(int $id): void
    {
        $this->ensureTable();
        $stmt = Database::connection()->prepare(
            'UPDATE email_auth_tokens SET consumed_at = :now WHERE id = :id'
        );
        $stmt->execute(['now' => now_utc(), 'id' => $id]);
    }
}
