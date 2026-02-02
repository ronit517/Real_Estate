<?php


session_start();

// Include database and functions
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Require admin access
require_admin();

// Handle role change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    // Verify CSRF token
    if (verify_csrf_token($_POST['csrf_token'])) {
        $user_id = (int)$_POST['user_id'];
        $new_role = $_POST['new_role'];
        
        // Validate role
        if (in_array($new_role, ['user', 'admin'])) {
            // Prevent admin from demoting themselves
            if ($user_id == $_SESSION['user_id']) {
                $_SESSION['error_message'] = "You cannot change your own role.";
            } else {
                $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->bind_param("si", $new_role, $user_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "User role updated successfully!";
                } else {
                    $_SESSION['error_message'] = "Failed to update role.";
                }
                $stmt->close();
            }
        }
    }
    
    // Redirect to refresh page
    redirect('manage_users.php');
}

// Handle user deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Prevent admin from deleting themselves
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error_message'] = "You cannot delete your own account.";
    } else {
        // Delete user (properties and images will be deleted due to CASCADE)
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "User deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to delete user.";
        }
        $stmt->close();
    }
    
    redirect('manage_users.php');
}

// Fetch all users with property count
$users_query = "SELECT u.*, COUNT(p.id) as property_count 
                FROM users u 
                LEFT JOIN properties p ON u.id = p.user_id 
                GROUP BY u.id 
                ORDER BY u.created_at DESC";
$users_result = $conn->query($users_query);

// Set base path for admin folder (two levels up)
$base_path = '../../';

// Include header
include '../../includes/header.php';
?>

<div class="admin-container">
    <h1><i class="fas fa-users-cog"></i> Manage Users</h1>
    
    <div style="margin: 1rem 0;">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <div class="table-container">
        <h2>All Registered Users</h2>
        
        <?php if ($users_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Properties</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo sanitize_input($user['username']); ?></td>
                            <td><?php echo sanitize_input($user['email']); ?></td>
                            <td>
                                <span style="padding: 0.25rem 0.75rem; background: <?php echo $user['role'] === 'admin' ? '#667eea' : '#6c757d'; ?>; color: white; border-radius: 20px; font-size: 0.85rem;">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $user['property_count']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <!-- Change Role Form -->
                                    <form method="POST" style="display: inline-block;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="new_role" value="<?php echo $user['role'] === 'admin' ? 'user' : 'admin'; ?>">
                                        <button type="submit" name="change_role" class="btn btn-primary" style="padding: 0.5rem;">
                                            <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'user' : 'user-shield'; ?>"></i>
                                            <?php echo $user['role'] === 'admin' ? 'Make User' : 'Make Admin'; ?>
                                        </button>
                                    </form>
                                    
                                    <!-- Delete User Button -->
                                    <a href="manage_users.php?delete=<?php echo $user['id']; ?>" 
                                       class="btn btn-danger" 
                                       style="padding: 0.5rem;"
                                       onclick="return confirm('Are you sure you want to delete this user? All their properties will be deleted as well.');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span style="color: #999;">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No users found.</p>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
