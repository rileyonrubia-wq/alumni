<?php
// Root configuration file
session_start();

// Define absolute path
define('ROOT_PATH', dirname(__FILE__));

// Database configuration
$host = 'localhost';
$dbname = 'college_alumni_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Define base URL configuration
define('BASE_URL', 'http://localhost/college-alumni-system');

// User roles
define('ROLE_ALUMNI', 'alumni');
define('ROLE_ADMIN', 'admin');

// Core functions that need to be available immediately
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function setAlert($message, $type = 'success') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo "<div class='alert alert-{$alert['type']}'>{$alert['message']}</div>";
        unset($_SESSION['alert']);
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

// Include the rest of the common functions
require_once ROOT_PATH . '/includes/functions.php';
?>