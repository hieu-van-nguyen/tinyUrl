<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_once();

$user      = current_user();
$error     = null;
$result    = null;
$short_url = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $original_url = trim($_POST['original_url'] ?? '');
    $custom_code  = $user ? trim($_POST['custom_code'] ?? '') : null;
    $expires_at   = null;

    if (!empty($_POST['expires_at']) && $user) {
        // Validate and reformat the date
        $dt = DateTime::createFromFormat('Y-m-d', trim($_POST['expires_at']));
        if ($dt && $dt > new DateTime()) {
            $expires_at = $dt->format('Y-m-d 23:59:59');
        } else {
            $error = 'Expiry date must be a future date (YYYY-MM-DD).';
        }
    }

    if (!$error) {
        $result = create_short_url(
            $original_url,
            $user['id'] ?? null,
            ($custom_code !== '') ? $custom_code : null,
            $expires_at
        );

        if (is_string($result)) {
            $error = $result;
        } else {
            $short_url = short_link($result['short_code']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>tinyUrl — Shorten Any Link</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; color: #222; min-height: 100vh; display: flex; flex-direction: column; }
        nav { background: #1a1a2e; padding: 0.8rem 1.5rem; display: flex; align-items: center; gap: 1rem; }
        nav a { color: #e0e0e0; text-decoration: none; font-size: 0.9rem; }
        nav a:hover { color: #fff; }
        nav .brand { font-weight: 700; font-size: 1.1rem; color: #7b68ee; margin-right: auto; }
        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .card { background: #fff; border-radius: 12px; padding: 2.5rem 2rem; width: 100%; max-width: 560px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        h1 { font-size: 1.6rem; margin-bottom: 0.4rem; }
        .subtitle { color: #666; margin-bottom: 2rem; font-size: 0.95rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.3rem; color: #444; }
        input[type=url], input[type=text], input[type=date] {
            width: 100%; padding: 0.65rem 0.9rem; border: 1.5px solid #ddd;
            border-radius: 8px; font-size: 0.95rem; outline: none; transition: border-color .2s;
        }
        input:focus { border-color: #7b68ee; }
        .field { margin-bottom: 1.1rem; }
        .hint { font-size: 0.78rem; color: #888; margin-top: 0.25rem; }
        .btn { width: 100%; padding: 0.75rem; background: #7b68ee; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background .2s; }
        .btn:hover { background: #6a57d4; }
        .error { background: #fff0f0; border: 1px solid #ffb3b3; color: #c0392b; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; }
        .success { background: #f0fff4; border: 1px solid #a8e6cf; color: #27ae60; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .success strong { display: block; margin-bottom: 0.4rem; }
        .short-link { font-family: monospace; font-size: 1rem; word-break: break-all; }
        .copy-btn { margin-top: 0.5rem; background: #27ae60; color: #fff; border: none; border-radius: 6px; padding: 0.4rem 0.9rem; cursor: pointer; font-size: 0.85rem; }
        .copy-btn:hover { background: #219150; }
        .separator { border: none; border-top: 1px solid #eee; margin: 1.5rem 0; }
        footer { text-align: center; padding: 1rem; font-size: 0.8rem; color: #aaa; }
    </style>
</head>
<body>
<nav>
    <span class="brand">tinyUrl</span>
    <?php if ($user): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Sign out (<?= h($user['first_name'] ?? $user['email']) ?>)</a>
    <?php else: ?>
        <a href="login.php">Sign in</a>
    <?php endif; ?>
</nav>

<main>
    <div class="card">
        <h1>Shorten a URL</h1>
        <p class="subtitle">Paste your long link below — no account required.</p>

        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($short_url): ?>
            <div class="success">
                <strong>Your short link is ready!</strong>
                <span class="short-link" id="short-link"><?= h($short_url) ?></span>
                <button class="copy-btn" onclick="copyLink()">Copy</button>
            </div>
        <?php endif; ?>

        <form method="post" action="home.php">
            <div class="field">
                <label for="original_url">Long URL</label>
                <input type="url" id="original_url" name="original_url"
                       placeholder="https://example.com/very/long/path"
                       value="<?= h($_POST['original_url'] ?? '') ?>" required>
            </div>

            <?php if ($user): ?>
                <div class="field">
                    <label for="custom_code">Custom code <span style="font-weight:400;color:#888">(optional)</span></label>
                    <input type="text" id="custom_code" name="custom_code"
                           placeholder="my-link" maxlength="10"
                           value="<?= h($_POST['custom_code'] ?? '') ?>">
                    <p class="hint">1–10 characters: letters, numbers, hyphens, underscores. Leave blank to auto-generate.</p>
                </div>
                <div class="field">
                    <label for="expires_at">Expiry date <span style="font-weight:400;color:#888">(optional)</span></label>
                    <input type="date" id="expires_at" name="expires_at"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                           value="<?= h($_POST['expires_at'] ?? '') ?>">
                    <p class="hint">Leave blank for a permanent link.</p>
                </div>
            <?php else: ?>
                <p class="hint" style="margin-bottom:1.2rem;">
                    <a href="login.php">Sign in</a> to set a custom code or expiry date.
                </p>
            <?php endif; ?>

            <button type="submit" class="btn">Shorten URL</button>
        </form>
    </div>
</main>

<footer>tinyUrl &copy; <?= date('Y') ?></footer>

<script>
function copyLink() {
    const text = document.getElementById('short-link').textContent;
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.querySelector('.copy-btn');
        btn.textContent = 'Copied!';
        setTimeout(() => btn.textContent = 'Copy', 2000);
    });
}
</script>
</body>
</html>
