<?php
require_once __DIR__ . '/../config/db.php';

function session_start_once(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function is_logged_in(): bool {
    session_start_once();
    return !empty($_SESSION['user_id'])
        && isset($_SESSION['user_email'], $_SESSION['user_first_name']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id'         => (int) $_SESSION['user_id'],
        'email'      => (string) $_SESSION['user_email'],
        'first_name' => $_SESSION['user_first_name'] ?: null,
    ];
}

/**
 * @return true|string  true on success, error message on failure
 */
function signup(string $email, string $password, string $first_name = '', string $last_name = ''): true|string {
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid email address.';
    }
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }

    $pdo  = get_pdo();
    $hash = password_hash($password, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO tiny_users (email, password_hash, first_name, last_name)
             VALUES (:email, :hash, :first, :last)'
        );
        $stmt->execute([
            ':email' => $email,
            ':hash'  => $hash,
            ':first' => $first_name ?: null,
            ':last'  => $last_name  ?: null,
        ]);
    } catch (PDOException $e) {
        // Duplicate entry on unique email
        if ($e->getCode() === '23000') {
            return 'An account with that email already exists.';
        }
        throw $e;
    }

    $user_id = (int) $pdo->lastInsertId();
    _set_session($user_id, $email, $first_name);
    return true;
}

/**
 * @return true|string  true on success, error message on failure
 */
function login(string $email, string $password): true|string {
    $email = trim($email);
    $pdo   = get_pdo();

    $stmt = $pdo->prepare(
        'SELECT id, email, password_hash, first_name, status
         FROM tiny_users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return 'Incorrect email or password.';
    }
    if ($user['status'] !== 'active') {
        return 'Your account is ' . $user['status'] . '.';
    }

    _set_session($user['id'], $user['email'], $user['first_name'] ?? '');
    return true;
}

function logout(): void {
    session_start_once();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function _set_session(int $user_id, string $email, string $first_name): void {
    session_start_once();
    session_regenerate_id(true);
    $_SESSION['user_id']         = $user_id;
    $_SESSION['user_email']      = $email;
    $_SESSION['user_first_name'] = $first_name;
}

function require_auth(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
