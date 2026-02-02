<?php
session_start();

// 1. Include database and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// 2. Check if user is logged in
require_login();

// 3. Get property ID from the URL
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($property_id === 0) {
    $_SESSION['error_message'] = "Invalid property ID.";
    redirect('index.php');
}

// 4. Fetch the property details from database
$sql = "SELECT * FROM properties WHERE id = ?";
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

// 5. Check if the user is allowed to edit 
if (!is_admin() && $property['user_id'] != $_SESSION['user_id']) {
    $_SESSION['error_message'] = "You cannot edit this property.";
    redirect('index.php');
}

// 6. If the form is submitted
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Check security token
    if (!verify_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        // Get and clean form data
        $title = clean_input($_POST['title']);
        $description = clean_input($_POST['description']);
        $location = clean_input($_POST['location']);
        $price = (float)$_POST['price'];
        $house_type = clean_input($_POST['house_type']);
        $bedrooms = (int)$_POST['bedrooms'];
        $bathrooms = (int)$_POST['bathrooms'];
        $area_sqft = (int)$_POST['area_sqft'];
        $status = clean_input($_POST['status']);
        
        // Basic validation
        if (empty($title)) $errors[] = "Title is required.";
        if (empty($location)) $errors[] = "Location is required.";
        if ($price <= 0) $errors[] = "Price must be more than 0.";
        
        // If no errors, update the database
        if (empty($errors)) {
            $update_sql = "UPDATE properties SET title = ?, description = ?, location = ?, price = ?, house_type = ?, bedrooms = ?, bathrooms = ?, area_sqft = ?, status = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssdsiissi", $title, $description, $location, $price, $house_type, $bedrooms, $bathrooms, $area_sqft, $status, $property_id);
            
            if ($update_stmt->execute()) {
                
                // Handle new images if uploaded
                if (isset($_FILES['property_images'])) {
                    $files = $_FILES['property_images'];
                    for ($i = 0; $i < count($files['name']); $i++) {
                        if ($files['error'][$i] === 0) {
                            $tmp_name = $files['tmp_name'][$i];
                            $name = time() . "_" . basename($files['name'][$i]);
                            $dest = "../uploads/properties/" . $name;
                            
                            if (move_uploaded_file($tmp_name, $dest)) {
                                $image_path = "uploads/properties/" . $name;
                                // Save to database (not primary)
                                $img_sql = "INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, 0)";
                                $img_stmt = $conn->prepare($img_sql);
                                $img_stmt->bind_param("is", $property_id, $image_path);
                                $img_stmt->execute();
                                $img_stmt->close();
                            }
                        }
                    }
                }
                
                $_SESSION['success_message'] = "Property updated successfully!";
                redirect('property_details.php?id=' . $property_id);
            } else {
                $errors[] = "Database error: could not update property.";
            }
            $update_stmt->close();
        }
    }
}

// 7. Get existing images for display
$img_sql = "SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC";
$img_stmt = $conn->prepare($img_sql);
$img_stmt->bind_param("i", $property_id);
$img_stmt->execute();
$images_result = $img_stmt->get_result();

// 8. Show the page header
include '../includes/header.php';
?>

<div class="form-container" style="max-width: 800px;">
    <h2><i class="fas fa-edit"></i> Edit Property</h2>
    
    <?php
    // Display errors if any
    if (!empty($errors)) {
        echo '<div class="alert alert-error">';
        foreach ($errors as $error) {
            echo '<p>' . sanitize_input($error) . '</p>';
        }
        echo '</div>';
    }
    ?>
    
    <form method="POST" action="edit_property.php?id=<?php echo $property_id; ?>" enctype="multipart/form-data">
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        
        <!-- Title -->
        <div class="form-group">
            <label for="title"><i class="fas fa-heading"></i> Property Title *</label>
            <input type="text" id="title" name="title" 
                   value="<?php echo sanitize_input($property['title']); ?>" required>
        </div>
        
        <!-- Description -->
        <div class="form-group">
            <label for="description"><i class="fas fa-align-left"></i> Description</label>
            <textarea id="description" name="description" rows="5"><?php echo sanitize_input($property['description']); ?></textarea>
        </div>
        
        <!-- Location -->
        <div class="form-group">
            <label for="location"><i class="fas fa-map-marker-alt"></i> Location *</label>
            <input type="text" id="location" name="location" 
                   value="<?php echo sanitize_input($property['location']); ?>" required>
        </div>
        
        <!-- Price -->
        <div class="form-group">
            <label for="price"><i class="fas fa-tag"></i> Price (Rs.) *</label>
            <input type="number" id="price" name="price" 
                   value="<?php echo $property['price']; ?>" step="0.01" required>
        </div>
        
        <!-- House Type -->
        <div class="form-group">
            <label for="house_type"><i class="fas fa-home"></i> House Type *</label>
            <select id="house_type" name="house_type" required>
                <option value="apartment" <?php echo $property['house_type'] === 'apartment' ? 'selected' : ''; ?>>Apartment</option>
                <option value="house" <?php echo $property['house_type'] === 'house' ? 'selected' : ''; ?>>House</option>
                <option value="villa" <?php echo $property['house_type'] === 'villa' ? 'selected' : ''; ?>>Villa</option>
                <option value="condo" <?php echo $property['house_type'] === 'condo' ? 'selected' : ''; ?>>Condo</option>
                <option value="townhouse" <?php echo $property['house_type'] === 'townhouse' ? 'selected' : ''; ?>>Townhouse</option>
                <option value="land" <?php echo $property['house_type'] === 'land' ? 'selected' : ''; ?>>Land</option>
            </select>
        </div>
        
        <!-- Bedrooms -->
        <div class="form-group">
            <label for="bedrooms"><i class="fas fa-bed"></i> Bedrooms</label>
            <input type="number" id="bedrooms" name="bedrooms" 
                   value="<?php echo $property['bedrooms']; ?>" min="0">
        </div>
        
        <!-- Bathrooms -->
        <div class="form-group">
            <label for="bathrooms"><i class="fas fa-bath"></i> Bathrooms</label>
            <input type="number" id="bathrooms" name="bathrooms" 
                   value="<?php echo $property['bathrooms']; ?>" min="0">
        </div>
        
        <!-- Area -->
        <div class="form-group">
            <label for="area_sqft"><i class="fas fa-ruler-combined"></i> Area (sqft)</label>
            <input type="number" id="area_sqft" name="area_sqft" 
                   value="<?php echo $property['area_sqft']; ?>" min="0">
        </div>
        
        <!-- Status -->
        <div class="form-group">
            <label for="status"><i class="fas fa-info-circle"></i> Status</label>
            <select id="status" name="status">
                <option value="available" <?php echo $property['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                <option value="sold" <?php echo $property['status'] === 'sold' ? 'selected' : ''; ?>>Sold</option>
                <option value="pending" <?php echo $property['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
            </select>
        </div>
        
        <!-- Existing Images -->
        <?php if ($images_result->num_rows > 0): ?>
            <div class="form-group">
                <label>Current Images</label>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">
                    <?php while ($image = $images_result->fetch_assoc()): ?>
                        <div style="position: relative;">
                            <img src="../<?php echo sanitize_input($image['image_path']); ?>" 
                                 style="width: 100%; height: 150px; object-fit: cover; border-radius: 5px;">
                            <?php if ($image['is_primary']): ?>
                                <span style="position: absolute; top: 5px; right: 5px; background: #667eea; color: white; padding: 0.25rem 0.5rem; border-radius: 3px; font-size: 0.75rem;">Primary</span>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Add New Images -->
        <div class="form-group">
            <label for="property_images"><i class="fas fa-images"></i> Add More Images</label>
            <input type="file" id="property_images" name="property_images[]" 
                   accept="image/*" multiple>
            <small>You can upload additional images (JPG, PNG, GIF only, max 5MB each)</small>
        </div>
        
        <!-- Submit Button -->
        <div class="form-group">
            <button type="submit" class="btn btn-success btn-block">
                <i class="fas fa-save"></i> Update Property
            </button>
            <a href="property_details.php?id=<?php echo $property_id; ?>" class="btn btn-secondary btn-block mt-1">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php
$img_stmt->close();
include '../includes/footer.php';
?>
