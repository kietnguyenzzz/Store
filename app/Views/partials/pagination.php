<?php if (($totalPages ?? 1) > 1): ?>
<div class="pagination">
    <?php
    $query = $baseQuery ?? [];
    for ($i = 1; $i <= $totalPages; $i++):
        $query['page'] = $i;
        $href = '?' . http_build_query($query);
    ?>
        <a href="<?= e($href) ?>" class="page-btn <?= ($page ?? 1) === $i ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>
