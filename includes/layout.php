<?php
declare(strict_types=1);

/**
 * Ortak sayfa başlığı, flash bildirimler ve alt bilgi şablonları.
 */

function render_head(string $title, string $basePath = '', string $bodyClass = ''): void
{
    $fullTitle = $title . ' — ' . APP_NAME;
    ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($fullTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23111114'/%3E%3Ccircle cx='16' cy='16' r='6' fill='%236366f1'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/app.css">
</head>
<body class="<?= e($bodyClass) ?>">
<?php
}

function render_flashes(): void
{
    $flashes = pop_flashes();
    if (empty($flashes)) {
        return;
    }
    echo '<div class="toast-stack" aria-live="polite">';
    foreach ($flashes as $flash) {
        $type = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
        echo '<div class="toast toast-' . e($type) . '" role="status">'
            . '<span>' . e($flash['message']) . '</span>'
            . '<button type="button" class="toast-close" aria-label="Kapat">&times;</button>'
            . '</div>';
    }
    echo '</div>';
}

function render_footer(string $basePath = ''): void
{
    ?>
    <script src="<?= e($basePath) ?>assets/js/app.js"></script>
</body>
</html>
<?php
}
