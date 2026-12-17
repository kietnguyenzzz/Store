<?php
$storeName = $storeSettings['store_name'] ?? 'CodeVault Store';
?>
<section class="page auth-page">
    <div class="container auth-container">
        <div class="auth-shell">
            <!-- Left Architectural Brand Panel -->
            <aside class="auth-brand-panel">
                <div class="auth-brand-top">
                    <span class="auth-eyebrow-dark">
                        <span class="pulse-dot"></span>
                        CREATE STUDIO ACCOUNT
                    </span>
                    <h2 class="auth-brand-title">
                        Bắt đầu triển khai<br>
                        dự án của bạn<br>
                        <span class="text-primary">trong 5 phút.</span>
                    </h2>
                    <p class="auth-brand-desc">
                        Tạo tài khoản miễn phí bằng Google hoặc Email để lưu danh sách yêu thích, thanh toán tự động và quản lý bản quyền trọn đời.
                    </p>
                </div>

                <ul class="auth-perks">
                    <li>
                        <span class="auth-perk-icon"><?= svg_icon('download', 16) ?></span>
                        <div>
                            <strong>Tải lại không giới hạn</strong>
                            <span>Truy cập gói mã nguồn gốc bất cứ khi nào cần cài lại.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-perk-icon"><?= svg_icon('code', 16) ?></span>
                        <div>
                            <strong>Miễn phí cài đặt lần đầu</strong>
                            <span>Đội ngũ kỹ thuật hỗ trợ cấu hình trực tiếp qua Telegram/Zalo.</span>
                        </div>
                    </li>
                </ul>

                <div class="auth-brand-foot mono xs">
                    © <?= date('Y') ?> <?= e($storeName) ?> · Member Access
                </div>
            </aside>

            <!-- Right Form Panel -->
            <div class="auth-form-panel">
                <div class="stack">
                    <div class="stack-xs">
                        <span class="code-pill">REGISTER</span>
                        <h1 class="auth-heading">Tạo tài khoản mới</h1>
                        <p class="muted small" style="margin:0;">Nhanh chóng với Google hoặc điền thông tin bên dưới.</p>
                    </div>

                    <a href="/auth/google" class="btn-google w-full">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.29v3.1A12 12 0 0 0 12 24Z"/>
                            <path fill="#FBBC05" d="M5.29 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.29a12 12 0 0 0 0 10.8l4-3.1Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.6l4 3.1C6.23 6.86 8.88 4.75 12 4.75Z"/>
                        </svg>
                        <span>Đăng ký nhanh với Google</span>
                    </a>

                    <div class="auth-divider"><span>hoặc tạo bằng Email</span></div>

                    <form method="post" action="/register" class="form-grid">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="full_name">Họ và tên *</label>
                            <input id="full_name" name="full_name" autocomplete="name" class="input"
                                   value="<?= e(old('full_name')) ?>" placeholder="Nguyễn Anh Kiệt" required>
                        </div>
                        <div class="field">
                            <label for="email">Địa chỉ Email *</label>
                            <input id="email" name="email" type="email" autocomplete="email" class="input"
                                   value="<?= e(old('email')) ?>" placeholder="abcxyz@gmail.com" required>
                        </div>
                        <div class="form-row-2">
                            <div class="field">
                                <label for="password">Mật khẩu *</label>
                                <input id="password" name="password" type="password" autocomplete="new-password" class="input" minlength="6" placeholder="Tối thiểu 6 ký tự" required>
                            </div>
                            <div class="field">
                                <label for="password_confirmation">Xác nhận mật khẩu *</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input" minlength="6" placeholder="Nhập lại mật khẩu" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-full">
                            Tạo tài khoản <?= svg_icon('arrow-right', 16) ?>
                        </button>
                    </form>

                    <div class="auth-foot-links">
                        <div class="small muted">
                            Đã có tài khoản? <a href="/login" class="text-primary"><strong>Đăng nhập ngay</strong></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
