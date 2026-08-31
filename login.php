<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_once();

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = login(
        trim($_POST['email']    ?? ''),
        $_POST['password'] ?? ''
    );
    if ($result === true) {
        $redirect = filter_input(INPUT_GET, 'redirect', FILTER_SANITIZE_URL) ?? '';
        // Only allow same-directory relative redirects (no leading slash, no protocol)
        if (
            $redirect === '' ||
            str_starts_with($redirect, '/') ||
            str_contains($redirect, '://')
        ) {
            $redirect = 'dashboard.php';
        }
        header('Location: ' . $redirect);
        exit;
    }
    $error = $result;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — tinyUrl</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; color: #222; min-height: 100vh; display: flex; flex-direction: column; }
        nav { background: #1a1a2e; padding: 0.8rem 1.5rem; display: flex; align-items: center; gap: 1rem; }
        nav a { color: #e0e0e0; text-decoration: none; font-size: 0.9rem; }
        nav a:hover { color: #fff; }
        nav .brand { font-weight: 700; font-size: 1.1rem; color: #7b68ee; margin-right: auto; }
        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .card { background: #fff; border-radius: 12px; padding: 2.5rem 2rem; width: 100%; max-width: 400px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        h1 { font-size: 1.5rem; margin-bottom: 1.5rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.3rem; color: #444; }
        input[type=email], input[type=password] {
            width: 100%; padding: 0.65rem 0.9rem; border: 1.5px solid #ddd;
            border-radius: 8px; font-size: 0.95rem; outline: none; transition: border-color .2s;
        }
        input:focus { border-color: #7b68ee; }
        .field { margin-bottom: 1.1rem; }
        .btn { width: 100%; padding: 0.75rem; background: #7b68ee; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background .2s; margin-top: 0.5rem; }
        .btn:hover { background: #6a57d4; }
        .error { background: #fff0f0; border: 1px solid #ffb3b3; color: #c0392b; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; }
        .footer-link { text-align: center; margin-top: 1.2rem; font-size: 0.88rem; color: #666; }
        .footer-link a { color: #7b68ee; text-decoration: none; }
    </style>
</head>
<body>
<nav>
    <span class="brand">tinyUrl</span>
    <a href="home.php">Home</a>
    <a href="signup.php">Sign up</a>
</nav>

<main>
    <div class="card">
        <h1>Sign in</h1>

        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" required
                       value="<?= h($_POST['email'] ?? '') ?>" autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn">Sign in</button>
        </form>

        <p class="footer-link">No account? <a href="signup.php">Create one free</a></p>
    </div>
</main>
</body>
</html>
