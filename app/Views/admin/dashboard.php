<div class="stack">
    <div class="between">
        <div>
            <span class="code-pill">OPERATIONS DASHBOARD</span>
            <h1 style="margin:4px 0 0;">Tổng quan vận hành</h1>
        </div>
        <a href="/admin/products/new" class="btn btn-primary">+ Đăng mã nguồn mới</a>
    </div>

    <div class="grid grid-4">
        <div class="card kpi-card">
            <div class="kpi-label">Tổng doanh thu</div>
            <div class="kpi-val text-primary"><?= format_vnd($metrics['total_revenue']) ?></div>
            <div class="xs muted"><?= (int) $metrics['paid_orders'] ?> đơn đã thanh toán</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-label">Đơn chờ thanh toán</div>
            <div class="kpi-val text-warning"><?= (int) $metrics['pending_orders'] ?></div>
            <div class="xs muted"><a href="/admin/orders?status=PENDING_PAYMENT" class="text-primary">Xem đơn chờ →</a></div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-label">Mã nguồn đang bán</div>
            <div class="kpi-val"><?= (int) $metrics['active_products'] ?></div>
            <div class="xs muted"><?= number_format((int) $metrics['total_downloads']) ?> lượt tải</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-label">Khách hàng</div>
            <div class="kpi-val text-success"><?= (int) $metrics['total_customers'] ?></div>
            <div class="xs muted">Tài khoản đăng ký</div>
        </div>
    </div>

    <?php $checklist = $metrics['checklist'] ?? null; ?>
    <?php if ($checklist && $checklist['completed'] < $checklist['total']): ?>
        <div class="card card-body stack-sm checklist-card">
            <div class="between">
                <div>
                    <span class="code-pill">GO-LIVE READINESS</span>
                    <h3 style="margin:4px 0 2px;">Checklist sẵn sàng vận hành (<?= (int) $checklist['completed'] ?>/<?= (int) $checklist['total'] ?>)</h3>
                    <div class="xs muted">Hoàn tất các bước dưới đây để vận hành thực tế — sau đó bạn chỉ cần đăng sản phẩm mới.</div>
                </div>
                <span class="badge badge-primary mono"><?= (int) $checklist['percent'] ?>%</span>
            </div>
            <div class="progress-bar" aria-hidden="true">
                <span style="width: <?= (int) $checklist['percent'] ?>%;"></span>
            </div>
            <div class="checklist-grid">
                <?php foreach ($checklist['items'] as $item): ?>
                    <div class="checklist-item <?= $item['done'] ? 'is-done' : '' ?>">
                        <div class="checklist-dot"><?= $item['done'] ? '✓' : '•' ?></div>
                        <div style="flex:1; min-width:0;">
                            <div class="small"><strong><?= e($item['title']) ?></strong></div>
                            <div class="xs muted"><?= e($item['detail']) ?></div>
                        </div>
                        <?php if (!$item['done']): ?>
                            <a href="<?= e($item['action_url']) ?>" class="btn btn-secondary btn-sm"><?= e($item['action_label']) ?></a>
                        <?php else: ?>
                            <span class="badge badge-success xs">Xong</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 14-day Revenue Bar Chart (Pure Inline SVG — zero external chart dependency) -->
    <div class="card card-body stack-sm">
        <div class="between">
            <h3 style="margin:0;">Doanh thu 14 ngày gần nhất</h3>
            <span class="xs muted">Đơn vị: VNĐ (chỉ tính đơn PAID)</span>
        </div>
        <?php
        $days = $metrics['chart_days'];
        $maxRev = (float) $metrics['chart_max_revenue'];
        ?>
        <div style="display:grid; grid-template-columns: repeat(14, minmax(0, 1fr)); gap:8px; align-items:end; height:170px; padding-top:16px;">
            <?php foreach ($days as $d): ?>
                <?php $pct = $d['revenue'] > 0 ? max(8, (int) round(($d['revenue'] / $maxRev) * 100)) : 3; ?>
                <div style="display:flex; flex-direction:column; align-items:center; gap:6px; height:100%; justify-content:flex-end;" title="<?= e($d['label']) ?>: <?= format_vnd($d['revenue']) ?> (<?= (int) $d['orders'] ?> đơn)">
                    <div style="width:100%; max-width:34px; height:<?= $pct ?>%; border-radius:6px 6px 2px 2px; background:<?= $d['revenue'] > 0 ? 'linear-gradient(180deg, var(--primary-hover), var(--accent))' : 'var(--surface-2)' ?>;"></div>
                    <span class="xs muted mono" style="font-size:0.68rem;"><?= e($d['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card card-body stack-sm">
            <div class="between">
                <h3 style="margin:0;">Top mã nguồn bán chạy</h3>
                <a href="/admin/products" class="small text-primary">Quản lý →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Mã nguồn</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
                    <tbody>
                        <?php foreach ($metrics['top_products'] as $p): ?>
                            <tr>
                                <td>
                                    <span class="code-pill"><?= e($p['product_code']) ?></span>
                                    <div class="small"><strong><?= e($p['name']) ?></strong></div>
                                </td>
                                <td><?= (int) $p['sales_count'] ?></td>
                                <td><strong><?= format_vnd($p['revenue']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-body stack-sm">
            <div class="between">
                <h3 style="margin:0;">Đơn hàng gần đây</h3>
                <a href="/admin/orders" class="small text-primary">Tất cả →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Mã đơn</th><th>Khách</th><th>Tổng</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                        <?php if (empty($metrics['recent_orders'])): ?>
                            <tr><td colspan="4" class="muted small">Chưa có đơn hàng nào.</td></tr>
                        <?php else: ?>
                            <?php foreach ($metrics['recent_orders'] as $o): ?>
                                <?php $meta = order_status_meta($o['status']); ?>
                                <tr>
                                    <td><a href="/admin/orders/<?= urlencode($o['order_code']) ?>" class="mono small text-primary"><?= e($o['order_code']) ?></a></td>
                                    <td class="small"><?= e($o['username']) ?></td>
                                    <td class="small"><strong><?= format_vnd($o['total']) ?></strong></td>
                                    <td><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
