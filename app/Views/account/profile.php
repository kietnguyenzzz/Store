<section class="page">
    <div class="container" style="max-width:860px;">
        <div style="margin-bottom:24px;">
            <span class="code-pill">ACCOUNT SETTINGS</span>
            <h1 style="margin:6px 0 4px;">Hồ sơ cá nhân</h1>
        </div>

        <div class="grid grid-2">
            <form method="post" action="/account/profile" class="card card-body stack">
                <?= csrf_field() ?>
                <h3 style="margin:0;">Thông tin tài khoản</h3>
                <div class="field">
                    <label>Tên đăng nhập</label>
                    <input class="input mono" value="<?= e($user['username']) ?>" disabled>
                </div>
                <div class="field">
                    <label for="full_name">Họ và tên</label>
                    <input id="full_name" name="full_name" class="input" value="<?= e($user['full_name']) ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" class="input" value="<?= e($user['email']) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            </form>

            <form method="post" action="/account/password" class="card card-body stack">
                <?= csrf_field() ?>
                <h3 style="margin:0;">Đổi mật khẩu</h3>
                <div class="field">
                    <label for="current_password">Mật khẩu hiện tại</label>
                    <input id="current_password" name="current_password" type="password" class="input" required>
                </div>
                <div class="field">
                    <label for="new_password">Mật khẩu mới</label>
                    <input id="new_password" name="new_password" type="password" class="input" minlength="6" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Xác nhận mật khẩu mới</label>
                    <input id="confirm_password" name="confirm_password" type="password" class="input" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-secondary">Cập nhật mật khẩu</button>
            </form>
        </div>
    </div>
</section>
