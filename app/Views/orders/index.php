<section class="page">
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <span class="code-pill">ORDER HISTORY</span>
                <h1 style="margin:6px 0 4px;">Lịch sử đơn hàng</h1>
            </div>
            <a href="/library" class="btn btn-primary btn-sm">Mở Thư viện mã nguồn →</a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="card card-body" style="text-align:center; padding:48px 24px;">
                <p class="muted" style="margin:0 0 16px;">Bạn chưa có đơn hàng nào.</p>
                <a href="/store" class="btn btn-primary">Khám phá kho mã nguồn</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Sản phẩm</th>
                            <th>Phương thức</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php $meta = order_status_meta($order['status']); ?>
                            <tr>
                                <td class="mono"><strong><?= e($order['order_code']) ?></strong></td>
                                <td>
                                    <?php foreach ($order['items'] as $it): ?>
                                        <div class="small"><?= e($it['product_name']) ?></div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="mono xs"><?= e($order['payment_method']) ?></td>
                                <td><strong><?= format_vnd($order['total']) ?></strong></td>
                                <td><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></td>
                                <td class="small muted"><?= format_datetime($order['created_at']) ?></td>
                                <td style="text-align:right;">
                                    <a href="/orders/<?= urlencode($order['order_code']) ?>" class="btn btn-secondary btn-sm">Chi tiết</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
