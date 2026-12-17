<section class="page">
    <div class="container">
        <div class="between" style="margin-bottom:24px;">
            <div>
                <span class="code-pill">SHOPPING CART</span>
                <h1 style="margin:6px 0 4px;">Giỏ hàng của bạn</h1>
            </div>
            <a href="/store" class="btn btn-secondary btn-sm">← Tiếp tục xem mã nguồn</a>
        </div>

        <?php if (empty($summary['items'])): ?>
            <div class="card card-body" style="text-align:center; padding:52px 24px;">
                <h3 style="margin:0 0 8px;">Giỏ hàng đang trống</h3>
                <p class="muted" style="margin:0 0 18px;">Hãy chọn bộ mã nguồn phù hợp từ kho CodeVault Store.</p>
                <a href="/store" class="btn btn-primary">Khám phá kho mã nguồn</a>
            </div>
        <?php else: ?>
            <div class="detail-grid">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Mã nguồn</th>
                                <th>Phiên bản</th>
                                <th>Giá</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summary['items'] as $item): ?>
                                <tr>
                                    <td>
                                        <span class="code-pill"><?= e($item['product_code']) ?></span>
                                        <div><a href="/source/<?= e($item['slug']) ?>"><strong><?= e($item['name']) ?></strong></a></div>
                                        <div class="xs muted"><?= e($item['category_name']) ?> · <?= e($item['license_type']) ?></div>
                                    </td>
                                    <td class="mono small">v<?= e($item['version']) ?></td>
                                    <td><strong><?= format_vnd($item['effective_price']) ?></strong></td>
                                    <td style="text-align:right;">
                                        <form method="post" action="/cart/remove/<?= (int) $item['product_id'] ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form method="post" action="/checkout" class="card card-body stack">
                    <?= csrf_field() ?>
                    <h3 style="margin:0;">Thanh toán đơn hàng</h3>

                    <div class="field">
                        <label for="coupon_code">Mã giảm giá (nếu có)</label>
                        <div class="input-group">
                            <input id="coupon_code" name="coupon_code" class="input mono" placeholder="VD: CODEVAULT10">
                            <button type="button" class="btn btn-secondary" data-coupon-apply>Áp dụng</button>
                        </div>
                        <div class="coupon-feedback" data-coupon-feedback aria-live="polite"></div>
                    </div>

                    <div class="field">
                        <label>Phương thức thanh toán</label>
                        <div class="stack-sm">
                            <label class="payment-method-card">
                                <input type="radio" name="payment_method" value="VIETQR" checked>
                                <div>
                                    <strong>Chuyển khoản VietQR tự động</strong>
                                    <div class="xs muted">Quét QR ngân hàng — kích hoạt tự động trong 5 giây (SePay / Casso)</div>
                                </div>
                            </label>
                            <label class="payment-method-card">
                                <input type="radio" name="payment_method" value="VNPAY">
                                <div>
                                    <strong>Cổng thanh toán VNPay</strong>
                                    <div class="xs muted"><?= $vnpayConfigured ? 'Thẻ ATM nội địa, QR VNPay, Visa/Master' : 'Sẵn sàng khi Admin cấu hình VNPay key' ?></div>
                                </div>
                            </label>
                            <label class="payment-method-card">
                                <input type="radio" name="payment_method" value="MANUAL">
                                <div>
                                    <strong>Chuyển khoản thủ công (Admin duyệt)</strong>
                                    <div class="xs muted">Chuyển khoản và gửi biên lai qua Telegram/Zalo</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="stack-xs" style="padding-top:14px; border-top:1px solid var(--border);">
                        <div class="between small muted">
                            <span>Tạm tính (<?= (int) $summary['count'] ?> sản phẩm)</span>
                            <span class="mono"><?= format_vnd($summary['subtotal']) ?></span>
                        </div>
                        <div class="between small text-success" data-coupon-discount-row style="display:none;">
                            <span>Giảm giá</span>
                            <span class="mono" data-coupon-discount>-0₫</span>
                        </div>
                        <div class="between" style="padding-top:6px;">
                            <strong>Tổng thanh toán</strong>
                            <strong class="mono" style="font-size:1.35rem; color:var(--primary);" data-cart-total><?= format_vnd($summary['subtotal']) ?></strong>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-full">Tạo đơn & Thanh toán →</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
