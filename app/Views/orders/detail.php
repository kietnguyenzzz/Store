<?php
$meta = order_status_meta($order['status']);
$isPending = $order['status'] === 'PENDING_PAYMENT';
$isPaid = $order['status'] === 'PAID';
?>
<section class="page" <?= $isPending ? 'data-order-poll="' . e($order['order_code']) . '"' : '' ?>>
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <a href="/orders" class="small muted">← Quay lại lịch sử đơn hàng</a>
                <div class="flex" style="margin-top:6px;">
                    <h1 style="margin:0;" class="mono"><?= e($order['order_code']) ?></h1>
                    <span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
                </div>
            </div>
            <?php if ($isPaid): ?>
                <a href="/library" class="btn btn-success">Mở Thư viện & Tải mã nguồn →</a>
            <?php endif; ?>
        </div>

        <div class="detail-grid">
            <div class="stack">
                <div class="card card-body stack-sm">
                    <h3 style="margin:0;">Chi tiết mã nguồn trong đơn</h3>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mã nguồn</th>
                                    <th>Phiên bản</th>
                                    <th>Giá</th>
                                    <?php if ($isPaid): ?><th>License Key</th><th></th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td><strong><?= e($item['product_name']) ?></strong></td>
                                        <td class="mono small">v<?= e($item['product_version']) ?></td>
                                        <td><?= format_vnd($item['unit_price']) ?></td>
                                        <?php if ($isPaid): ?>
                                            <td>
                                                <span class="mono xs text-primary"><?= e($item['license_key']) ?></span>
                                                <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 7px; margin-left:6px;" data-copy="<?= e($item['license_key']) ?>">Copy</button>
                                            </td>
                                            <td style="text-align:right;">
                                                <a href="/downloads/<?= (int) $item['product_id'] ?>" class="btn btn-primary btn-sm">↓ Tải ZIP</a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="stack-sm small" style="padding-top:12px;">
                        <div class="between"><span class="muted">Tạm tính:</span><span><?= format_vnd($order['subtotal']) ?></span></div>
                        <?php if ((float) $order['discount_amount'] > 0): ?>
                            <div class="between text-success">
                                <span>Giảm giá (<?= e($order['coupon_code']) ?>):</span>
                                <span>-<?= format_vnd($order['discount_amount']) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="between" style="font-size:1.15rem; padding-top:8px; border-top:1px solid var(--border);">
                            <strong>Tổng thanh toán:</strong>
                            <strong class="text-primary"><?= format_vnd($order['total']) ?></strong>
                        </div>
                    </div>
                </div>

                <div class="card card-body stack-sm small">
                    <h3 style="margin:0;">Thông tin giao dịch</h3>
                    <div class="between"><span class="muted">Phương thức:</span><span class="mono"><?= e($order['payment_method']) ?></span></div>
                    <div class="between"><span class="muted">Ngày tạo:</span><span><?= format_datetime($order['created_at']) ?></span></div>
                    <?php if (!empty($order['paid_at'])): ?>
                        <div class="between"><span class="muted">Thanh toán lúc:</span><span><?= format_datetime($order['paid_at']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($order['transaction_id'])): ?>
                        <div class="between"><span class="muted">Mã giao dịch:</span><span class="mono"><?= e($order['transaction_id']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($order['payment_note'])): ?>
                        <div class="between"><span class="muted">Ghi chú:</span><span><?= e($order['payment_note']) ?></span></div>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="stack">
                <?php if ($isPending): ?>
                    <div class="card card-body stack">
                        <div class="between">
                            <h3 style="margin:0;">Thanh toán VietQR</h3>
                            <?php if (!empty($order['expires_at'])): ?>
                                <span class="badge badge-warning mono">Hết hạn sau: <span data-countdown="<?= e(str_replace(' ', 'T', $order['expires_at'])) ?>">30:00</span></span>
                            <?php endif; ?>
                        </div>

                        <div class="qr-card">
                            <img src="<?= e($vietQr['qr_url']) ?>" alt="Mã VietQR thanh toán">
                            <div class="small"><strong>Quét bằng app Ngân hàng bất kỳ</strong></div>
                            <div class="xs" style="color:#475569;">Hệ thống tự động kiểm tra mỗi 5 giây và mở khóa ngay khi nhận tiền.</div>
                        </div>

                        <div class="stack-sm small">
                            <div class="cred-row">
                                <span>Ngân hàng: <strong><?= e($vietQr['bank_code']) ?></strong></span>
                            </div>
                            <div class="cred-row">
                                <span>STK: <strong><?= e($vietQr['account_no']) ?></strong></span>
                                <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 8px;" data-copy="<?= e($vietQr['account_no']) ?>">Copy</button>
                            </div>
                            <div class="cred-row">
                                <span>Chủ TK: <strong><?= e($vietQr['account_name']) ?></strong></span>
                            </div>
                            <div class="cred-row">
                                <span>Số tiền: <strong class="text-primary"><?= format_vnd($vietQr['amount']) ?></strong></span>
                                <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 8px;" data-copy="<?= (int) $vietQr['amount'] ?>">Copy</button>
                            </div>
                            <div class="cred-row">
                                <span>Nội dung: <strong class="text-success"><?= e($vietQr['content']) ?></strong></span>
                                <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 8px;" data-copy="<?= e($vietQr['content']) ?>">Copy</button>
                            </div>
                        </div>

                        <?php if ($vnpayConfigured): ?>
                            <a href="/orders/<?= urlencode($order['order_code']) ?>/vnpay" class="btn btn-secondary w-full">Thanh toán qua cổng VNPay →</a>
                        <?php endif; ?>

                        <?php if ($canSimulate): ?>
                            <form method="post" action="/orders/<?= urlencode($order['order_code']) ?>/simulate-pay" style="padding-top:12px; border-top:1px dashed var(--border-strong);">
                                <?= csrf_field() ?>
                                <div class="xs muted" style="margin-bottom:8px;">Chế độ Dev Local (<code>ALLOW_PAYMENT_SIMULATION=true</code>):</div>
                                <button type="submit" class="btn btn-success w-full">✓ Mô phỏng thanh toán thành công</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($isPaid): ?>
                    <div class="card card-body stack-sm" style="border-color: rgba(16,185,129,0.4);">
                        <span class="badge badge-success" style="justify-self:start;">✓ Đã kích hoạt bản quyền</span>
                        <h3 style="margin:0;">Thanh toán hoàn tất!</h3>
                        <p class="muted small" style="margin:0;">Toàn bộ mã nguồn và License Key của bạn đã sẵn sàng trong Thư viện. Bạn có thể gắn tên miền và tải bản mới nhất bất cứ lúc nào.</p>
                        <a href="/library" class="btn btn-primary w-full">Vào Thư viện mã nguồn</a>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</section>
