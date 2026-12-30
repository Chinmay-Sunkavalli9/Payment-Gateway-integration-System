
<?php

// Database and Razorpay configuration
$configFile = __DIR__ . '/local.php';

if (!file_exists($configFile)) {
    die('Configuration file is missing. Please create config/local.php');
}

$config = require $configFile;

// Database configuration
define('DB_HOST', $config['DB_HOST']);
define('DB_NAME', $config['DB_NAME']);
define('DB_USER', $config['DB_USER']);
define('DB_PASS', $config['DB_PASS']);
define('DB_CHARSET', 'utf8mb4');

// Razorpay configuration
define('RAZORPAY_KEY_ID', $config['RAZORPAY_KEY_ID']);
define('RAZORPAY_KEY_SECRET', $config['RAZORPAY_KEY_SECRET']);

// PDO database connection
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {

        $dsn = "mysql:host=" . DB_HOST
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $pdo = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                $options
            );

        } catch (PDOException $e) {

            error_log($e->getMessage());

            die('Database connection failed. Please check configuration.');
        }
    }

    return $pdo;
}
