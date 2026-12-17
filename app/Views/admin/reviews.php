<div class="stack">
    <div>
        <span class="code-pill">REVIEWS</span>
        <h1 style="margin:4px 0 0;">Kiểm duyệt đánh giá (<?= count($reviews) ?>)</h1>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Khách hàng</th>
                    <th>Mã nguồn</th>
                    <th>Đánh giá</th>
                    <th>Trạng thái</th>
                    <th>Ngày gửi</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr><td colspan="6" class="muted small">Chưa có đánh giá nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td class="small"><strong><?= e($r['full_name']) ?></strong><div class="xs muted">@<?= e($r['username']) ?></div></td>
                            <td class="small"><a href="/source/<?= e($r['product_slug']) ?>" class="text-primary"><?= e($r['product_name']) ?></a></td>
                            <td class="small">
                                <div class="text-warning"><?= str_repeat('★', (int) $r['rating']) ?></div>
                                <div class="soft"><?= e($r['comment']) ?></div>
                            </td>
                            <td><span class="badge <?= $r['approved'] ? 'badge-success' : 'badge-warning' ?>"><?= $r['approved'] ? 'Hiển thị' : 'Đang ẩn' ?></span></td>
                            <td class="xs muted"><?= format_datetime($r['created_at']) ?></td>
                            <td style="text-align:right;">
                                <div class="flex" style="justify-content:flex-end; gap:6px;">
                                    <form method="post" action="/admin/reviews/<?= (int) $r['id'] ?>/toggle">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost btn-sm"><?= $r['approved'] ? 'Ẩn' : 'Duyệt' ?></button>
                                    </form>
                                    <form method="post" action="/admin/reviews/<?= (int) $r['id'] ?>/delete" onsubmit="return confirm('Xóa đánh giá này?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
