<?php
$activeMode = ($mode ?? 'password') === 'email' ? 'email' : 'password';
$prefillEmail = ($otpEmail ?? '') !== '' ? $otpEmail : old('email');
$storeName = $storeSettings['store_name'] ?? 'CodeVault Store';
$googleHref = '/auth/google?next=' . urlencode($next ?? '/');
?>
<section class="page auth-page">
    <div class="container auth-container">
        <div class="auth-shell">
            <!-- Left Architectural Brand Panel -->
            <aside class="auth-brand-panel">
                <div class="auth-brand-top">
                    <span class="auth-eyebrow-dark">
                        <span class="pulse-dot"></span>
                        DIGITAL SOURCE STUDIO
                    </span>
                    <h2 class="auth-brand-title">
                        Một tài khoản.<br>
                        Toàn bộ mã nguồn<br>
                        <span class="text-primary">&amp; License Key.</span>
                    </h2>
                    <p class="auth-brand-desc">
                        Quản lý thư viện gói cài đặt <code>.zip</code>, gắn tên miền bản quyền và nhận bản cập nhật mới nhất ngay tại một nơi duy nhất.
                    </p>
                </div>

                <ul class="auth-perks">
                    <li>
                        <span class="auth-perk-icon"><?= svg_icon('zap', 16) ?></span>
                        <div>
                            <strong>Kích hoạt tự động 5 giây</strong>
                            <span>VietQR &amp; VNPay đối soát 24/7, mở link tải tức thì.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-perk-icon"><?= svg_icon('shield', 16) ?></span>
                        <div>
                            <strong>Bảo mật tài khoản chuẩn OAuth 2.0</strong>
                            <span>Đăng nhập một chạm bằng Google hoặc Email.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-perk-icon"><?= svg_icon('key', 16) ?></span>
                        <div>
                            <strong>Bản quyền minh bạch theo tên miền</strong>
                            <span>Tra cứu &amp; cập nhật domain bất cứ lúc nào trong Thư viện.</span>
                        </div>
                    </li>
                </ul>

                <div class="auth-brand-foot mono xs">
                    © <?= date('Y') ?> <?= e($storeName) ?> · Secure Auth
                </div>
            </aside>

            <!-- Right Form Panel -->
            <div class="auth-form-panel">
                <?php if ($activeMode === 'password'): ?>
                    <div class="stack">
                        <div class="stack-xs">
                            <span class="code-pill">SIGN IN</span>
                            <h1 class="auth-heading">Chào mừng trở lại</h1>
                            <p class="muted small" style="margin:0;">Đăng nhập để truy cập thư viện mã nguồn và đơn hàng của bạn.</p>
                        </div>

                        <a href="<?= e($googleHref) ?>" class="btn-google w-full">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65Z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.29v3.1A12 12 0 0 0 12 24Z"/>
                                <path fill="#FBBC05" d="M5.29 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.29a12 12 0 0 0 0 10.8l4-3.1Z"/>
                                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.6l4 3.1C6.23 6.86 8.88 4.75 12 4.75Z"/>
                            </svg>
                            <span>Tiếp tục với Google</span>
                        </a>

                        <div class="auth-divider"><span>hoặc đăng nhập bằng tài khoản</span></div>

                        <form method="post" action="/login" class="form-grid">
                            <?= csrf_field() ?>
                            <input type="hidden" name="next" value="<?= e($next ?? '/') ?>">
                            <div class="field">
                                <label for="username">Email hoặc Tên đăng nhập</label>
                                <input id="username" name="username" autocomplete="username" class="input"
                                       value="<?= e(old('username')) ?>" placeholder="abcxyz@gmail.com" required autofocus>
                            </div>
                            <div class="field">
                                <div class="between">
                                    <label for="password" style="margin:0;">Mật khẩu</label>
                                    <a href="/forgot-password" class="xs text-primary">Quên mật khẩu?</a>
                                </div>
                                <div class="password-wrap">
                                    <input id="password" name="password" type="password" autocomplete="current-password" class="input" placeholder="Nhập mật khẩu" required>
                                    <button type="button" class="password-toggle" data-toggle-password="#password" aria-label="Hiện/ẩn mật khẩu">
                                        <?= svg_icon('eye', 16) ?>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-full">
                                Đăng nhập <?= svg_icon('arrow-right', 16) ?>
                            </button>
                        </form>

                        <div class="auth-foot-links">
                            <a href="/login?mode=email&amp;next=<?= urlencode($next ?? '/') ?>" class="xs muted">
                                <?= svg_icon('mail', 14) ?> Đăng nhập không cần mật khẩu bằng mã Email OTP
                            </a>
                            <div class="small muted">
                                Chưa có tài khoản? <a href="/register" class="text-primary"><strong>Tạo tài khoản mới</strong></a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="stack">
                        <div class="stack-xs">
                            <a href="/login?next=<?= urlencode($next ?? '/') ?>" class="xs muted">← Quay lại đăng nhập thường</a>
                            <h1 class="auth-heading" style="margin-top:4px;">Đăng nhập bằng mã Email</h1>
                            <p class="muted small" style="margin:0;">Nhập email để nhận mã xác thực 6 chữ số dùng một lần.</p>
                        </div>

                        <?php if (!empty($devOtpCode)): ?>
                            <div class="dev-otp-box">
                                <div class="xs muted">Chế độ local (chưa bật SMTP) — mã OTP thử nghiệm:</div>
                                <div class="dev-otp-code mono"><?= e($devOtpCode) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (($otpEmail ?? '') === ''): ?>
                            <form method="post" action="/login/email/send" class="form-grid">
                                <?= csrf_field() ?>
                                <input type="hidden" name="next" value="<?= e($next ?? '/') ?>">
                                <div class="field">
                                    <label for="otp-email">Địa chỉ Email</label>
                                    <input id="otp-email" name="email" type="email" autocomplete="email" class="input"
                                           value="<?= e($prefillEmail) ?>" placeholder="abcxyz@gmail.com" required autofocus>
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg w-full">
                                    Gửi mã xác thực 6 số <?= svg_icon('arrow-right', 16) ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="/login/email/verify" class="form-grid">
                                <?= csrf_field() ?>
                                <input type="hidden" name="next" value="<?= e($next ?? '/') ?>">
                                <input type="hidden" name="email" value="<?= e($otpEmail) ?>">
                                <div class="field">
                                    <label for="otp-code">Mã 6 chữ số đã gửi tới <strong><?= e($otpEmail) ?></strong></label>
                                    <input id="otp-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}"
                                           maxlength="6" autocomplete="one-time-code" class="input mono otp-input"
                                           placeholder="000000" value="<?= e((string) ($devOtpCode ?? '')) ?>" required autofocus>
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg w-full">
                                    Xác nhận &amp; Đăng nhập <?= svg_icon('arrow-right', 16) ?>
                                </button>
                            </form>
                            <form method="post" action="/login/email/send" style="text-align:center;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="next" value="<?= e($next ?? '/') ?>">
                                <input type="hidden" name="email" value="<?= e($otpEmail) ?>">
                                <button type="submit" class="btn btn-ghost btn-sm">Gửi lại mã mới</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
