<?php
session_start();

// 1. Include database and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// 2. Check if user is logged in
require_login();

// 3. Get property ID from URL
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($property_id === 0) {
    $_SESSION['error_message'] = "Invalid property.";
    redirect('index.php');
}

// 4. Check if property exists and who owns it
$sql = "SELECT user_id FROM properties WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $property_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = "Property not found.";
    redirect('index.php');
}

$property = $result->fetch_assoc();
$stmt->close();

// 5. Check if user has permission to delete 
if (!is_admin() && $property['user_id'] != $_SESSION['user_id']) {
    $_SESSION['error_message'] = "You cannot delete this.";
    redirect('index.php');
}

// 6. Delete image files from the computer folder
$img_sql = "SELECT image_path FROM property_images WHERE property_id = ?";
$img_stmt = $conn->prepare($img_sql);
$img_stmt->bind_param("i", $property_id);
$img_stmt->execute();
$images_result = $img_stmt->get_result();

while ($image = $images_result->fetch_assoc()) {
    $file_path = '../' . $image['image_path'];
    if (file_exists($file_path)) {
        unlink($file_path); // This removes the file
    }
}
$img_stmt->close();

// 7. Delete property from the database
// (The database will automatically delete related images due to SQL CASCADE)
$delete_sql = "DELETE FROM properties WHERE id = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $property_id);

if ($delete_stmt->execute()) {
    $_SESSION['success_message'] = "Property deleted successfully!";
} else {
    $_SESSION['error_message'] = "Could not delete property.";
}

$delete_stmt->close();
redirect('index.php');
?>
