<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to clean user input (Sanitization)
// This helps prevent XSS and keeps data clean
function clean_input($data) {
    $data = trim($data);                    
    $data = stripslashes($data);             
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8'); 
    return $data;
}

// Renaming for backward compatibility if needed, but clean_input is better
function sanitize_input($data) {
    return clean_input($data);
}

// CSRF Security Functions
function generate_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Alias for older code
function generate_csrf_token() {
    return generate_token();
}

function verify_token($token) {
    if (isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] === $token) {
        return true;
    }
    return false;
}

// Alias for older code
function verify_csrf_token($token) {
    return verify_token($token);
}

// Login and Role Checks
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($page) {
    header("Location: $page");
    exit();
}

// Helper to require login/admin
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['error_message'] = "Please login first.";
        redirect('login.php');
    }
}

function require_admin() {
    if (!is_admin()) {
        $_SESSION['error_message'] = "Admin access required.";
        redirect('login.php');
    }
}

// Simple Image Upload Function
function upload_image($file) {
    $upload_dir = '../uploads/properties/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $filename = time() . '_' . basename($file['name']);
    $target = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target)) {
        return 'uploads/properties/' . $filename;
    }
    return false;
}

// Formatting functions
function format_price($price) {
    return 'Rs. ' . number_format($price);
}

function display_flash_message() {
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
        unset($_SESSION['success_message']);
    }
    
    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-error">' . $_SESSION['error_message'] . '</div>';
        unset($_SESSION['error_message']);
    }
}
?>
