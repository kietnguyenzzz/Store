<section class="page">
    <div class="container" style="max-width:560px; text-align:center;">
        <div class="card card-body stack">
            <span class="badge badge-danger" style="justify-self:center;">500 · Server Error</span>
            <h1 style="margin:0;">Đã xảy ra sự cố hệ thống</h1>
            <p class="muted"><?= e($errorMessage ?? 'Hệ thống gặp lỗi ngoài ý muốn. Vui lòng thử lại sau ít phút.') ?></p>
            <div class="flex" style="justify-content:center;">
                <a href="/" class="btn btn-primary">Về trang chủ</a>
            </div>
        </div>
    </div>
</section>
