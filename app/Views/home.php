<?php
use App\Core\View;

$deckProducts = array_slice($featuredProducts ?: $latestProducts, 0, 3);
$marqueeRow1 = array_values(array_unique(array_merge(
    $techTags ?: [],
    ['PHP 8.3 MVC', 'VietQR Dynamic', 'SePay Webhook', 'VNPay HMAC-SHA512', 'Email OTP Login', 'License Engine', 'AES-256-GCM', 'Zero-Bloat Production']
)));
$marqueeRow2 = array_values(array_unique(array_merge(
    array_map(static fn(array $c): string => (string) $c['name'], $categories ?: []),
    ['Giao gói .ZIP bảo mật tức thì', 'Cấp License Key tự động 24/7', 'Demo trực tiếp trước khi mua', 'Setup lần đầu miễn phí', 'Cập nhật phiên bản trọn đời']
)));
?>
<!-- HORIZONTAL ARCHITECTURAL HERO -->
<section class="hero-horizontal">
    <div class="container">
        <div class="hero-meta-strip">
            <span class="hero-eyebrow">
                <span class="pulse-dot"></span>
                STUDIO MÃ NGUỒN SẴN SÀNG TRIỂN KHAI
            </span>
            <div class="hero-meta-stats">
                <span><strong><?= (int) $stats['products'] ?>+</strong> hệ thống đang mở bán</span>
                <span><strong><?= number_format((int) $stats['downloads']) ?>+</strong> lượt tải thành công</span>
                <span><strong>24/7</strong> VietQR &amp; VNPay tự động</span>
            </div>
        </div>

        <div class="hero-horizontal-main">
            <div>
                <h1 class="hero-title">
                    Kho mã nguồn sạch,<br>
                    cài đặt là <span class="highlight">vận hành ngay.</span>
                </h1>
            </div>

            <div class="hero-aside">
                <p class="hero-lead">
                    Mỗi bộ mã nguồn đều được kiểm thử thực tế, có bản demo khách &amp; admin, thanh toán tự động qua VietQR/VNPay và cấp License Key gắn tên miền ngay sau 5 giây.
                </p>
                <div class="flex flex-wrap">
                    <a href="/store" class="btn btn-primary btn-lg">
                        Khám phá kho mã nguồn <?= svg_icon('arrow-right', 17) ?>
                    </a>
                    <?php if ($isAuthenticated): ?>
                        <a href="/library" class="btn btn-secondary btn-lg">
                            <?= svg_icon('key', 16) ?> Thư viện của tôi
                        </a>
                    <?php else: ?>
                        <a href="/login" class="btn btn-secondary btn-lg">
                            <?= svg_icon('user', 16) ?> Đăng nhập tài khoản
                        </a>
                    <?php endif; ?>
                </div>
                <div class="hero-checks">
                    <span><?= svg_icon('check', 15) ?> Giao file .ZIP gốc tức thì</span>
                    <span><?= svg_icon('check', 15) ?> Setup lần đầu miễn phí</span>
                    <span><?= svg_icon('check', 15) ?> License minh bạch</span>
                </div>
            </div>
        </div>

        <?php if (!empty($deckProducts)): ?>
            <div class="hero-deck-header">
                <span class="code-pill">FEATURED RELEASES · CHỌN NHANH</span>
                <a href="/store" class="xs text-primary mono">Xem toàn bộ danh mục →</a>
            </div>
            <div class="hero-deck">
                <?php foreach ($deckProducts as $idx => $item): ?>
                    <a href="/source/<?= e($item['slug']) ?>" class="hero-deck-card <?= $idx === 0 ? 'is-primary' : '' ?>">
                        <div class="between">
                            <span class="code-pill"><?= e($item['product_code']) ?> · v<?= e($item['version']) ?></span>
                            <span class="xs muted"><?= e($item['category_name'] ?? 'Source Code') ?></span>
                        </div>
                        <div>
                            <h2 class="hero-deck-title"><?= e($item['name']) ?></h2>
                            <p class="muted small" style="margin:6px 0 0; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                <?= e($item['short_description'] ?: $item['description']) ?>
                            </p>
                        </div>
                        <div class="between" style="padding-top:10px; border-top:1px solid var(--border);">
                            <div class="flex flex-wrap" style="gap:6px;">
                                <?php foreach (array_slice(split_csv($item['tech_stack'] ?? ''), 0, 2) as $t): ?>
                                    <span class="tech-pill"><?= e($t) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <span class="hero-deck-price"><?= format_vnd(effective_price($item)) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- DUAL-TRACK INFINITE MARQUEE -->
<section class="marquee-band" aria-label="Công nghệ và cam kết vận hành">
    <div class="marquee-row">
        <div class="marquee-track">
            <?php foreach ($marqueeRow1 as $tag): ?>
                <a href="/store?tech=<?= urlencode($tag) ?>" class="marquee-chip">
                    <span class="dot" aria-hidden="true"></span>
                    <?= e($tag) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="marquee-track" aria-hidden="true">
            <?php foreach ($marqueeRow1 as $tag): ?>
                <span class="marquee-chip">
                    <span class="dot"></span>
                    <?= e($tag) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="marquee-row is-reverse">
        <div class="marquee-track">
            <?php foreach ($marqueeRow2 as $label): ?>
                <span class="marquee-chip is-mono">
                    <?= e($label) ?>
                </span>
            <?php endforeach; ?>
        </div>
        <div class="marquee-track" aria-hidden="true">
            <?php foreach ($marqueeRow2 as $label): ?>
                <span class="marquee-chip is-mono">
                    <?= e($label) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- METRICS RIBBON -->
<section class="stats-strip">
    <div class="container grid grid-4">
        <div class="stat-item">
            <div class="stat-value"><?= number_format((int) $stats['customers']) ?>+</div>
            <div class="stat-label">Khách hàng &amp; lập trình viên</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?= (int) $stats['products'] ?>+</div>
            <div class="stat-label">Bộ mã nguồn sẵn sàng triển khai</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?= number_format((int) $stats['downloads']) ?>+</div>
            <div class="stat-label">Lượt tải &amp; cập nhật thành công</div>
        </div>
        <div class="stat-item">
            <div class="stat-value">&lt; 5s</div>
            <div class="stat-label">Kích hoạt License &amp; mở link tải</div>
        </div>
    </div>
</section>

<!-- FEATURED CATALOG -->
<section class="section">
    <div class="container">
        <div class="between" style="margin-bottom:28px;">
            <div>
                <span class="code-pill">FEATURED SOURCE CODE</span>
                <h2 style="margin:6px 0 4px; font-size:1.9rem; letter-spacing:-0.025em;">Mã nguồn nổi bật</h2>
                <div class="muted">Những hệ thống được khách hàng triển khai nhiều nhất.</div>
            </div>
            <a href="/store" class="btn btn-secondary">Xem toàn bộ kho <?= svg_icon('arrow-right', 15) ?></a>
        </div>

        <div class="grid grid-3">
            <?php foreach ($featuredProducts as $product): ?>
                <?= View::partial('partials/product-card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4-STEP WORKFLOW -->
<section class="section" style="background: var(--bg-soft); border-block: 1px solid var(--border);">
    <div class="container">
        <div class="between" style="margin-bottom:32px; align-items:flex-end;">
            <div>
                <span class="code-pill">WORKFLOW · 4 BƯỚC</span>
                <h2 style="margin:6px 0 4px; font-size:1.85rem; letter-spacing:-0.025em;">Từ chọn mã nguồn đến vận hành trong 5 phút</h2>
            </div>
            <p class="muted small" style="margin:0; max-width:440px;">Quy trình tự động hoàn toàn: xem demo, quét VietQR/VNPay, nhận License Key và tải gói cài đặt ngay.</p>
        </div>
        <div class="grid grid-4">
            <div class="card step-card">
                <span class="step-num">01 / KHÁM PHÁ</span>
                <h3 style="margin:0 0 8px;">Xem Demo &amp; Công nghệ</h3>
                <p class="muted small" style="margin:0;">Trải nghiệm trực tiếp cả trang khách lẫn trang quản trị trước khi quyết định mua.</p>
            </div>
            <div class="card step-card">
                <span class="step-num">02 / THANH TOÁN</span>
                <h3 style="margin:0 0 8px;">Quét VietQR / VNPay</h3>
                <p class="muted small" style="margin:0;">Áp mã giảm giá trực tiếp và chuyển khoản tự động. Hệ thống đối soát webhook trong 5 giây.</p>
            </div>
            <div class="card step-card">
                <span class="step-num">03 / KÍCH HOẠT</span>
                <h3 style="margin:0 0 8px;">Nhận License Key</h3>
                <p class="muted small" style="margin:0;">Tự động cấp mã bản quyền riêng, gắn tên miền và mở khóa link tải gói <code>.zip</code> gốc.</p>
            </div>
            <div class="card step-card">
                <span class="step-num">04 / VẬN HÀNH</span>
                <h3 style="margin:0 0 8px;">Cài đặt &amp; Cập nhật</h3>
                <p class="muted small" style="margin:0;">Hỗ trợ cài đặt lần đầu miễn phí và nhận bản vá/nâng cấp ngay trong Thư viện cá nhân.</p>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORIES & TECH FILTER -->
<section class="section">
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <span class="code-pill">CATEGORIES</span>
                <h2 style="margin:6px 0 4px; font-size:1.8rem; letter-spacing:-0.025em;">Chọn theo lĩnh vực triển khai</h2>
            </div>
        </div>
        <div class="grid grid-4">
            <?php foreach ($categories as $cat): ?>
                <a href="/store?category=<?= urlencode($cat['slug']) ?>" class="card card-hover card-body stack-sm">
                    <div class="between">
                        <span class="badge badge-primary"><?= (int) $cat['product_count'] ?> mã nguồn</span>
                        <span class="muted"><?= svg_icon('arrow-right', 16) ?></span>
                    </div>
                    <h3 style="margin:0; font-size:1.08rem;"><?= e($cat['name']) ?></h3>
                    <p class="muted small" style="margin:0;"><?= e($cat['description']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($techTags)): ?>
            <div class="card card-body" style="margin-top:28px;">
                <div class="between">
                    <div>
                        <strong>Lọc nhanh theo công nghệ (Tech Stack):</strong>
                        <span class="muted small">Chọn nền tảng bạn quen thuộc để xem mã nguồn tương ứng.</span>
                    </div>
                    <div class="flex flex-wrap" style="gap:8px;">
                        <?php foreach ($techTags as $tag): ?>
                            <a href="/store?tech=<?= urlencode($tag) ?>" class="tech-pill"><?= e($tag) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
