<section class="page">
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <span class="code-pill">MY LIBRARY</span>
                <h1 style="margin:6px 0 4px;">Thư viện mã nguồn đã mua</h1>
                <div class="muted">Tải xuống gói `.zip` mới nhất, quản lý License Key và gắn tên miền bản quyền của bạn.</div>
            </div>
            <a href="/store" class="btn btn-secondary btn-sm">Mua thêm mã nguồn</a>
        </div>

        <?php if (empty($items)): ?>
            <div class="card card-body" style="text-align:center; padding:52px 24px;">
                <h3 style="margin:0 0 8px;">Thư viện của bạn chưa có mã nguồn nào</h3>
                <p class="muted" style="margin:0 0 18px;">Sau khi thanh toán đơn hàng thành công, mã nguồn và License Key sẽ tự động xuất hiện tại đây.</p>
                <a href="/store" class="btn btn-primary">Khám phá kho mã nguồn</a>
            </div>
        <?php else: ?>
            <div class="stack">
                <?php foreach ($items as $item): ?>
                    <?php $activeLic = ($item['license_status'] ?? 'ACTIVE') === 'ACTIVE'; ?>
                    <div class="card card-body">
                        <div class="between" style="align-items:flex-start;">
                            <div class="stack-sm" style="flex:1; min-width:260px;">
                                <div class="flex flex-wrap">
                                    <span class="code-pill"><?= e($item['product_code']) ?></span>
                                    <span class="badge badge-muted mono">Bản mới nhất: v<?= e($item['latest_version']) ?></span>
                                    <span class="badge <?= $activeLic ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $activeLic ? 'License ACTIVE' : 'License REVOKED' ?>
                                    </span>
                                </div>
                                <h3 style="margin:0;">
                                    <a href="/source/<?= e($item['product_slug']) ?>"><?= e($item['product_name']) ?></a>
                                </h3>
                                <div class="xs muted">Đơn hàng: <a href="/orders/<?= urlencode($item['order_code']) ?>" class="mono text-primary"><?= e($item['order_code']) ?></a> · Mua lúc <?= format_datetime($item['paid_at']) ?></div>

                                <div class="cred-row" style="max-width:440px;">
                                    <span>License Key: <strong class="text-primary"><?= e($item['license_key']) ?></strong></span>
                                    <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 8px;" data-copy="<?= e($item['license_key']) ?>">Copy</button>
                                </div>

                                <form method="post" action="/library/<?= (int) $item['id'] ?>/domain" class="flex flex-wrap" style="gap:8px; margin-top:4px;">
                                    <?= csrf_field() ?>
                                    <input name="domain" class="input mono" style="max-width:280px; padding:8px 12px;" value="<?= e($item['licensed_domain'] ?? '') ?>" placeholder="Gắn tên miền (vd: shop.vn)">
                                    <button type="submit" class="btn btn-secondary btn-sm">Lưu tên miền</button>
                                </form>
                            </div>

                            <div class="stack-sm" style="min-width:200px;">
                                <?php if ($activeLic): ?>
                                    <a href="/downloads/<?= (int) $item['product_id'] ?>" class="btn btn-primary w-full">↓ Tải gói ZIP (<?= format_bytes(isset($item['file_size']) ? (int) $item['file_size'] : null) ?>)</a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-danger w-full" disabled>Giấy phép đã bị khóa</button>
                                <?php endif; ?>
                                <?php if (!empty($item['docs_url'])): ?>
                                    <a href="<?= e($item['docs_url']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm w-full">Tài liệu cài đặt ↗</a>
                                <?php endif; ?>
                                <a href="/source/<?= e($item['product_slug']) ?>" class="btn btn-ghost btn-sm w-full">Viết đánh giá ★</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
