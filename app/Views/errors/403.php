<section class="page">
    <div class="container" style="max-width:560px; text-align:center;">
        <div class="card card-body stack">
            <span class="badge badge-danger" style="justify-self:center;">403 · Forbidden</span>
            <h1 style="margin:0;">Không có quyền truy cập</h1>
            <p class="muted"><?= e($errorMessage ?? 'Bạn không có quyền thực hiện thao tác hoặc truy cập trang này.') ?></p>
            <div class="flex" style="justify-content:center;">
                <a href="/" class="btn btn-primary">Về trang chủ</a>
                <a href="/store" class="btn btn-secondary">Kho mã nguồn</a>
            </div>
        </div>
    </div>
</section>
