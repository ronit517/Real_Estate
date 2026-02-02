<?php
session_start();

// 1. Include database and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// 2. Check if user is logged in
require_login();

// 3. Setup variables
$errors = array();

// 4. If form is submitted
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
        if (empty($house_type)) $errors[] = "Please select a house type.";
        
        // If there are no errors, save to database
        if (empty($errors)) {
            // SQL to insert property
            $sql = "INSERT INTO properties (user_id, title, description, location, price, house_type, bedrooms, bathrooms, area_sqft, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isssdsiiis", $_SESSION['user_id'], $title, $description, $location, $price, $house_type, $bedrooms, $bathrooms, $area_sqft, $status);
            
            if ($stmt->execute()) {
                $property_id = $stmt->insert_id;
                
                // Handle image uploads
                if (isset($_FILES['property_images'])) {
                    $files = $_FILES['property_images'];
                    
                    // Loop through each uploaded file
                    for ($i = 0; $i < count($files['name']); $i++) {
                        if ($files['error'][$i] === 0) {
                            // Prepare file info
                            $tmp_name = $files['tmp_name'][$i];
                            $name = time() . "_" . basename($files['name'][$i]);
                            $dest = "../uploads/properties/" . $name;
                            
                            // Move file to uploads folder
                            if (move_uploaded_file($tmp_name, $dest)) {
                                $image_path = "uploads/properties/" . $name;
                                $is_primary = ($i === 0) ? 1 : 0; // First image is primary
                                
                                // Save image path to database
                                $img_sql = "INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)";
                                $img_stmt = $conn->prepare($img_sql);
                                $img_stmt->bind_param("isi", $property_id, $image_path, $is_primary);
                                $img_stmt->execute();
                                $img_stmt->close();
                            }
                        }
                    }
                }
                
                $_SESSION['success_message'] = "Property added successfully!";
                redirect('index.php');
            } else {
                $errors[] = "Database error: could not add property.";
            }
            $stmt->close();
        }
    }
}

// 5. Show the page header
include '../includes/header.php';
?>

<div class="form-container" style="max-width: 800px;">
    <h2><i class="fas fa-plus-circle"></i> Add New Property</h2>
    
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
    
    <form method="POST" action="add_property.php" enctype="multipart/form-data" id="addPropertyForm">
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        
        <!-- Title -->
        <div class="form-group">
            <label for="title"><i class="fas fa-heading"></i> Property Title *</label>
            <input type="text" id="title" name="title" 
                   placeholder="e.g., Luxury Villa with Pool" required>
        </div>
        
        <!-- Description -->
        <div class="form-group">
            <label for="description"><i class="fas fa-align-left"></i> Description</label>
            <textarea id="description" name="description" rows="5" 
                      placeholder="Describe the property..."></textarea>
        </div>
        
        <!-- Location -->
        <div class="form-group">
            <label for="location"><i class="fas fa-map-marker-alt"></i> Location *</label>
            <input type="text" id="location" name="location" 
                   placeholder="e.g., Kathmandu" required>
        </div>
        
        <!-- Price -->
        <div class="form-group">
            <label for="price"><i class="fas fa-tag"></i> Price (Rs.) *</label>
            <input type="number" id="price" name="price" 
                   placeholder="e.g., 10000000" step="0.01" required>
        </div>
        
        <!-- House Type -->
        <div class="form-group">
            <label for="house_type"><i class="fas fa-home"></i> House Type *</label>
            <select id="house_type" name="house_type" required>
                <option value="">Select Type</option>
                <option value="apartment">Apartment</option>
                <option value="house">House</option>
                <option value="villa">Villa</option>
                <option value="condo">Condo</option>
                <option value="townhouse">Townhouse</option>
                <option value="land">Land</option>
            </select>
        </div>
        
        <!-- Bedrooms -->
        <div class="form-group">
            <label for="bedrooms"><i class="fas fa-bed"></i> Bedrooms</label>
            <input type="number" id="bedrooms" name="bedrooms" 
                   value="0" min="0">
        </div>
        
        <!-- Bathrooms -->
        <div class="form-group">
            <label for="bathrooms"><i class="fas fa-bath"></i> Bathrooms</label>
            <input type="number" id="bathrooms" name="bathrooms" 
                   value="0" min="0">
        </div>
        
        <!-- Area -->
        <div class="form-group">
            <label for="area_sqft"><i class="fas fa-ruler-combined"></i> Area (sqft)</label>
            <input type="number" id="area_sqft" name="area_sqft" 
                   placeholder="e.g., 2000" min="0">
        </div>
        
        <!-- Status -->
        <div class="form-group">
            <label for="status"><i class="fas fa-info-circle"></i> Status</label>
            <select id="status" name="status">
                <option value="available">Available</option>
                <option value="sold">Sold</option>
                <option value="pending">Pending</option>
            </select>
        </div>
        
        <!-- Property Images -->
        <div class="form-group">
            <label for="property_images"><i class="fas fa-images"></i> Property Images</label>
            <input type="file" id="property_images" name="property_images[]" 
                   accept="image/*" multiple>
            <small>You can upload up to 5 images (JPG, PNG, GIF only, max 5MB each)</small>
        </div>
        
        <!-- Submit Button -->
        <div class="form-group">
            <button type="submit" class="btn btn-success btn-block">
                <i class="fas fa-plus-circle"></i> Add Property
            </button>
            <a href="index.php" class="btn btn-secondary btn-block mt-1">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
