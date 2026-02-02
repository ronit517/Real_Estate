<?php
// Include database and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// Set header to JSON so the browser knows we are sending JSON data
header('Content-Type: application/json');

// 1. Get search numbers and words from the URL
$location = isset($_GET['location']) ? clean_input($_GET['location']) : '';
$house_type = isset($_GET['house_type']) ? clean_input($_GET['house_type']) : '';
$min_price = (isset($_GET['min_price']) && $_GET['min_price'] !== '') ? (int)$_GET['min_price'] : 0;
$max_price = (isset($_GET['max_price']) && $_GET['max_price'] !== '') ? (int)$_GET['max_price'] : 999999999;
$bedrooms = (isset($_GET['bedrooms']) && $_GET['bedrooms'] !== '') ? (int)$_GET['bedrooms'] : 0;

// 2. Build the base SQL query
$sql = "SELECT p.*, u.username, 
        (SELECT image_path FROM property_images WHERE property_id = p.id LIMIT 1) as image
        FROM properties p 
        JOIN users u ON p.user_id = u.id 
        WHERE 1=1";

// 3. Add filters based on what the user searched
$params = array();
$types = '';

if (!empty($location)) {
    $sql .= " AND p.location LIKE ?";
    $params[] = "%$location%";
    $types .= 's';
}

if (!empty($house_type)) {
    $sql .= " AND p.house_type = ?";
    $params[] = $house_type;
    $types .= 's';
}

if ($min_price > 0) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= 'i';
}

if ($max_price < 999999999) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= 'i';
}

if ($bedrooms > 0) {
    $sql .= " AND p.bedrooms >= ?";
    $params[] = $bedrooms;
    $types .= 'i';
}

$sql .= " ORDER BY p.created_at DESC";

// 4. Prepare and execute the query
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// 5. Put results into an array
$properties = array();
while ($row = $result->fetch_assoc()) {
    $image_path = $row['image'] ? $row['image'] : 'assets/images/no-image.jpg';
    
    $properties[] = array(
        'id' => $row['id'],
        'title' => $row['title'],
        'location' => $row['location'],
        'price' => format_price($row['price']),
        'house_type' => $row['house_type'],
        'image' => $image_path,
        'username' => $row['username']
    );
}

// 6. Send results back to the website
echo json_encode(array(
    'success' => true,
    'count' => count($properties),
    'properties' => $properties
));

$stmt->close();
$conn->close();
?>
