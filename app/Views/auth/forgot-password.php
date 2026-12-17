<section class="page auth-page">
    <div class="container" style="max-width:480px;">
        <div class="card card-body stack">
            <div class="stack-xs">
                <span class="code-pill">PASSWORD RECOVERY</span>
                <h1 style="margin:2px 0 0; font-size:1.6rem;">Khôi phục mật khẩu</h1>
                <p class="muted small" style="margin:0;">Nhập email đã đăng ký để nhận mã xác thực 6 số đặt lại mật khẩu mới.</p>
            </div>

            <?php if (!empty($devResetCode)): ?>
                <div class="dev-otp-box">
                    <div class="xs muted">Chế độ local (chưa bật SMTP) — mã khôi phục của bạn:</div>
                    <div class="dev-otp-code mono"><?= e($devResetCode) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="/forgot-password" class="form-grid">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="reset-email">Email tài khoản</label>
                    <div class="input-group">
                        <input id="reset-email" name="email" type="email" autocomplete="email" class="input"
                               value="<?= e($resetEmail) ?>" placeholder="abcxyz@gmail.com" required>
                        <button type="submit" class="btn btn-secondary">Gửi mã</button>
                    </div>
                </div>
            </form>

            <?php if ($resetEmail !== ''): ?>
                <form method="post" action="/reset-password" class="form-grid otp-verify-box">
                    <?= csrf_field() ?>
                    <input type="hidden" name="email" value="<?= e($resetEmail) ?>">
                    <div class="field">
                        <label for="reset-code">Mã xác thực 6 chữ số</label>
                        <input id="reset-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}"
                               maxlength="6" class="input mono otp-input" placeholder="000000"
                               value="<?= e((string) ($devResetCode ?? '')) ?>" required>
                    </div>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="new-password">Mật khẩu mới</label>
                            <input id="new-password" name="password" type="password" minlength="6" class="input" required>
                        </div>
                        <div class="field">
                            <label for="confirm-password">Nhập lại mật khẩu</label>
                            <input id="confirm-password" name="password_confirmation" type="password" minlength="6" class="input" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-full">Đặt lại mật khẩu →</button>
                </form>
            <?php endif; ?>

            <div class="small muted" style="text-align:center; padding-top:12px; border-top:1px solid var(--border);">
                <a href="/login" class="text-primary">← Quay lại đăng nhập</a>
            </div>
        </div>
    </div>
</section>
