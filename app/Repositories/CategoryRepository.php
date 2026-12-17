<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CategoryRepository
{
    public function activeWithCounts(): array
    {
        $sql = 'SELECT c.*, COUNT(p.id) AS product_count
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id AND p.active = 1
                WHERE c.active = 1
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.name ASC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function allWithCounts(): array
    {
        $sql = 'SELECT c.*, COUNT(p.id) AS product_count
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.created_at DESC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $now = now_utc();
        $stmt = Database::connection()->prepare(
            'INSERT INTO categories (name, slug, description, icon, sort_order, active, created_at, updated_at)
             VALUES (:name, :slug, :description, :icon, :sort_order, :active, :c, :u)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? 'code',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => isset($data['active']) ? ($data['active'] ? 1 : 0) : 1,
            'c' => $now,
            'u' => $now,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE categories
             SET name = :name, slug = :slug, description = :description, icon = :icon,
                 sort_order = :sort_order, active = :active, updated_at = :u
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? 'code',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => $data['active'] ? 1 : 0,
            'u' => now_utc(),
        ]);
    }

    public function toggleActive(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE categories SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END, updated_at = :u WHERE id = :id'
        );
        $stmt->execute(['id' => $id, 'u' => now_utc()]);
    }

    public function countProducts(int $id): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
