<?php
$effPrice = effective_price($product);
$hasSale = has_discount($product);
$techs = array_slice(split_csv($product['tech_stack'] ?? ''), 0, 3);
?>
<article class="card card-hover product-card">
    <a class="product-thumb" href="/source/<?= e($product['slug']) ?>">
        <?php if (!empty($product['thumbnail_url'])): ?>
            <img src="<?= e($product['thumbnail_url']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
        <?php else: ?>
            <div class="thumb-placeholder">
                <div class="code-big"><?= e($product['product_code']) ?></div>
                <div class="sub">v<?= e($product['version'] ?? '1.0.0') ?> · <?= e($product['category_name'] ?? 'Source Code') ?></div>
            </div>
        <?php endif; ?>
        <span class="thumb-cat-pill"><?= e($product['category_name'] ?? 'Mã nguồn') ?></span>
        <?php if (!empty($product['badge_text'])): ?>
            <span class="thumb-badge-pill"><?= e($product['badge_text']) ?></span>
        <?php elseif ($hasSale): ?>
            <span class="thumb-badge-pill">-<?= discount_percent($product) ?>%</span>
        <?php endif; ?>
    </a>

    <div class="product-body">
        <div class="between">
            <span class="code-pill"><?= e($product['product_code']) ?></span>
            <span class="xs muted product-meta-line">
                <?= svg_icon('star', 13) ?> <?= number_format((float) ($product['avg_rating'] ?? 0), 1) ?> (<?= (int) ($product['review_count'] ?? 0) ?>)
                · <?= svg_icon('download', 13) ?> <?= (int) ($product['download_count'] ?? 0) ?>
            </span>
        </div>

        <h3 class="product-title">
            <a href="/source/<?= e($product['slug']) ?>"><?= e($product['name']) ?></a>
        </h3>

        <p class="product-desc"><?= e($product['short_description'] ?: $product['description']) ?></p>

        <?php if ($techs !== []): ?>
            <div class="flex flex-wrap" style="gap:6px;">
                <?php foreach ($techs as $t): ?>
                    <span class="tech-pill"><?= e($t) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="product-footer">
            <div class="price-stack">
                <span class="price-label">Giá trọn bộ</span>
                <?php if ($hasSale): ?>
                    <span class="price-old"><?= format_vnd($product['price']) ?></span>
                <?php endif; ?>
                <span class="price-now"><?= format_vnd($effPrice) ?></span>
            </div>
            <div class="flex" style="gap:8px;">
                <?php if (!empty($product['demo_url'])): ?>
                    <a href="<?= e($product['demo_url']) ?>" target="_blank" rel="noopener" class="icon-btn" title="Xem Demo trực tiếp" aria-label="Xem Demo trực tiếp">
                        <?= svg_icon('eye', 16) ?>
                    </a>
                <?php endif; ?>
                <a href="/source/<?= e($product['slug']) ?>" class="btn btn-primary btn-sm">
                    Chi tiết <?= svg_icon('arrow-right', 14) ?>
                </a>
            </div>
        </div>
    </div>
</article>
