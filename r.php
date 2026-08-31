<?php
/**
 * Redirect handler — resolves a short code, logs the click, and redirects.
 *
 * Routing via .htaccess:  /r/{code}  →  r.php?code={code}
 * Direct access fallback: r.php?code={code}
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$code = trim($_GET['code'] ?? '');

if ($code === '' || !preg_match('/^[a-zA-Z0-9_\-]{1,10}$/', $code)) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$url = resolve_short_code($code);

if (!$url) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

// Check expiry
if ($url['expires_at'] !== null && strtotime($url['expires_at']) < time()) {
    http_response_code(410); // Gone
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head><meta charset="UTF-8"><title>Link Expired — tinyUrl</title>
    <style>body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f5f5f5;}
    .box{background:#fff;border-radius:12px;padding:2.5rem;text-align:center;box-shadow:0 4px 24px rgba(0,0,0,.08);}
    h1{color:#c0392b;}a{color:#7b68ee;}</style>
    </head>
    <body><div class="box">
        <h1>This link has expired</h1>
        <p style="margin-top:1rem;color:#666">The short link you followed is no longer active.</p>
        <p style="margin-top:1rem"><a href="home.php">Go to tinyUrl</a></p>
    </div></body>
    </html>
    <?php
    exit;
}

// Log the click (fire-and-forget; don't let analytics failure block the redirect)
try {
    log_click((int) $url['id']);
} catch (Throwable) {
    // Silently continue — analytics failure must not block the user
}

header('Location: ' . $url['original_url'], true, 301);
exit;
