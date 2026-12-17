<section class="page">
    <div class="container" style="max-width:560px; text-align:center;">
        <div class="card card-body stack">
            <span class="badge badge-primary" style="justify-self:center;">404 · Not Found</span>
            <h1 style="margin:0;">Không tìm thấy trang</h1>
            <p class="muted"><?= e($errorMessage ?? 'Đường dẫn bạn truy cập không tồn tại hoặc đã bị thay đổi.') ?></p>
            <div class="flex" style="justify-content:center;">
                <a href="/" class="btn btn-primary">Về trang chủ</a>
                <a href="/store" class="btn btn-secondary">Khám phá mã nguồn</a>
            </div>
        </div>
    </div>
</section>
