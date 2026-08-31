<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_start_once();

// Already logged in
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email']      ?? '');
    $password   = $_POST['password']        ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name']  ?? '');

    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $result = signup($email, $password, $first_name, $last_name);
        if ($result === true) {
            flash('success', 'Welcome! Your account has been created.');
            header('Location: dashboard.php');
            exit;
        }
        $error = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — tinyUrl</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; color: #222; min-height: 100vh; display: flex; flex-direction: column; }
        nav { background: #1a1a2e; padding: 0.8rem 1.5rem; display: flex; align-items: center; gap: 1rem; }
        nav a { color: #e0e0e0; text-decoration: none; font-size: 0.9rem; }
        nav a:hover { color: #fff; }
        nav .brand { font-weight: 700; font-size: 1.1rem; color: #7b68ee; margin-right: auto; }
        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .card { background: #fff; border-radius: 12px; padding: 2.5rem 2rem; width: 100%; max-width: 440px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        h1 { font-size: 1.5rem; margin-bottom: 1.5rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.3rem; color: #444; }
        input[type=text], input[type=email], input[type=password] {
            width: 100%; padding: 0.65rem 0.9rem; border: 1.5px solid #ddd;
            border-radius: 8px; font-size: 0.95rem; outline: none; transition: border-color .2s;
        }
        input:focus { border-color: #7b68ee; }
        .field { margin-bottom: 1rem; }
        .row { display: flex; gap: 0.75rem; }
        .row .field { flex: 1; }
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
    <a href="login.php">Sign in</a>
</nav>

<main>
    <div class="card">
        <h1>Create an account</h1>

        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" action="signup.php">
            <div class="row">
                <div class="field">
                    <label for="first_name">First name</label>
                    <input type="text" id="first_name" name="first_name" maxlength="100"
                           value="<?= h($_POST['first_name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="last_name">Last name</label>
                    <input type="text" id="last_name" name="last_name" maxlength="100"
                           value="<?= h($_POST['last_name'] ?? '') ?>">
                </div>
            </div>

            <div class="field">
                <label for="email">Email address <span style="color:#c0392b">*</span></label>
                <input type="email" id="email" name="email" required maxlength="255"
                       value="<?= h($_POST['email'] ?? '') ?>">
            </div>

            <div class="field">
                <label for="password">Password <span style="color:#c0392b">*</span></label>
                <input type="password" id="password" name="password" required minlength="8">
            </div>

            <div class="field">
                <label for="confirm_password">Confirm password <span style="color:#c0392b">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>

            <button type="submit" class="btn">Create account</button>
        </form>

        <p class="footer-link">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
</main>
</body>
</html>
