<?php
$meta = order_status_meta($order['status']);
?>
<div class="stack" style="max-width:980px;">
    <div class="between">
        <div>
            <a href="/admin/orders" class="small muted">← Quay lại danh sách đơn hàng</a>
            <div class="flex" style="margin-top:6px;">
                <h1 style="margin:0;" class="mono"><?= e($order['order_code']) ?></h1>
                <span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
            </div>
        </div>
        <div class="flex flex-wrap" style="gap:8px;">
            <?php if (in_array($order['status'], ['PENDING_PAYMENT', 'EXPIRED'], true)): ?>
                <form method="post" action="/admin/orders/<?= urlencode($order['order_code']) ?>/approve">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success btn-sm">✓ Duyệt thanh toán thủ công</button>
                </form>
                <form method="post" action="/admin/orders/<?= urlencode($order['order_code']) ?>/cancel">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm">Hủy đơn</button>
                </form>
            <?php elseif ($order['status'] === 'PAID'): ?>
                <form method="post" action="/admin/orders/<?= urlencode($order['order_code']) ?>/refund" onsubmit="return confirm('Hoàn tiền và thu hồi toàn bộ License Key của đơn này?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm">Hoàn tiền & Thu hồi License</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card card-body stack-sm small">
            <h3 style="margin:0;">Thông tin khách hàng</h3>
            <div class="between"><span class="muted">Khách hàng:</span><strong><?= e($order['full_name']) ?> (<?= e($order['username']) ?>)</strong></div>
            <div class="between"><span class="muted">Email:</span><span><?= e($order['email']) ?></span></div>
            <div class="between"><span class="muted">Ngày tạo:</span><span><?= format_datetime($order['created_at']) ?></span></div>
            <div class="between"><span class="muted">Thanh toán lúc:</span><span><?= format_datetime($order['paid_at'] ?? null) ?></span></div>
        </div>
        <div class="card card-body stack-sm small">
            <h3 style="margin:0;">Chi tiết thanh toán</h3>
            <div class="between"><span class="muted">Phương thức:</span><span class="mono"><?= e($order['payment_method']) ?> (<?= e($order['payment_provider'] ?? '—') ?>)</span></div>
            <div class="between"><span class="muted">Mã giao dịch:</span><span class="mono"><?= e($order['transaction_id'] ?: '—') ?></span></div>
            <div class="between"><span class="muted">Tạm tính / Giảm giá:</span><span><?= format_vnd($order['subtotal']) ?> / -<?= format_vnd($order['discount_amount']) ?> <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span></div>
            <div class="between"><strong>Tổng thu:</strong><strong class="text-primary"><?= format_vnd($order['total']) ?></strong></div>
            <div class="xs muted">Ghi chú: <?= e($order['payment_note'] ?: '—') ?></div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã nguồn</th>
                    <th>Giá</th>
                    <th>License Key</th>
                    <th>Tên miền gắn</th>
                    <th>Trạng thái License</th>
                    <th style="text-align:right;">Quản trị License</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order['items'] as $it): ?>
                    <?php $activeLic = ($it['license_status'] ?? 'ACTIVE') === 'ACTIVE'; ?>
                    <tr>
                        <td><strong><?= e($it['product_name']) ?></strong> <span class="xs mono muted">v<?= e($it['product_version']) ?></span></td>
                        <td><?= format_vnd($it['unit_price']) ?></td>
                        <td class="mono xs text-primary"><?= e($it['license_key']) ?></td>
                        <td class="mono xs"><?= e($it['licensed_domain'] ?: '—') ?></td>
                        <td><span class="badge <?= $activeLic ? 'badge-success' : 'badge-danger' ?>"><?= e($it['license_status']) ?></span></td>
                        <td style="text-align:right;">
                            <form method="post" action="/admin/licenses/<?= (int) $it['id'] ?>/status">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="<?= $activeLic ? 'REVOKED' : 'ACTIVE' ?>">
                                <button type="submit" class="btn <?= $activeLic ? 'btn-danger' : 'btn-success' ?> btn-sm">
                                    <?= $activeLic ? 'Thu hồi' : 'Khôi phục' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
