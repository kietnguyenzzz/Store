<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ProductRepository
{
    private const PUBLIC_COLUMNS = 'p.id, p.category_id, p.product_code, p.name, p.slug, p.badge_text,
        p.short_description, p.description, p.features_text, p.requirements_text,
        p.tech_stack, p.tags, p.price, p.sale_price, p.version, p.changelog,
        p.license_type, p.thumbnail_url, p.gallery_json, p.demo_url, p.demo_admin_url,
        p.demo_credentials, p.docs_url, p.file_size, p.download_count, p.featured,
        p.active, p.created_at, p.updated_at,
        c.name AS category_name, c.slug AS category_slug,
        COALESCE(r.avg_rating, 0) AS avg_rating,
        COALESCE(r.review_count, 0) AS review_count';

    private const BASE_JOINS = 'FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        LEFT JOIN (
            SELECT product_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
            FROM reviews
            WHERE approved = 1
            GROUP BY product_id
        ) r ON r.product_id = p.id';

    public function searchPublic(array $filters, int $page = 1, int $perPage = 9): array
    {
        $where = ['p.active = 1', 'c.active = 1'];
        $params = [];

        if (!empty($filters['q'])) {
            $kw = '%' . mb_strtolower(trim((string) $filters['q'])) . '%';
            $where[] = '(LOWER(p.name) LIKE :q1 OR LOWER(p.product_code) LIKE :q2 OR LOWER(p.short_description) LIKE :q3 OR LOWER(p.tech_stack) LIKE :q4 OR LOWER(p.tags) LIKE :q5)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
            $params['q5'] = $kw;
        }
        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :cat_slug';
            $params['cat_slug'] = (string) $filters['category'];
        }
        if (!empty($filters['tech'])) {
            $where[] = 'LOWER(p.tech_stack) LIKE :tech';
            $params['tech'] = '%' . mb_strtolower(trim((string) $filters['tech'])) . '%';
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $where[] = 'COALESCE(p.sale_price, p.price) >= :min_p';
            $params['min_p'] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $where[] = 'COALESCE(p.sale_price, p.price) <= :max_p';
            $params['max_p'] = (float) $filters['max_price'];
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $orderSql = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'ORDER BY COALESCE(p.sale_price, p.price) ASC, p.created_at DESC',
            'price_desc' => 'ORDER BY COALESCE(p.sale_price, p.price) DESC, p.created_at DESC',
            'popular' => 'ORDER BY p.download_count DESC, p.created_at DESC',
            'rating' => 'ORDER BY avg_rating DESC, review_count DESC, p.created_at DESC',
            default => 'ORDER BY p.featured DESC, p.created_at DESC',
        };

        $pdo = Database::connection();
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p INNER JOIN categories c ON c.id = p.category_id {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT " . self::PUBLIC_COLUMNS . " " . self::BASE_JOINS . " {$whereSql} {$orderSql} LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findFeatured(int $limit = 6): array
    {
        $sql = "SELECT " . self::PUBLIC_COLUMNS . " " . self::BASE_JOINS . "
                WHERE p.active = 1 AND c.active = 1 AND p.featured = 1
                ORDER BY p.created_at DESC LIMIT " . max(1, $limit);
        return Database::connection()->query($sql)->fetchAll();
    }

    public function findLatest(int $limit = 6): array
    {
        $sql = "SELECT " . self::PUBLIC_COLUMNS . " " . self::BASE_JOINS . "
                WHERE p.active = 1 AND c.active = 1
                ORDER BY p.created_at DESC LIMIT " . max(1, $limit);
        return Database::connection()->query($sql)->fetchAll();
    }

    public function findRelated(int $categoryId, int $excludeId, int $limit = 3): array
    {
        $sql = "SELECT " . self::PUBLIC_COLUMNS . " " . self::BASE_JOINS . "
                WHERE p.active = 1 AND c.active = 1 AND p.category_id = :cid AND p.id != :eid
                ORDER BY p.featured DESC, p.download_count DESC LIMIT " . max(1, $limit);
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['cid' => $categoryId, 'eid' => $excludeId]);
        return $stmt->fetchAll();
    }

    public function findPublicBySlug(string $slug): ?array
    {
        $sql = "SELECT " . self::PUBLIC_COLUMNS . " " . self::BASE_JOINS . "
                WHERE p.slug = :slug AND p.active = 1 LIMIT 1";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPublicById(int $id): ?array
    {
        $sql = "SELECT " . self::PUBLIC_COLUMNS . " " . self::BASE_JOINS . "
                WHERE p.id = :id AND p.active = 1 LIMIT 1";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Internal/Admin use only — includes private file_path & external_download_url */
    public function findInternalById(int $id): ?array
    {
        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE p.id = :id LIMIT 1";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function allForAdmin(): array
    {
        $sql = "SELECT p.*, c.name AS category_name,
                       COALESCE(r.avg_rating, 0) AS avg_rating,
                       COALESCE(r.review_count, 0) AS review_count,
                       COALESCE(s.sales_count, 0) AS sales_count
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                LEFT JOIN (
                    SELECT product_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews GROUP BY product_id
                ) r ON r.product_id = p.id
                LEFT JOIN (
                    SELECT oi.product_id, COUNT(*) AS sales_count
                    FROM order_items oi
                    INNER JOIN orders o ON o.id = oi.order_id AND o.status = 'PAID'
                    GROUP BY oi.product_id
                ) s ON s.product_id = p.id
                ORDER BY p.created_at DESC";
        return Database::connection()->query($sql)->fetchAll();
    }

    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE UPPER(product_code) = UPPER(:code)';
        $params = ['code' => $code];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = Database::connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function existsBySlug(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE slug = :slug';
        $params = ['slug' => $slug];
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
        $now = now_utc();
        $stmt = Database::connection()->prepare(
            'INSERT INTO products (
                category_id, product_code, name, slug, badge_text, short_description, description,
                features_text, requirements_text, tech_stack, tags, price, sale_price, version,
                changelog, license_type, thumbnail_url, gallery_json, demo_url, demo_admin_url,
                demo_credentials, docs_url, file_path, file_original_name, file_size,
                external_download_url, download_count, featured, active, created_at, updated_at
            ) VALUES (
                :category_id, :product_code, :name, :slug, :badge_text, :short_description, :description,
                :features_text, :requirements_text, :tech_stack, :tags, :price, :sale_price, :version,
                :changelog, :license_type, :thumbnail_url, :gallery_json, :demo_url, :demo_admin_url,
                :demo_credentials, :docs_url, :file_path, :file_original_name, :file_size,
                :external_download_url, 0, :featured, :active, :created_at, :updated_at
            )'
        );
        $stmt->execute([
            'category_id' => $data['category_id'],
            'product_code' => $data['product_code'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'badge_text' => $data['badge_text'],
            'short_description' => $data['short_description'],
            'description' => $data['description'],
            'features_text' => $data['features_text'],
            'requirements_text' => $data['requirements_text'],
            'tech_stack' => $data['tech_stack'],
            'tags' => $data['tags'],
            'price' => $data['price'],
            'sale_price' => $data['sale_price'],
            'version' => $data['version'],
            'changelog' => $data['changelog'],
            'license_type' => $data['license_type'],
            'thumbnail_url' => $data['thumbnail_url'],
            'gallery_json' => $data['gallery_json'],
            'demo_url' => $data['demo_url'],
            'demo_admin_url' => $data['demo_admin_url'],
            'demo_credentials' => $data['demo_credentials'],
            'docs_url' => $data['docs_url'],
            'file_path' => $data['file_path'],
            'file_original_name' => $data['file_original_name'],
            'file_size' => $data['file_size'],
            'external_download_url' => $data['external_download_url'],
            'featured' => $data['featured'] ? 1 : 0,
            'active' => $data['active'] ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE products SET
                category_id = :category_id, product_code = :product_code, name = :name, slug = :slug,
                badge_text = :badge_text, short_description = :short_description, description = :description,
                features_text = :features_text, requirements_text = :requirements_text,
                tech_stack = :tech_stack, tags = :tags, price = :price, sale_price = :sale_price,
                version = :version, changelog = :changelog, license_type = :license_type,
                thumbnail_url = :thumbnail_url, gallery_json = :gallery_json, demo_url = :demo_url,
                demo_admin_url = :demo_admin_url, demo_credentials = :demo_credentials,
                docs_url = :docs_url, file_path = :file_path, file_original_name = :file_original_name,
                file_size = :file_size, external_download_url = :external_download_url,
                featured = :featured, active = :active, updated_at = :updated_at
            WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'category_id' => $data['category_id'],
            'product_code' => $data['product_code'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'badge_text' => $data['badge_text'],
            'short_description' => $data['short_description'],
            'description' => $data['description'],
            'features_text' => $data['features_text'],
            'requirements_text' => $data['requirements_text'],
            'tech_stack' => $data['tech_stack'],
            'tags' => $data['tags'],
            'price' => $data['price'],
            'sale_price' => $data['sale_price'],
            'version' => $data['version'],
            'changelog' => $data['changelog'],
            'license_type' => $data['license_type'],
            'thumbnail_url' => $data['thumbnail_url'],
            'gallery_json' => $data['gallery_json'],
            'demo_url' => $data['demo_url'],
            'demo_admin_url' => $data['demo_admin_url'],
            'demo_credentials' => $data['demo_credentials'],
            'docs_url' => $data['docs_url'],
            'file_path' => $data['file_path'],
            'file_original_name' => $data['file_original_name'],
            'file_size' => $data['file_size'],
            'external_download_url' => $data['external_download_url'],
            'featured' => $data['featured'] ? 1 : 0,
            'active' => $data['active'] ? 1 : 0,
            'updated_at' => now_utc(),
        ]);
    }

    public function toggleFlag(int $id, string $column): void
    {
        if (!in_array($column, ['active', 'featured'], true)) {
            return;
        }
        $stmt = Database::connection()->prepare(
            "UPDATE products SET {$column} = CASE WHEN {$column} = 1 THEN 0 ELSE 1 END, updated_at = :u WHERE id = :id"
        );
        $stmt->execute(['id' => $id, 'u' => now_utc()]);
    }

    public function incrementDownloadCount(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE products SET download_count = download_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function distinctTechTags(int $limit = 12): array
    {
        $rows = Database::connection()->query('SELECT tech_stack FROM products WHERE active = 1 AND tech_stack IS NOT NULL')->fetchAll();
        $counts = [];
        foreach ($rows as $row) {
            foreach (split_csv((string) $row['tech_stack']) as $tag) {
                $counts[$tag] = ($counts[$tag] ?? 0) + 1;
            }
        }
        arsort($counts);
        return array_slice(array_keys($counts), 0, $limit);
    }

    public function totalDownloads(): int
    {
        return (int) Database::connection()->query('SELECT COALESCE(SUM(download_count), 0) FROM products')->fetchColumn();
    }

    public function countActive(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM products WHERE active = 1')->fetchColumn();
    }

    public function hasOrderItems(int $id): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM order_items WHERE product_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function activeForSitemap(): array
    {
        return Database::connection()->query(
            'SELECT slug, updated_at FROM products WHERE active = 1 ORDER BY updated_at DESC'
        )->fetchAll();
    }
}
