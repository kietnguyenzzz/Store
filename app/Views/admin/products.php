<div class="stack">
    <div class="between">
        <div>
            <span class="code-pill">PRODUCTS</span>
            <h1 style="margin:4px 0 0;">Quản lý mã nguồn (<?= count($products) ?>)</h1>
        </div>
        <a href="/admin/products/new" class="btn btn-primary">+ Đăng mã nguồn mới</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã / Tên mã nguồn</th>
                    <th>Danh mục</th>
                    <th>Giá bán</th>
                    <th>Gói ZIP</th>
                    <th>Bán / Tải</th>
                    <th>Trạng thái</th>
                    <th style="text-align:right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <span class="code-pill"><?= e($p['product_code']) ?></span>
                            <span class="badge badge-muted xs mono">v<?= e($p['version']) ?></span>
                            <div><strong><?= e($p['name']) ?></strong></div>
                        </td>
                        <td class="small muted"><?= e($p['category_name']) ?></td>
                        <td class="small">
                            <strong><?= format_vnd(effective_price($p)) ?></strong>
                            <?php if (has_discount($p)): ?>
                                <div class="xs muted" style="text-decoration:line-through;"><?= format_vnd($p['price']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="xs">
                            <?php if (!empty($p['file_path'])): ?>
                                <span class="badge badge-success">ZIP (<?= format_bytes((int) $p['file_size']) ?>)</span>
                            <?php elseif (!empty($p['external_download_url'])): ?>
                                <span class="badge badge-info">Link ngoài</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Chưa có file</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= (int) $p['sales_count'] ?> bán · <?= (int) $p['download_count'] ?> tải</td>
                        <td>
                            <div class="flex" style="gap:6px;">
                                <span class="badge <?= $p['active'] ? 'badge-success' : 'badge-danger' ?>"><?= $p['active'] ? 'Đang bán' : 'Đang ẩn' ?></span>
                                <?php if ($p['featured']): ?><span class="badge badge-primary">Nổi bật</span><?php endif; ?>
                            </div>
                        </td>
                        <td style="text-align:right;">
                            <div class="flex" style="justify-content:flex-end; gap:6px;">
                                <a href="/admin/products/<?= (int) $p['id'] ?>/edit" class="btn btn-secondary btn-sm">Sửa</a>
                                <form method="post" action="/admin/products/<?= (int) $p['id'] ?>/toggle-featured">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-sm"><?= $p['featured'] ? 'Bỏ nổi bật' : 'Nổi bật' ?></button>
                                </form>
                                <form method="post" action="/admin/products/<?= (int) $p['id'] ?>/toggle-active">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-sm"><?= $p['active'] ? 'Ẩn' : 'Hiện' ?></button>
                                </form>
                                <?php if ((int) $p['sales_count'] === 0): ?>
                                    <form method="post" action="/admin/products/<?= (int) $p['id'] ?>/delete" onsubmit="return confirm('Xóa vĩnh viễn mã nguồn này?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
