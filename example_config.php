<?php
// INSTRUCTIONS:
// 1. Rename this file to 'config.php'
// 2. Change the settings below to match your server

// Database Configuration
$db_host = "127.0.0.1";
$db_user = "root";
$db_pass = "";
$db_name = "mailer";
$db_port = 3306; // or 3307 for some XAMPP setups

$db = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// SMTP Configuration (Zoho, Gmail, etc.)
define("SMTP_HOST", "smtp.example.com");
define("SMTP_USER", "your_email@example.com");
define("SMTP_PASS", "your_password_here");
define("SMTP_PORT", 587); // Usually 587 for TLS, 465 for SSL

// Sender Name
define("SMTP_FROM_NAME", "My Newsletter");

// Base URL for Unsubscribe Links
define("BASE_URL", "http://localhost/mailer");
?>