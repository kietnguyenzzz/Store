<?php
use App\Core\View;
?>
<section class="page">
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <span class="code-pill">SOURCE CODE CATALOG</span>
                <h1 style="margin:6px 0 4px;">Kho mã nguồn</h1>
                <div class="muted">Tìm thấy <strong><?= (int) $result['total'] ?></strong> bộ mã nguồn sẵn sàng triển khai.</div>
            </div>
            <?php if ($filters['q'] || $filters['category'] || $filters['tech'] || $filters['min_price'] !== '' || $filters['max_price'] !== ''): ?>
                <a href="/store" class="btn btn-ghost btn-sm">✕ Xóa bộ lọc</a>
            <?php endif; ?>
        </div>

        <form method="get" action="/store" class="card card-body" style="margin-bottom:28px;">
            <div class="grid grid-4" style="gap:14px;">
                <div class="field">
                    <label for="q">Từ khóa / Mã SP</label>
                    <input id="q" name="q" class="input" value="<?= e($filters['q']) ?>" placeholder="ShopKey, SaaS, VietQR...">
                </div>
                <div class="field">
                    <label for="category">Danh mục</label>
                    <select id="category" name="category" class="input">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?> (<?= (int) $cat['product_count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tech">Công nghệ (Tech Stack)</label>
                    <select id="tech" name="tech" class="input">
                        <option value="">Tất cả công nghệ</option>
                        <?php foreach ($techTags as $tag): ?>
                            <option value="<?= e($tag) ?>" <?= strcasecmp($filters['tech'], $tag) === 0 ? 'selected' : '' ?>><?= e($tag) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="sort">Sắp xếp</label>
                    <select id="sort" name="sort" class="input">
                        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Nổi bật & Mới nhất</option>
                        <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Lượt tải nhiều nhất</option>
                        <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
                        <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                    </select>
                </div>
            </div>
            <div class="between" style="margin-top:14px;">
                <div class="flex flex-wrap" style="gap:10px;">
                    <input type="number" name="min_price" class="input" style="width:155px;" value="<?= e($filters['min_price']) ?>" placeholder="Giá từ (₫)" min="0">
                    <input type="number" name="max_price" class="input" style="width:155px;" value="<?= e($filters['max_price']) ?>" placeholder="Đến (₫)" min="0">
                </div>
                <button type="submit" class="btn btn-primary">Áp dụng bộ lọc</button>
            </div>
        </form>

        <?php if (empty($result['items'])): ?>
            <div class="card card-body" style="text-align:center; padding:48px 24px;">
                <h3 style="margin:0 0 8px;">Không tìm thấy mã nguồn phù hợp</h3>
                <p class="muted" style="margin:0 0 18px;">Hãy thử đổi từ khóa hoặc xóa bớt điều kiện lọc.</p>
                <a href="/store" class="btn btn-secondary">Xem tất cả mã nguồn</a>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($result['items'] as $product): ?>
                    <?= View::partial('partials/product-card', ['product' => $product]) ?>
                <?php endforeach; ?>
            </div>

            <?= View::partial('partials/pagination', [
                'page' => $result['page'],
                'totalPages' => $result['total_pages'],
                'baseQuery' => array_filter($filters, static fn($v) => $v !== ''),
            ]) ?>
        <?php endif; ?>
    </div>
</section>
