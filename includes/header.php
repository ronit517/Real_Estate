<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include functions
require_once __DIR__ . '/functions.php';

// Determine project root path (e.g., /Real_Estate/)
$script_path = $_SERVER['SCRIPT_NAME'];
$project_root = substr($script_path, 0, strpos($script_path, '/public/') + 1);

// This ensures paths work whether we are in /public/ or /public/admin/
if (!isset($base_path)) {
    // We'll use $project_root for most things, but keep $base_path for backward compatibility
    $base_path = $project_root . 'public/'; 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real Estate Listing Platform</title>
    
    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- CSS Stylesheet -->
    <link rel="stylesheet" href="<?php echo $project_root; ?>assets/css/style.css">
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="<?php echo $project_root; ?>public/index.php">
                    <i class="fas fa-home"></i> RealEstate
                </a>
            </div>
            
            <ul class="nav-menu">
                <li><a href="<?php echo $project_root; ?>public/index.php"><i class="fas fa-list"></i> Properties</a></li>
                
                <?php if (is_logged_in() && is_admin()): ?>
                    <li><a href="<?php echo $project_root; ?>public/add_property.php"><i class="fas fa-plus"></i> Add Property</a></li>
                    <li><a href="<?php echo $project_root; ?>public/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="<?php echo $project_root; ?>public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="<?php echo $project_root; ?>public/login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    
    <!-- Main Content Area -->
    <main class="main-content">
        <div class="container">
            <?php 
            // Display flash messages (success or error)
            display_flash_message(); 
            ?>
