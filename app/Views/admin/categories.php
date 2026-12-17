<div class="stack">
    <div>
        <span class="code-pill">CATEGORIES</span>
        <h1 style="margin:4px 0 0;">Quản lý danh mục</h1>
    </div>

    <div class="detail-grid">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tên danh mục</th><th>Slug</th><th>Số SP</th><th>Thứ tự</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['name']) ?></strong>
                                <div class="xs muted"><?= e($c['description']) ?></div>
                            </td>
                            <td class="mono xs"><?= e($c['slug']) ?></td>
                            <td><?= (int) $c['product_count'] ?></td>
                            <td><?= (int) $c['sort_order'] ?></td>
                            <td><span class="badge <?= $c['active'] ? 'badge-success' : 'badge-danger' ?>"><?= $c['active'] ? 'Hoạt động' : 'Đang ẩn' ?></span></td>
                            <td style="text-align:right;">
                                <div class="flex" style="justify-content:flex-end; gap:6px;">
                                    <details class="inline-edit-details">
                                        <summary class="btn btn-secondary btn-sm">Sửa</summary>
                                        <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/update" class="card card-body stack-sm inline-edit-popover">
                                            <?= csrf_field() ?>
                                            <div class="field">
                                                <label class="xs">Tên danh mục</label>
                                                <input name="name" class="input" value="<?= e($c['name']) ?>" required>
                                            </div>
                                            <div class="field">
                                                <label class="xs">Slug</label>
                                                <input name="slug" class="input mono" value="<?= e($c['slug']) ?>">
                                            </div>
                                            <div class="field">
                                                <label class="xs">Mô tả</label>
                                                <input name="description" class="input" value="<?= e($c['description']) ?>">
                                            </div>
                                            <div class="field">
                                                <label class="xs">Thứ tự</label>
                                                <input name="sort_order" type="number" class="input" value="<?= (int) $c['sort_order'] ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Lưu thay đổi</button>
                                        </form>
                                    </details>
                                    <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/toggle">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost btn-sm"><?= $c['active'] ? 'Ẩn' : 'Bật' ?></button>
                                    </form>
                                    <?php if ((int) $c['product_count'] === 0): ?>
                                        <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/delete" onsubmit="return confirm('Xóa danh mục này?');">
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

        <form method="post" action="/admin/categories" class="card card-body stack-sm">
            <?= csrf_field() ?>
            <h3 style="margin:0;">Thêm danh mục mới</h3>
            <div class="field">
                <label for="name">Tên danh mục *</label>
                <input id="name" name="name" class="input" required>
            </div>
            <div class="field">
                <label for="slug">Slug (để trống sẽ tự tạo)</label>
                <input id="slug" name="slug" class="input mono">
            </div>
            <div class="field">
                <label for="description">Mô tả</label>
                <textarea id="description" name="description" class="input" style="min-height:80px;"></textarea>
            </div>
            <div class="field">
                <label for="sort_order">Thứ tự hiển thị</label>
                <input id="sort_order" name="sort_order" type="number" value="0" class="input">
            </div>
            <button type="submit" class="btn btn-primary">Tạo danh mục</button>
        </form>
    </div>
</div>
