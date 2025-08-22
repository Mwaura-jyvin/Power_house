<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Admin Dashboard';

try {
    $db = Database::getInstance()->getConnection();
    
    // Get statistics
    $stats = [];
    
    // Total members
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'member' AND status = 'active'");
    $stats['total_members'] = $stmt->fetch()['count'];
    
    // Total contributions this month
    $stmt = $db->query("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM contributions 
        WHERE YEAR(payment_date) = YEAR(CURDATE()) 
        AND MONTH(payment_date) = MONTH(CURDATE())
        AND status = 'confirmed'
    ");
    $stats['monthly_contributions'] = $stmt->fetch()['total'];
    
    // Total contributions this year
    $stmt = $db->query("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM contributions 
        WHERE YEAR(payment_date) = YEAR(CURDATE())
        AND status = 'confirmed'
    ");
    $stats['yearly_contributions'] = $stmt->fetch()['total'];
    
    // Recent contributions
    $stmt = $db->query("
        SELECT c.*, u.full_name, ct.name as contribution_type
        FROM contributions c
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN contribution_types ct ON c.contribution_type_id = ct.id
        WHERE c.status = 'confirmed'
        ORDER BY c.created_at DESC
        LIMIT 10
    ");
    $recent_contributions = $stmt->fetchAll();
    
    // Pending contributions
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM contributions 
        WHERE status = 'pending'
    ");
    $stats['pending_contributions'] = $stmt->fetch()['count'];
    
    // Active notifications
    $stmt = $db->query("
        SELECT * FROM notifications 
        WHERE is_active = 1 
        AND (expires_at IS NULL OR expires_at > NOW())
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $notifications = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    $stats = [
        'total_members' => 0,
        'monthly_contributions' => 0,
        'yearly_contributions' => 0,
        'pending_contributions' => 0
    ];
    $recent_contributions = [];
    $notifications = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Power House</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
</head>
<body>
    <?php include '../includes/admin_header.php'; ?>
    
    <div class="container">
        <div class="main-content">
            <h1 class="page-title">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>
            
            <?php 
            $flash = get_flash_message();
            if ($flash): 
            ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($stats['total_members']); ?></div>
                    <div class="stat-label">Total Members</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo format_currency($stats['monthly_contributions']); ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo format_currency($stats['yearly_contributions']); ?></div>
                    <div class="stat-label">This Year</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($stats['pending_contributions']); ?></div>
                    <div class="stat-label">Pending Contributions</div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <!-- Recent Contributions -->
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Contributions</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_contributions)): ?>
                            <p class="text-muted">No contributions found.</p>
                        <?php else: ?>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Member</th>
                                            <th>Amount</th>
                                            <th>Type</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_contributions as $contribution): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($contribution['full_name']); ?></td>
                                            <td><?php echo format_currency($contribution['amount']); ?></td>
                                            <td><?php echo htmlspecialchars($contribution['contribution_type'] ?? 'N/A'); ?></td>
                                            <td><?php echo format_date($contribution['payment_date']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="contributions.php" class="btn btn-primary">View All Contributions</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3>Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-column gap-2">
                            <a href="add_member.php" class="btn btn-success">Add New Member</a>
                            <a href="record_contribution.php" class="btn btn-primary">Record Contribution</a>
                            <a href="members.php" class="btn btn-secondary">Manage Members</a>
                            <a href="reports.php" class="btn btn-warning">Generate Reports</a>
                            <a href="notifications.php" class="btn btn-info">Manage Notifications</a>
                        </div>
                    </div>
                </div>
                
                <!-- Active Notifications -->
                <div class="card">
                    <div class="card-header">
                        <h3>Active Notifications</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <p class="text-muted">No active notifications.</p>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                                <div class="alert alert-<?php echo $notification['type']; ?> mb-2">
                                    <strong><?php echo htmlspecialchars($notification['title']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="text-center mt-3">
                            <a href="notifications.php" class="btn btn-primary btn-sm">Manage Notifications</a>
                        </div>
                    </div>
                </div>
                
                <!-- System Summary -->
                <div class="card">
                    <div class="card-header">
                        <h3>System Summary</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><strong>Total Members:</strong> <?php echo number_format($stats['total_members']); ?></li>
                            <li><strong>Monthly Total:</strong> <?php echo format_currency($stats['monthly_contributions']); ?></li>
                            <li><strong>Yearly Total:</strong> <?php echo format_currency($stats['yearly_contributions']); ?></li>
                            <li><strong>Pending Items:</strong> <?php echo number_format($stats['pending_contributions']); ?></li>
                            <li><strong>Current Date:</strong> <?php echo date('F j, Y'); ?></li>
                            <li><strong>System Status:</strong> <span class="text-success">Online</span></li>
                        </ul>
                        <div class="text-center mt-3">
                            <a href="settings.php" class="btn btn-secondary btn-sm">System Settings</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        // Refresh dashboard statistics every 5 minutes
        setInterval(function() {
            location.reload();
        }, 300000);
        
        // Auto-refresh notifications
        function refreshNotifications() {
            // This could be enhanced with AJAX to refresh without page reload
            console.log('Checking for new notifications...');
        }
        
        setInterval(refreshNotifications, 60000); // Every minute
    </script>
</body>
</html>
