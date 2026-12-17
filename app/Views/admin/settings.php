<div class="stack" style="max-width:920px;">
    <div>
        <span class="code-pill">STORE & PAYMENT SETTINGS</span>
        <h1 style="margin:4px 0 0;">Cấu hình cửa hàng & Thanh toán</h1>
        <p class="muted small" style="margin:4px 0 0;">Các khóa bí mật thanh toán được mã hóa AES-256-GCM trong cơ sở dữ liệu. Để trống trường secret nếu muốn giữ nguyên giá trị cũ.</p>
    </div>

    <form method="post" action="/admin/settings" class="stack">
        <?= csrf_field() ?>

        <div class="card card-body stack-sm">
            <h3 style="margin:0;">Thương hiệu & Hỗ trợ</h3>
            <div class="form-row-2">
                <div class="field">
                    <label for="store_name">Tên cửa hàng</label>
                    <input id="store_name" name="store_name" class="input" value="<?= e($values['store_name']) ?>">
                </div>
                <div class="field">
                    <label for="company_tax_code">Mã số thuế (hiển thị Footer)</label>
                    <input id="company_tax_code" name="company_tax_code" class="input mono" value="<?= e($values['company_tax_code']) ?>">
                </div>
            </div>
            <div class="field">
                <label for="store_tagline">Khẩu hiệu (Tagline)</label>
                <input id="store_tagline" name="store_tagline" class="input" value="<?= e($values['store_tagline']) ?>">
            </div>
            <div class="field">
                <label for="announcement_text">Thanh thông báo đầu trang</label>
                <input id="announcement_text" name="announcement_text" class="input" value="<?= e($values['announcement_text']) ?>">
            </div>
            <div class="grid grid-3" style="gap:14px;">
                <div class="field">
                    <label for="support_telegram">Link Telegram</label>
                    <input id="support_telegram" name="support_telegram" class="input" value="<?= e($values['support_telegram']) ?>">
                </div>
                <div class="field">
                    <label for="support_zalo">Link Zalo</label>
                    <input id="support_zalo" name="support_zalo" class="input" value="<?= e($values['support_zalo']) ?>">
                </div>
                <div class="field">
                    <label for="support_email">Email hỗ trợ</label>
                    <input id="support_email" name="support_email" class="input" value="<?= e($values['support_email']) ?>">
                </div>
            </div>
        </div>

        <div class="card card-body stack-sm">
            <h3 style="margin:0;">Ngân hàng VietQR & Webhook (SePay / Casso)</h3>
            <div class="grid grid-3" style="gap:14px;">
                <div class="field">
                    <label for="bank_code">Mã ngân hàng VietQR (MB, VCB, TCB, ACB...)</label>
                    <input id="bank_code" name="bank_code" class="input mono" value="<?= e($values['bank_code']) ?>">
                </div>
                <div class="field">
                    <label for="bank_account_no">Số tài khoản</label>
                    <input id="bank_account_no" name="bank_account_no" class="input mono" value="<?= e($values['bank_account_no']) ?>">
                </div>
                <div class="field">
                    <label for="bank_account_name">Tên chủ tài khoản</label>
                    <input id="bank_account_name" name="bank_account_name" class="input" value="<?= e($values['bank_account_name']) ?>">
                </div>
            </div>
            <div class="grid grid-3" style="gap:14px;">
                <div class="field">
                    <label for="sepay_webhook_secret">SePay Webhook Secret <?= $values['has_sepay_webhook_secret'] ? '<span class="badge badge-success xs">Đã lưu</span>' : '' ?></label>
                    <input id="sepay_webhook_secret" name="sepay_webhook_secret" type="password" class="input mono" placeholder="Để trống để giữ nguyên">
                </div>
                <div class="field">
                    <label for="casso_secure_token">Casso Secure-Token <?= $values['has_casso_secure_token'] ? '<span class="badge badge-success xs">Đã lưu</span>' : '' ?></label>
                    <input id="casso_secure_token" name="casso_secure_token" type="password" class="input mono" placeholder="Để trống để giữ nguyên">
                </div>
                <div class="field">
                    <label for="order_expiry_minutes">Hết hạn đơn chưa thanh toán (phút)</label>
                    <input id="order_expiry_minutes" name="order_expiry_minutes" type="number" min="5" class="input" value="<?= e($values['order_expiry_minutes']) ?>">
                </div>
            </div>
            <div class="stack-sm xs muted" style="padding:12px; background:var(--bg-soft); border-radius:10px; border:1px solid var(--border);">
                <div><strong>SePay Webhook URL:</strong> <span class="mono text-primary"><?= e($sepayWebhookUrl) ?></span></div>
                <div><strong>Casso Webhook URL:</strong> <span class="mono text-primary"><?= e($cassoWebhookUrl) ?></span></div>
            </div>
        </div>

        <div class="card card-body stack-sm">
            <h3 style="margin:0;">Cổng thanh toán VNPay</h3>
            <div class="grid grid-3" style="gap:14px;">
                <div class="field">
                    <label for="vnpay_tmn_code">VNPay TMN Code</label>
                    <input id="vnpay_tmn_code" name="vnpay_tmn_code" class="input mono" value="<?= e($values['vnpay_tmn_code']) ?>">
                </div>
                <div class="field">
                    <label for="vnpay_hash_secret">VNPay Hash Secret <?= $values['has_vnpay_hash_secret'] ? '<span class="badge badge-success xs">Đã lưu</span>' : '' ?></label>
                    <input id="vnpay_hash_secret" name="vnpay_hash_secret" type="password" class="input mono" placeholder="Để trống để giữ nguyên">
                </div>
                <div class="field">
                    <label for="vnpay_url">VNPay Endpoint URL</label>
                    <input id="vnpay_url" name="vnpay_url" class="input mono" value="<?= e($values['vnpay_url']) ?>">
                </div>
            </div>
            <div class="stack-sm xs muted" style="padding:12px; background:var(--bg-soft); border-radius:10px; border:1px solid var(--border);">
                <div><strong>VNPay Return URL:</strong> <span class="mono text-primary"><?= e($vnpayReturnUrl) ?></span></div>
                <div><strong>VNPay IPN URL:</strong> <span class="mono text-primary"><?= e($vnpayIpnUrl) ?></span></div>
            </div>
        </div>

        <div class="card card-body stack-sm">
            <h3 style="margin:0;">Máy chủ Email (SMTP) — Đăng nhập Email OTP &amp; Khôi phục mật khẩu</h3>
            <p class="xs muted" style="margin:0;">Cấu hình SMTP (Gmail App Password, Brevo, Resend, Mailgun...) để gửi mã đăng nhập 6 số qua Email. Ở môi trường local nếu để trống, mã OTP sẽ hiển thị trực tiếp để bạn test nhanh.</p>
            <div class="grid grid-3" style="gap:14px;">
                <div class="field">
                    <label for="smtp_host">SMTP Host</label>
                    <input id="smtp_host" name="smtp_host" class="input mono" value="<?= e($values['smtp_host']) ?>" placeholder="smtp.gmail.com">
                </div>
                <div class="field">
                    <label for="smtp_port">SMTP Port</label>
                    <input id="smtp_port" name="smtp_port" type="number" class="input mono" value="<?= e($values['smtp_port']) ?>" placeholder="587">
                </div>
                <div class="field">
                    <label for="smtp_encryption">Mã hóa</label>
                    <select id="smtp_encryption" name="smtp_encryption" class="input">
                        <option value="tls" <?= ($values['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>STARTTLS (Port 587 — Khuyên dùng)</option>
                        <option value="ssl" <?= ($values['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL/TLS (Port 465)</option>
                        <option value="none" <?= ($values['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>Không mã hóa</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-3" style="gap:14px;">
                <div class="field">
                    <label for="smtp_username">SMTP Username / Email</label>
                    <input id="smtp_username" name="smtp_username" class="input mono" value="<?= e($values['smtp_username']) ?>" placeholder="no-reply@domain.com">
                </div>
                <div class="field">
                    <label for="smtp_password">SMTP Password / App Password <?= !empty($values['has_smtp_password']) ? '<span class="badge badge-success xs">Đã lưu</span>' : '' ?></label>
                    <input id="smtp_password" name="smtp_password" type="password" class="input mono" placeholder="Để trống để giữ nguyên">
                </div>
                <div class="field">
                    <label for="smtp_from_email">From Email (tùy chọn)</label>
                    <input id="smtp_from_email" name="smtp_from_email" class="input mono" value="<?= e($values['smtp_from_email']) ?>" placeholder="no-reply@domain.com">
                </div>
            </div>
            <div class="field" style="max-width:360px;">
                <label for="smtp_from_name">Tên người gửi (From Name)</label>
                <input id="smtp_from_name" name="smtp_from_name" class="input" value="<?= e($values['smtp_from_name']) ?>" placeholder="<?= e($values['store_name']) ?>">
            </div>
        </div>

        <div class="card card-body stack-sm">
            <div class="between">
                <h3 style="margin:0;">Đăng nhập Google (OAuth 2.0)</h3>
                <?php if (!empty($values['google_client_id']) && !empty($values['has_google_client_secret'])): ?>
                    <span class="badge badge-success">Đã kích hoạt</span>
                <?php else: ?>
                    <span class="badge badge-muted">Chưa cấu hình</span>
                <?php endif; ?>
            </div>
            <p class="xs muted" style="margin:0;">Tạo OAuth 2.0 Client ID (Web application) tại Google Cloud Console, dán Redirect URI bên dưới rồi điền Client ID &amp; Client Secret vào đây.</p>
            <div class="form-row-2">
                <div class="field">
                    <label for="google_client_id">Google Client ID</label>
                    <input id="google_client_id" name="google_client_id" class="input mono" value="<?= e($values['google_client_id']) ?>" placeholder="xxxxx.apps.googleusercontent.com">
                </div>
                <div class="field">
                    <label for="google_client_secret">Google Client Secret <?= !empty($values['has_google_client_secret']) ? '<span class="badge badge-success xs">Đã lưu</span>' : '' ?></label>
                    <input id="google_client_secret" name="google_client_secret" type="password" class="input mono" placeholder="Để trống để giữ nguyên">
                </div>
            </div>
            <div class="cred-row">
                <span class="xs"><strong>Authorized Redirect URI:</strong> <span class="text-primary"><?= e($googleRedirectUri) ?></span></span>
                <button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e($googleRedirectUri) ?>">Copy</button>
            </div>
        </div>

        <div>
            <button type="submit" class="btn btn-primary btn-lg">Lưu toàn bộ cấu hình</button>
        </div>
    </form>

    <form method="post" action="/admin/settings/test-mail" class="card card-body">
        <?= csrf_field() ?>
        <div class="between">
            <div>
                <strong>Kiểm tra gửi Email thử nghiệm</strong>
                <div class="xs muted">Lưu cấu hình SMTP ở trên trước, sau đó nhập email nhận để kiểm tra kết nối.</div>
            </div>
            <div class="input-group" style="max-width:380px;">
                <input name="test_email" type="email" class="input" placeholder="Email nhận thử nghiệm..." value="<?= e($values['support_email']) ?>">
                <button type="submit" class="btn btn-secondary">Gửi mail thử</button>
            </div>
        </div>
    </form>
</div>
