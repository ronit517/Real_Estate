<?php
// Simple script to set up the admin account
require_once '../config/db.php';

echo "<h1>Admin Account Setup</h1>";

$user = "admin";
$pass = "admin123";
$email = "admin@example.com";
$role = "admin";

// 1. Check table structure (Password column length)
$res = $conn->query("DESCRIBE users");
while($row = $res->fetch_assoc()){
    if($row['Field'] == 'password'){
        echo "<p>Password column type: " . $row['Type'] . "</p>";
    }
}

// 2. Hash the password
$hashed = password_hash($pass, PASSWORD_DEFAULT);

// 2. See if admin already exists
$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $user);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) {
    // 3. Update existing admin
    $sql = "UPDATE users SET password = ?, role = ? WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $hashed, $role, $user);
    if ($stmt->execute()) {
        echo "<p style='color:green;'>SUCCESS: Admin password updated!</p>";
    } else {
        echo "<p style='color:red;'>ERROR: " . $conn->error . "</p>";
    }
} else {
    // 4. Create new admin
    $sql = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $user, $hashed, $email, $role);
    if ($stmt->execute()) {
        echo "<p style='color:green;'>SUCCESS: Admin account created!</p>";
    } else {
        echo "<p style='color:red;'>ERROR: " . $conn->error . "</p>";
    }
}

echo "<h3>Login Details:</h3>";
echo "<b>Username:</b> " . $user . "<br>";
echo "<b>Password:</b> " . $pass . "<br>";
echo "<br><a href='login.php'>Proceed to Login Page</a>";

$conn->close();
?>
