<?php
use App\Core\View;
?>
<section class="page">
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <span class="code-pill">SAVED ITEMS</span>
                <h1 style="margin:6px 0 4px;">Mã nguồn yêu thích</h1>
            </div>
            <a href="/store" class="btn btn-secondary btn-sm">Khám phá thêm</a>
        </div>

        <?php if (empty($products)): ?>
            <div class="card card-body" style="text-align:center; padding:48px 24px;">
                <p class="muted" style="margin:0 0 16px;">Bạn chưa lưu mã nguồn nào vào danh sách yêu thích.</p>
                <a href="/store" class="btn btn-primary">Xem kho mã nguồn</a>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($products as $product): ?>
                    <?= View::partial('partials/product-card', ['product' => $product]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
