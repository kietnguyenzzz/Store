<section class="page">
    <div class="container" style="max-width:760px;">
        <div style="text-align:center; margin-bottom:28px;">
            <span class="code-pill">LICENSE VERIFICATION</span>
            <h1 style="margin:8px 0 10px;">Kiểm tra bản quyền chính hãng</h1>
            <p class="muted" style="margin:0;">Tra cứu tức thì tính hợp lệ của <strong>License Key</strong> hoặc <strong>Tên miền</strong> đang vận hành mã nguồn của CodeVault Store.</p>
        </div>

        <form method="get" action="/license-check" class="card card-body stack">
            <div class="form-row-2">
                <div class="field">
                    <label for="type">Loại tra cứu</label>
                    <select id="type" name="type" class="input">
                        <option value="key" <?= $type === 'key' ? 'selected' : '' ?>>Theo License Key (CVLT-XXXX-XXXX-XXXX)</option>
                        <option value="domain" <?= $type === 'domain' ? 'selected' : '' ?>>Theo Tên miền website (domain.com)</option>
                    </select>
                </div>
                <div class="field">
                    <label for="q">Nhập khóa giấy phép hoặc tên miền</label>
                    <input id="q" name="q" class="input mono" value="<?= e($query) ?>" placeholder="CVLT-A1B2-C3D4-E5F6 hoặc shop.vn" required>
                </div>
            </div>
            <div>
                <button type="submit" class="btn btn-primary w-full">Tra cứu bản quyền ngay</button>
            </div>
        </form>

        <?php if ($searched): ?>
            <div class="card card-body" style="margin-top:24px;">
                <?php if ($result): ?>
                    <?php $isActive = ($result['license_status'] ?? 'ACTIVE') === 'ACTIVE'; ?>
                    <div class="between" style="margin-bottom:16px;">
                        <h3 style="margin:0;">Kết quả xác thực</h3>
                        <span class="badge <?= $isActive ? 'badge-success' : 'badge-danger' ?>">
                            <?= $isActive ? '✓ Bản quyền hợp lệ (ACTIVE)' : '✕ Đã thu hồi / Tạm khóa (REVOKED)' ?>
                        </span>
                    </div>
                    <div class="stack-sm small">
                        <div class="between">
                            <span class="muted">Sản phẩm:</span>
                            <a href="/source/<?= e($result['product_slug']) ?>" class="text-primary"><strong><?= e($result['product_name']) ?></strong> (<?= e($result['product_code']) ?>)</a>
                        </div>
                        <div class="between">
                            <span class="muted">License Key:</span>
                            <span class="mono"><?= e(substr((string) $result['license_key'], 0, 9) . '****' . substr((string) $result['license_key'], -4)) ?></span>
                        </div>
                        <div class="between">
                            <span class="muted">Tên miền đăng ký:</span>
                            <span class="mono"><?= e($result['licensed_domain'] ?: 'Chưa gắn tên miền') ?></span>
                        </div>
                        <div class="between">
                            <span class="muted">Ngày kích hoạt:</span>
                            <span><?= format_datetime($result['paid_at'] ?? null) ?></span>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align:center; padding:14px 0;">
                        <span class="badge badge-danger" style="margin-bottom:10px;">Không tìm thấy bản quyền</span>
                        <p class="muted" style="margin:0;">Không tồn tại giấy phép hợp lệ khớp với <strong><?= e($query) ?></strong> trên hệ thống CodeVault Store.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
