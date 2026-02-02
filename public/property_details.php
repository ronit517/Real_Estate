<?php
session_start();

// 1. Include database and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// 2. Get property ID from the URL
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($property_id === 0) {
    $_SESSION['error_message'] = "Invalid property ID.";
    redirect('index.php');
}

// 3. Fetch property details from database
// We join with users table to get the owner's name
$sql = "SELECT p.*, u.username, u.id as owner_id 
        FROM properties p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?";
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

// 4. Fetch all images for this property
$img_sql = "SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC";
$img_stmt = $conn->prepare($img_sql);
$img_stmt->bind_param("i", $property_id);
$img_stmt->execute();
$images_result = $img_stmt->get_result();

// 5. Check if the current user is the owner or an admin
$can_edit = is_logged_in() && (is_admin() || $_SESSION['user_id'] == $property['owner_id']);

// 6. Show the page header
include '../includes/header.php';
?>

    <!-- Property Title -->
    <div class="page-header" style="text-align: left; margin-bottom: var(--space-xl);">
        <h1><?php echo sanitize_input($property['title']); ?></h1>
        <p>
            <i class="fas fa-user"></i> Posted by: <?php echo sanitize_input($property['username']); ?> 
            | <i class="fas fa-clock"></i> <?php echo date('M d, Y', strtotime($property['created_at'])); ?>
        </p>
    </div>
    
    <!-- Image Gallery -->
    <?php if ($images_result->num_rows > 0): ?>
        <div class="image-gallery">
            <?php while ($image = $images_result->fetch_assoc()): ?>
                <img src="<?php echo $project_root . sanitize_input($image['image_path']); ?>" 
                     alt="Property Image" 
                     class="gallery-image"
                     onerror="this.src='<?php echo $project_root; ?>assets/images/no-image.jpg'">
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center" style="margin: var(--space-xl) 0;">
            <img src="<?php echo $project_root; ?>assets/images/no-image.jpg" alt="No Image" style="width: 100%; max-width: 600px; border-radius: var(--radius);">
        </div>
    <?php endif; ?>
    
    <!-- Property Content -->
    <div class="property-info-card" style="display: grid; grid-template-columns: 1fr 350px; gap: var(--space-xl); align-items: start;">
        <div>
            <div class="property-price" style="font-size: 2.5rem; margin: 0 0 var(--space-lg) 0;">
                <?php echo format_price($property['price']); ?>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <strong><i class="fas fa-map-marker-alt"></i> Location</strong>
                    <?php echo sanitize_input($property['location']); ?>
                </div>
                
                <div class="info-item">
                    <strong><i class="fas fa-bed"></i> Bedrooms</strong>
                    <?php echo $property['bedrooms']; ?>
                </div>
                
                <div class="info-item">
                    <strong><i class="fas fa-bath"></i> Bathrooms</strong>
                    <?php echo $property['bathrooms']; ?>
                </div>
                
                <div class="info-item">
                    <strong><i class="fas fa-ruler-combined"></i> Area</strong>
                    <?php echo number_format($property['area_sqft']); ?> sqft
                </div>
            </div>
            
            <h3 style="margin: var(--space-xl) 0 var(--space-md) 0; font-weight: 800; color: var(--primary-dark);">Description</h3>
            <p style="color: var(--text-muted); font-size: 1.1rem;">
                <?php echo nl2br(sanitize_input($property['description'])); ?>
            </p>
        </div>
        
        <div class="stat-card" style="padding: var(--space-xl);">
            <div class="property-badge" style="position: static; display: inline-block; margin-bottom: var(--space-md);">
                <?php echo ucfirst(sanitize_input($property['house_type'])); ?>
            </div>
            <p style="margin-bottom: var(--space-lg);">Status: <span style="font-weight: 700; color: var(--success);"><?php echo ucfirst(sanitize_input($property['status'])); ?></span></p>
            
            <div class="property-actions" style="flex-direction: column; width: 100%;">
                <?php if ($can_edit): ?>
                    <a href="edit_property.php?id=<?php echo $property['id']; ?>" class="btn btn-primary btn-block">
                        <i class="fas fa-edit"></i> Edit Property
                    </a>
                    
                    <a href="delete_property.php?id=<?php echo $property['id']; ?>" 
                       class="btn btn-danger btn-block"
                       onclick="return confirm('Are you sure you want to delete this property?');">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                <?php endif; ?>
                
                <a href="index.php" class="btn btn-secondary btn-block">
                    <i class="fas fa-arrow-left"></i> All Listings
                </a>
            </div>
        </div>
    </div>

<?php
$img_stmt->close();
include '../includes/footer.php';
?>
