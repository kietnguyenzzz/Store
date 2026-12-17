<div class="stack">
    <div>
        <span class="code-pill">CUSTOMERS</span>
        <h1 style="margin:4px 0 0;">Quản lý tài khoản (<?= count($users) ?>)</h1>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tài khoản</th>
                    <th>Vai trò</th>
                    <th>Đơn đã mua</th>
                    <th>Tổng chi tiêu</th>
                    <th>Ngày tham gia</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <strong><?= e($u['full_name']) ?></strong>
                            <div class="xs muted mono"><?= e($u['username']) ?> · <?= e($u['email']) ?></div>
                        </td>
                        <td><span class="badge <?= $u['role'] === 'ADMIN' ? 'badge-primary' : 'badge-muted' ?>"><?= e($u['role']) ?></span></td>
                        <td><?= (int) $u['paid_orders'] ?></td>
                        <td><strong><?= format_vnd($u['total_spent']) ?></strong></td>
                        <td class="xs muted"><?= format_datetime($u['created_at']) ?></td>
                        <td><span class="badge <?= $u['enabled'] ? 'badge-success' : 'badge-danger' ?>"><?= $u['enabled'] ? 'Hoạt động' : 'Bị khóa' ?></span></td>
                        <td style="text-align:right;">
                            <?php if ($u['role'] !== 'ADMIN'): ?>
                                <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/toggle">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-sm"><?= $u['enabled'] ? 'Khóa' : 'Mở khóa' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
