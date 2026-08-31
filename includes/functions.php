<?php
require_once __DIR__ . '/../config/db.php';

const CODE_CHARS  = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
const CODE_LENGTH = 6;
const CODE_MAX    = 10;

// ---------------------------------------------------------------------------
// Short code helpers
// ---------------------------------------------------------------------------

function generate_short_code(): string {
    $chars  = CODE_CHARS;
    $length = strlen($chars);
    $code   = '';
    for ($i = 0; $i < CODE_LENGTH; $i++) {
        $code .= $chars[random_int(0, $length - 1)];
    }
    return $code;
}

function is_valid_custom_code(string $code): bool {
    // 1–10 chars, alphanumeric + hyphen + underscore only
    return (bool) preg_match('/^[a-zA-Z0-9_\-]{1,10}$/', $code);
}

function code_exists(string $code): bool {
    $stmt = get_pdo()->prepare('SELECT 1 FROM urls WHERE short_code = :code LIMIT 1');
    $stmt->execute([':code' => $code]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Returns a unique generated code (retries on collision, max 5 attempts).
 */
function unique_generated_code(): string {
    for ($i = 0; $i < 5; $i++) {
        $code = generate_short_code();
        if (!code_exists($code)) return $code;
    }
    throw new RuntimeException('Could not generate a unique short code. Please try again.');
}

// ---------------------------------------------------------------------------
// URL validation
// ---------------------------------------------------------------------------

function is_valid_url(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');
    return in_array($scheme, ['http', 'https'], true);
}

// ---------------------------------------------------------------------------
// Create a short URL
// ---------------------------------------------------------------------------

/**
 * @param  int|null    $user_id     Null for guests
 * @param  string|null $custom_code Only accepted when user_id is set
 * @param  string|null $expires_at  MySQL DATETIME string or null
 * @return array{short_code: string}|string  array on success, error string on failure
 */
function create_short_url(
    string  $original_url,
    ?int    $user_id     = null,
    ?string $custom_code = null,
    ?string $expires_at  = null
): array|string {
    if (!is_valid_url($original_url)) {
        return 'Please enter a valid http:// or https:// URL.';
    }

    // Custom codes only for logged-in users
    if ($custom_code !== null && $user_id === null) {
        $custom_code = null; // silently ignore
    }

    if ($custom_code !== null && $custom_code !== '') {
        if (!is_valid_custom_code($custom_code)) {
            return 'Custom code must be 1–10 characters (letters, numbers, - or _).';
        }
        if (code_exists($custom_code)) {
            return 'That custom code is already taken. Choose another.';
        }
        $short_code = $custom_code;
    } else {
        try {
            $short_code = unique_generated_code();
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }
    }

    $pdo  = get_pdo();
    $stmt = $pdo->prepare(
        'INSERT INTO urls (short_code, original_url, user_id, expires_at)
         VALUES (:code, :url, :uid, :exp)'
    );
    $stmt->execute([
        ':code' => $short_code,
        ':url'  => $original_url,
        ':uid'  => $user_id,
        ':exp'  => $expires_at ?: null,
    ]);

    return ['short_code' => $short_code];
}

// ---------------------------------------------------------------------------
// Redirect & analytics
// ---------------------------------------------------------------------------

function resolve_short_code(string $code): ?array {
    $stmt = get_pdo()->prepare(
        'SELECT id, original_url, expires_at
         FROM urls WHERE short_code = :code LIMIT 1'
    );
    $stmt->execute([':code' => $code]);
    return $stmt->fetch() ?: null;
}

function log_click(int $url_id): void {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['REMOTE_ADDR']
        ?? null;

    // Keep only first IP if comma-separated list
    if ($ip) {
        $ip = trim(explode(',', $ip)[0]);
        // Truncate to column width
        $ip = substr($ip, 0, 45);
    }

    $ua       = isset($_SERVER['HTTP_USER_AGENT'])  ? substr($_SERVER['HTTP_USER_AGENT'], 0, 65535) : null;
    $referrer = isset($_SERVER['HTTP_REFERER'])      ? substr($_SERVER['HTTP_REFERER'],    0, 65535) : null;

    $stmt = get_pdo()->prepare(
        'INSERT INTO url_analytics (url_id, ip_address, user_agent, referrer)
         VALUES (:uid, :ip, :ua, :ref)'
    );
    $stmt->execute([
        ':uid' => $url_id,
        ':ip'  => $ip,
        ':ua'  => $ua,
        ':ref' => $referrer,
    ]);
}

// ---------------------------------------------------------------------------
// Dashboard helpers
// ---------------------------------------------------------------------------

function get_user_urls(int $user_id, int $limit = 50, int $offset = 0): array {
    $stmt = get_pdo()->prepare(
        'SELECT u.id, u.short_code, u.original_url, u.expires_at, u.created_at,
                COUNT(a.id) AS click_count
         FROM urls u
         LEFT JOIN url_analytics a ON a.url_id = u.id
         WHERE u.user_id = :uid
         GROUP BY u.id
         ORDER BY u.created_at DESC
         LIMIT :lim OFFSET :off'
    );
    $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit,   PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function delete_url(int $url_id, int $user_id): bool {
    $stmt = get_pdo()->prepare(
        'DELETE FROM urls WHERE id = :id AND user_id = :uid'
    );
    $stmt->execute([':id' => $url_id, ':uid' => $user_id]);
    return $stmt->rowCount() > 0;
}

// ---------------------------------------------------------------------------
// Utility
// ---------------------------------------------------------------------------

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function short_link(string $code): string {
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Derive the app's base path from the current script location so the link
    // works whether the project is at the server root or in a subdirectory.
    $base   = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    return $scheme . '://' . $host . $base . '/r.php?code=' . rawurlencode($code);
}

function flash(string $key, ?string $value = null): ?string {
    session_start_once();
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}
