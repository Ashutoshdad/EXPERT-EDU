<?php
define('BASE_PATH', dirname(dirname(__DIR__)));
require_once __DIR__ . '/includes/config.php';

// Initialize auth
$auth = new Auth($db);

// Log the user out
$auth->logout();

// Redirect to login page
header('Location: login.php');
exit();
