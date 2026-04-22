<?php
// ============================================================
//  db.php — Secure PDO database connection
// ============================================================

<?php
define('DB_HOST',   'localhost');
define('DB_NAME',   'your_database_name');
define('DB_USER',   'your_database_user');
define('DB_PASS',   'your_password');
define('DB_CHARSET','utf8mb4');


$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // always return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                    // use real prepared statements
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",      // enforce charset on connection
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Never expose the real error to the browser — log it instead
    error_log('[DB ERROR] ' . $e->getMessage());
    http_response_code(503);
    die("A database error occurred. Please try again later.");
}
