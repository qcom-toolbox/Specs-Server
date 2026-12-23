<?php
// What every page shares.

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/format.php';
require_once __DIR__ . '/logos.php';

const GLYPHS = [
    'memory' => '<path d="M3 7h18v9H3zM6 16v3M10 16v3M14 16v3M18 16v3M7 10v3M12 10v3M17 10v3"/>',
    'storage' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 15h16M8 18h4M16 18h.01"/>',
    'display' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8"/>',
    'network' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
    'board' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 8h5v5H8zM16 7v7M8 17h8"/>',
    'battery' => '<rect x="2" y="7" width="17" height="10" rx="2"/><path d="M22 11v2M6 10v4M10 10v4"/>',
    'other' => '<path d="M9 3v5M15 3v5M6 8h12v4a6 6 0 0 1-12 0zM12 18v3"/>',
];

/** A logo when there is one, otherwise a drawing. */
function art(?string $logo, string $glyph = 'other'): string
{
    $file = $logo === null ? null : logo_file($logo);
    $dark = $file === null ? null : dark_logo_file((string) $logo);
    return $file !== null
        ? '<img class="art' . ($dark === null ? '' : ' on-light') . '" src="' . h($file) . '" alt="" loading="lazy">'
            . ($dark === null ? '' : '<img class="art on-dark" src="' . h($dark) . '" alt="" loading="lazy">')
        : '<svg class="art glyph" viewBox="-6 -6 36 36" aria-hidden="true">' . GLYPHS[$glyph] . '</svg>';
}

function badge(string $format): string
{
    return $format === 'legacy'
        ? '<span class="badge legacy" title="Sent by an older version of Specs, which reports less">Legacy</span>'
        : '<span class="badge" title="Report format ' . h($format) . '">' . h($format) . '</span>';
}

function page_start(string $title, string $active): void
{
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= h($title) ?></title>
    <link rel="icon" href="icon/Icon%20128x128.png">
    <link rel="stylesheet" href="style.css">
    <script src="theme.js"></script>
</head>
<body>
<header class="bar">
    <a class="brand" href="index.php"><img src="icon/Icon%20128x128.png" alt="">Specs</a>
    <nav>
        <?php foreach (['index.php' => 'Computers', 'stats.php' => 'Statistics', 'upload.php' => 'Add yours'] as $page => $name): ?>
            <a href="<?= $page ?>"<?= $page === $active ? ' aria-current="page"' : '' ?>><?= $name ?></a>
        <?php endforeach; ?>
    </nav>
    <button type="button" class="plain" id="theme">Dark mode</button>
</header>
<main>
    <?php
}

function page_end(): void
{
    ?>
</main>
<footer>
    <a href="https://github.com/qcom-toolbox/Specs/releases">Download Specs</a>
    <a href="https://github.com/qcom-toolbox/Specs-Server">Run your own server</a>
</footer>
<div id="toast" role="status"></div>
<script src="script.js"></script>
</body>
</html>
    <?php
}

/** Shows what went wrong as a page instead of a blank one, without giving away details of the server. */
set_exception_handler(function (Throwable $problem): void {
    error_log((string) $problem);
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Specs</title><p>The server cannot reach its database right now. '
        . 'If it is yours, check database.php and the PHP error log.</p>';
});
