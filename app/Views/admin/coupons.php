<div class="stack">
    <div>
        <span class="code-pill">COUPONS</span>
        <h1 style="margin:4px 0 0;">Quản lý mã giảm giá</h1>
    </div>

    <div class="detail-grid">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã</th><th>Giảm</th><th>Đơn tối thiểu</th><th>Đã dùng</th><th>Hết hạn</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($coupons as $c): ?>
                        <tr>
                            <td class="mono"><strong><?= e($c['code']) ?></strong></td>
                            <td class="small">
                                <?= $c['discount_type'] === 'PERCENT' ? ((float) $c['discount_value'] . '%') : format_vnd($c['discount_value']) ?>
                                <?php if ($c['max_discount']): ?>
                                    <div class="xs muted">Tối đa <?= format_vnd($c['max_discount']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= format_vnd($c['min_order_amount']) ?></td>
                            <td class="small mono"><?= (int) $c['used_count'] ?> / <?= $c['usage_limit'] ?? '∞' ?></td>
                            <td class="xs muted"><?= format_datetime($c['expires_at']) ?></td>
                            <td><span class="badge <?= $c['active'] ? 'badge-success' : 'badge-danger' ?>"><?= $c['active'] ? 'Bật' : 'Tắt' ?></span></td>
                            <td style="text-align:right;">
                                <div class="flex" style="justify-content:flex-end; gap:6px;">
                                    <form method="post" action="/admin/coupons/<?= (int) $c['id'] ?>/toggle">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost btn-sm"><?= $c['active'] ? 'Tắt' : 'Bật' ?></button>
                                    </form>
                                    <form method="post" action="/admin/coupons/<?= (int) $c['id'] ?>/delete" onsubmit="return confirm('Xóa mã giảm giá này?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="post" action="/admin/coupons" class="card card-body stack-sm">
            <?= csrf_field() ?>
            <h3 style="margin:0;">Tạo mã giảm giá</h3>
            <div class="field">
                <label for="code">Mã giảm giá *</label>
                <input id="code" name="code" class="input mono" placeholder="SALE20" required>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="discount_type">Loại giảm</label>
                    <select id="discount_type" name="discount_type" class="input">
                        <option value="PERCENT">Phần trăm (%)</option>
                        <option value="FIXED">Số tiền cố định (₫)</option>
                    </select>
                </div>
                <div class="field">
                    <label for="discount_value">Giá trị *</label>
                    <input id="discount_value" name="discount_value" type="number" min="1" class="input" required>
                </div>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="min_order_amount">Đơn tối thiểu (₫)</label>
                    <input id="min_order_amount" name="min_order_amount" type="number" min="0" value="0" class="input">
                </div>
                <div class="field">
                    <label for="max_discount">Giảm tối đa (₫)</label>
                    <input id="max_discount" name="max_discount" type="number" min="0" class="input">
                </div>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="usage_limit">Giới hạn lượt dùng</label>
                    <input id="usage_limit" name="usage_limit" type="number" min="1" class="input" placeholder="Để trống = không giới hạn">
                </div>
                <div class="field">
                    <label for="expires_at">Ngày hết hạn</label>
                    <input id="expires_at" name="expires_at" type="datetime-local" class="input">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Tạo mã giảm giá</button>
        </form>
    </div>
</div>
