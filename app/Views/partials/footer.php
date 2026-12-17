<?php
$storeName = $storeSettings['store_name'] ?? 'CodeVault Store';
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="/">
                    <span class="brand-mark">&lt;/&gt;</span>
                    <span><?= e($storeName) ?><span class="brand-sub">Digital Source Studio</span></span>
                </a>
                <p class="muted small" style="margin-top:12px; max-width:340px;">
                    <?= e($storeSettings['store_tagline'] ?? 'Kho mã nguồn chất lượng cao, tối ưu vận hành và bảo mật cho lập trình viên & doanh nghiệp số.') ?>
                </p>
                <?php if (!empty($storeSettings['company_tax_code'])): ?>
                    <div class="xs muted mono">MST: <?= e($storeSettings['company_tax_code']) ?></div>
                <?php endif; ?>
            </div>
            <div>
                <strong>Khám phá</strong>
                <ul class="footer-links">
                    <li><a href="/store">Kho mã nguồn</a></li>
                    <li><a href="/license-check">Kiểm tra bản quyền</a></li>
                    <li><a href="/library">Thư viện đã mua</a></li>
                    <li><a href="/orders">Lịch sử đơn hàng</a></li>
                </ul>
            </div>
            <div>
                <strong>Thanh toán &amp; Cam kết</strong>
                <ul class="footer-links">
                    <li>VietQR tự động (SePay / Casso)</li>
                    <li>Cổng thanh toán VNPay</li>
                    <li>Đăng nhập nhanh bằng Email OTP</li>
                    <li>Giao mã nguồn &amp; License tức thì</li>
                </ul>
            </div>
            <div>
                <strong>Liên hệ hỗ trợ</strong>
                <ul class="footer-links">
                    <?php if (!empty($storeSettings['support_email'])): ?>
                        <li>Email: <a href="mailto:<?= e($storeSettings['support_email']) ?>"><?= e($storeSettings['support_email']) ?></a></li>
                    <?php endif; ?>
                    <?php if (!empty($storeSettings['support_telegram'])): ?>
                        <li><a href="<?= e($storeSettings['support_telegram']) ?>" target="_blank" rel="noopener">Telegram hỗ trợ (Khuyên dùng)</a></li>
                    <?php endif; ?>
                    <?php if (!empty($storeSettings['support_zalo'])): ?>
                        <li><a href="<?= e($storeSettings['support_zalo']) ?>" target="_blank" rel="noopener">Zalo tư vấn trực tiếp</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="between small muted" style="margin-top:32px; padding-top:20px; border-top:1px solid var(--border);">
            <div>© <?= date('Y') ?> <?= e($storeName) ?>. All rights reserved.</div>
            <div class="mono xs">PHP 8.3 · VietQR / VNPay · Email OTP Ready</div>
        </div>
    </div>
</footer>

<div class="support-fab">
    <div class="support-menu" data-support-menu>
        <div class="xs muted" style="padding:4px 8px; font-weight:700;">HỖ TRỢ TRỰC TUYẾN</div>
        <?php if (!empty($storeSettings['support_telegram'])): ?>
            <a href="<?= e($storeSettings['support_telegram']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm w-full">Telegram hỗ trợ</a>
        <?php endif; ?>
        <?php if (!empty($storeSettings['support_zalo'])): ?>
            <a href="<?= e($storeSettings['support_zalo']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm w-full">Nhắn Zalo ngay</a>
        <?php endif; ?>
        <a href="/license-check" class="btn btn-ghost btn-sm w-full">Tra cứu License Key</a>
    </div>
    <button type="button" class="btn btn-primary" data-support-toggle style="border-radius:999px; padding:12px 18px;">
        <?= svg_icon('support', 17) ?> Hỗ trợ 24/7
    </button>
</div>
