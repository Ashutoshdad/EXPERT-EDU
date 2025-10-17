<?php
/**
 * Database Connection File
 */

// Database configuration
$dbConfig = [
    'host' => 'localhost',
    'dbname' => 'expert_edu',
    'username' => 'expert_edu_user',
    'password' => 'your_secure_password_here',
    'charset' => 'utf8mb4'
];

/**
 * Establishes a PDO database connection
 */
function getDbConnection() {
    global $dbConfig;
    
    $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    try {
        return new PDO($dsn, $dbConfig['username'], $dbConfig['password'], $options);
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        die('Database connection failed. Please try again later.');
    }
}

/**
 * Sanitizes user input
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
?>
