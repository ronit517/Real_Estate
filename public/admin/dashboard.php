<?php


session_start();

// Include database and functions
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Require admin access
require_admin();

// Get statistics
// Total properties
$properties_query = "SELECT COUNT(*) as total FROM properties";
$properties_result = $conn->query($properties_query);
$total_properties = $properties_result->fetch_assoc()['total'];

// Total users
$users_query = "SELECT COUNT(*) as total FROM users";
$users_result = $conn->query($users_query);
$total_users = $users_result->fetch_assoc()['total'];

// Available properties
$available_query = "SELECT COUNT(*) as total FROM properties WHERE status = 'available'";
$available_result = $conn->query($available_query);
$available_properties = $available_result->fetch_assoc()['total'];

// Recent properties (last 5)
$recent_query = "SELECT p.*, u.username FROM properties p 
                 JOIN users u ON p.user_id = u.id 
                 ORDER BY p.created_at DESC LIMIT 5";
$recent_result = $conn->query($recent_query);

// Set base path for admin folder (two levels up)
$base_path = '../../';

// Include header
include '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>Admin Dashboard</h1>
        <p>Overview of your real estate platform performance</p>
    </div>
    
    <!-- Statistics Cards -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <i class="fas fa-home"></i>
            <div class="stat-number"><?php echo $total_properties; ?></div>
            <div class="stat-label">Total Properties</div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="stat-number"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-chart-line"></i>
            <div class="stat-number"><?php echo $available_properties; ?></div>
            <div class="stat-label">Available Listings</div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="dashboard-actions" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: var(--space-xl); margin-bottom: var(--space-xxl);">
        <div class="form-container" style="max-width: 100%; margin: 0; text-align: center;">
            <i class="fas fa-tasks" style="font-size: 2.5rem; color: var(--primary); margin-bottom: var(--space-md);"></i>
            <h3>Property Management</h3>
            <p style="color: var(--text-muted); margin-bottom: var(--space-lg);">Review, edit, or remove property listings from the site.</p>
            <a href="../index.php" class="btn btn-primary btn-block">
                <i class="fas fa-external-link-alt"></i> View All Properties
            </a>
        </div>
        
        <div class="form-container" style="max-width: 100%; margin: 0; text-align: center;">
            <i class="fas fa-user-shield" style="font-size: 2.5rem; color: var(--primary); margin-bottom: var(--space-md);"></i>
            <h3>User Management</h3>
            <p style="color: var(--text-muted); margin-bottom: var(--space-lg);">Manage user accounts, roles, and permissions.</p>
            <a href="manage_users.php" class="btn btn-secondary btn-block">
                <i class="fas fa-users-cog"></i> Manage Users
            </a>
        </div>
    </div>
    
    <!-- Recent Properties -->
    <div class="table-container mt-2">
        <h2>Recent Properties</h2>
        
        <?php if ($recent_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Location</th>
                        <th>Price</th>
                        <th>Posted By</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($property = $recent_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $property['id']; ?></td>
                            <td><?php echo sanitize_input($property['title']); ?></td>
                            <td><?php echo sanitize_input($property['location']); ?></td>
                            <td><?php echo format_price($property['price']); ?></td>
                            <td><?php echo sanitize_input($property['username']); ?></td>
                            <td><?php echo ucfirst(sanitize_input($property['status'])); ?></td>
                            <td>
                                <a href="../property_details.php?id=<?php echo $property['id']; ?>" class="btn btn-primary" style="padding: 0.5rem;">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="../edit_property.php?id=<?php echo $property['id']; ?>" class="btn btn-secondary" style="padding: 0.5rem;">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No properties yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
