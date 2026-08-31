<?php
require_once __DIR__ . '/config.php';

// Capture credentials into constants immediately at load time.
// $dsn / $user / $passwd come from config.php.
// Using constants prevents page-level variables (e.g. $user = current_user())
// from shadowing the DB credentials when get_pdo() is called later.
define('_DB_DSN',    $dsn);
define('_DB_USER',   $user);
define('_DB_PASSWD', $passwd);

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(_DB_DSN, _DB_USER, _DB_PASSWD, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
