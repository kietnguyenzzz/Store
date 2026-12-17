<?php if (!empty($flashSuccess) || !empty($flashError)): ?>
<div class="container">
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-error"><?= e($flashError) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>
