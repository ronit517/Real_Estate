<?php
session_start();

// 1. Include the configuration and common functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// 2. If already logged in, go to dashboard
if (is_logged_in() && is_admin()) {
    redirect('admin/dashboard.php');
}

// 3. Variables to hold data and errors
$login_input = "";
$errors = array();

// 4. Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Check security token
    if (!verify_token($_POST['csrf_token'])) {
        $errors[] = "Security check failed.";
    } else {
        // Clean the inputs
        $login_input = clean_input($_POST['login_input']);
        $password = $_POST['password'];

        // Simple validation
        if (empty($login_input)) {
            $errors[] = "Username or Email is required.";
        }
        if (empty($password)) {
            $errors[] = "Password is required.";
        }

        // If no errors, check database
        if (empty($errors)) {
            // SQL query to find the admin
            $sql = "SELECT * FROM users WHERE (email = ? OR username = ?) AND role = 'admin'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $login_input, $login_input);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                // Admin found, now check password
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    // Success! Store info in session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    
                    $_SESSION['success_message'] = "Login successful!";
                    redirect('admin/dashboard.php');
                } else {
                    $errors[] = "Wrong password.";
                }
            } else {
                $errors[] = "Admin user not found.";
            }
            $stmt->close();
        }
    }
}

// 5. Show the page
include '../includes/header.php';
?>

<div class="container" style="max-width: 450px; margin-top: 50px;">
    <div class="form-container">
        <h2 class="text-center">Admin Login</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo generate_token(); ?>">

            <div class="form-group">
                <label>Username or Email</label>
                <input type="text" name="login_input" value="<?php echo $login_input; ?>" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
