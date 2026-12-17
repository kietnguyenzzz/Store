<div class="stack">
    <div class="between">
        <div>
            <span class="code-pill">ORDERS</span>
            <h1 style="margin:4px 0 0;">Quản lý đơn hàng (<?= count($orders) ?>)</h1>
        </div>
        <form method="get" action="/admin/orders" class="flex flex-wrap" style="gap:8px;">
            <input name="q" class="input" style="width:220px;" value="<?= e($q) ?>" placeholder="Mã đơn, username, email...">
            <select name="status" class="input" style="width:180px;">
                <option value="">Tất cả trạng thái</option>
                <option value="PENDING_PAYMENT" <?= $statusFilter === 'PENDING_PAYMENT' ? 'selected' : '' ?>>Chờ thanh toán</option>
                <option value="PAID" <?= $statusFilter === 'PAID' ? 'selected' : '' ?>>Đã thanh toán</option>
                <option value="EXPIRED" <?= $statusFilter === 'EXPIRED' ? 'selected' : '' ?>>Hết hạn</option>
                <option value="CANCELLED" <?= $statusFilter === 'CANCELLED' ? 'selected' : '' ?>>Đã hủy</option>
                <option value="REFUNDED" <?= $statusFilter === 'REFUNDED' ? 'selected' : '' ?>>Đã hoàn tiền</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Lọc</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Sản phẩm</th>
                    <th>Tổng tiền</th>
                    <th>Cổng</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="muted small">Chưa có đơn hàng nào khớp bộ lọc.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <?php $meta = order_status_meta($o['status']); ?>
                        <tr>
                            <td class="mono"><strong><?= e($o['order_code']) ?></strong></td>
                            <td class="small">
                                <div><strong><?= e($o['username']) ?></strong></div>
                                <div class="xs muted"><?= e($o['email']) ?></div>
                            </td>
                            <td class="small"><?= count($o['items']) ?> mã nguồn</td>
                            <td><strong><?= format_vnd($o['total']) ?></strong></td>
                            <td class="mono xs"><?= e($o['payment_method']) ?></td>
                            <td><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></td>
                            <td class="xs muted"><?= format_datetime($o['created_at']) ?></td>
                            <td style="text-align:right;">
                                <a href="/admin/orders/<?= urlencode($o['order_code']) ?>" class="btn btn-secondary btn-sm">Quản lý</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
