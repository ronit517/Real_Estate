<?php
session_start();

// 1. Include database and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// 2. Pagination - show only 9 properties per page
$per_page = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// 3. SQL Query to get properties and their first image
$sql = "SELECT p.*, u.username, 
        (SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1) as image
        FROM properties p 
        JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

// 4. Count total properties for pagination
$count_query = "SELECT COUNT(*) as total FROM properties";
$count_result = $conn->query($count_query);
$count_row = $count_result->fetch_assoc();
$total_rows = $count_row['total'];
$total_pages = ceil($total_rows / $per_page);

// 5. Show page header
include '../includes/header.php';
?>

<script>
// Base path for JavaScript AJAX calls
const BASE_PATH = '<?php echo $project_root; ?>public/';
console.log('BASE_PATH set to:', BASE_PATH);
</script>

<div class="page-header">
    <h1><i class="fas fa-building"></i> Property Listings</h1>
    <p>Admin Panel - Manage all property listings</p>
</div>

<!-- Search Container -->
<div class="search-container">
    <h3><i class="fas fa-search"></i> Search Properties</h3>
    <form class="search-form" id="searchForm" onsubmit="return false;">
        <div class="form-group">
            <label for="search_location">Location</label>
            <input type="text" id="search_location" name="location" placeholder="e.g., Kathmandu">
        </div>
        
        <div class="form-group">
            <label for="search_house_type">House Type</label>
            <select id="search_house_type" name="house_type">
                <option value="">All Types</option>
                <option value="apartment">Apartment</option>
                <option value="house">House</option>
                <option value="villa">Villa</option>
                <option value="condo">Condo</option>
                <option value="townhouse">Townhouse</option>
                <option value="land">Land</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="search_min_price">Min Price (Rs.)</label>
            <input type="number" id="search_min_price" name="min_price" placeholder="0">
        </div>
        
        <div class="form-group">
            <label for="search_max_price">Max Price (Rs.)</label>
            <input type="number" id="search_max_price" name="max_price" placeholder="100000000">
        </div>
        
        <div class="form-group">
            <label for="search_bedrooms">Bedrooms</label>
            <select id="search_bedrooms" name="bedrooms">
                <option value="">Any</option>
                <option value="1">1+</option>
                <option value="2">2+</option>
                <option value="3">3+</option>
                <option value="4">4+</option>
                <option value="5">5+</option>
            </select>
        </div>
    </form>
</div>

<!-- Loading indicator -->
<div id="loadingIndicator" class="loading hidden">
    <div class="spinner"></div>
    <p>Searching properties...</p>
</div>

<!-- Properties Grid -->
<div id="propertiesContainer" class="properties-grid">
    <?php
    if ($result->num_rows > 0) {
        while ($property = $result->fetch_assoc()) {
            // Get the image path
            $image_path = $property['image'] ? $project_root . $property['image'] : $project_root . 'assets/images/no-image.jpg';
            ?>
            
            <div class="property-card">
                <div class="property-image-container">
                    <img src="<?php echo sanitize_input($image_path); ?>" 
                         alt="<?php echo sanitize_input($property['title']); ?>" 
                         class="property-image"
                         onerror="this.src='<?php echo $project_root; ?>assets/images/no-image.jpg'">
                    <span class="property-badge"><?php echo ucfirst(sanitize_input($property['house_type'])); ?></span>
                </div>
                
                <div class="property-content">
                    <h3 class="property-title"><?php echo sanitize_input($property['title']); ?></h3>
                    
                    <p class="property-location">
                        <i class="fas fa-map-marker-alt"></i> 
                        <?php echo sanitize_input($property['location']); ?>
                    </p>
                    
                    <div class="property-price">
                        <?php echo format_price($property['price']); ?>
                    </div>
                    
                    <div class="property-details">
                        <div class="detail-item"><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> Beds</div>
                        <div class="detail-item"><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> Baths</div>
                        <div class="detail-item"><i class="fas fa-ruler-combined"></i> <?php echo number_format($property['area_sqft']); ?> sqft</div>
                    </div>
                    
                    <div class="property-actions">
                        <a href="property_details.php?id=<?php echo $property['id']; ?>" class="btn btn-primary btn-block">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
            
            <?php
        }
    } else {
        echo '<p class="text-center">No properties found.</p>';
    }
    ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>" class="<?php echo $i === $page ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php
$stmt->close();
include '../includes/footer.php';
?>
