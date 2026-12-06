<?php
/**
 * config/db.php
 * Creates a PDO connection to the MySQL database.
 * Included by pages/endpoints that need database access.
 */

// Database settings for local XAMPP/Laragon development.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'smartcampus_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3307'); // XAMPP default is empty; change if needed.
define('DB_CHARSET', 'utf8mb4');

function get_db_connection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Log detailed error; show safe message to users.
        error_log('[DB] ' . $e->getMessage());
        http_response_code(500);
        exit('A database connection error occurred. Please try again later.');
    }
}
