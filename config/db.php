<?php
define('DB_HOST', 'localhost');     
define('DB_USER', 'NP03CY4A240055');           
define('DB_PASS', '0wxallQmoB');               
define('DB_NAME', 'NP03CY4A240055'); 

// define('DB_HOST', 'localhost');     
// define('DB_USER', 'root');           
// define('DB_PASS', '');               
// define('DB_NAME', 'real_estate_db'); 

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // If connection fails, stop the script and show error
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set character encoding to UTF-8 to support special characters
$conn->set_charset("utf8mb4");

// Optional: Uncomment the line below to see successful connection message (for testing)
// echo "Database connected successfully!";

?>
