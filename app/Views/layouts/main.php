<?php
$storeName = $storeSettings['store_name'] ?? 'CodeVault Store';
$fullTitle = isset($pageTitle) && $pageTitle !== '' ? ($pageTitle . ' · ' . $storeName) : $storeName;
$metaDesc = $pageDescription ?? ($storeSettings['store_tagline'] ?? 'Kho mã nguồn chất lượng cao — Tự vận hành');
$canonicalUrl = full_url($currentPath ?? '/');
?>
<!DOCTYPE html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:site_name" content="<?= e($storeName) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <title><?= e($fullTitle) ?></title>
    <script>
        (function(){var t=localStorage.getItem('cv_theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}})();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<?= \App\Core\View::partial('partials/nav', get_defined_vars()) ?>
<?= \App\Core\View::partial('partials/alerts', get_defined_vars()) ?>

<main>
    <?= $content ?>
</main>

<?= \App\Core\View::partial('partials/footer', get_defined_vars()) ?>

<dialog class="lightbox-dialog" id="cv-lightbox" aria-label="Xem ảnh lớn">
    <img id="cv-lightbox-img" src="" alt="Preview">
</dialog>

<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
