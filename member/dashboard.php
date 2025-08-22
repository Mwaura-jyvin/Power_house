<?php
require_once '../includes/config.php';
require_login();

// Ensure this is a member
if ($_SESSION['user_role'] !== 'member') {
    redirect('../admin/dashboard.php');
}

$page_title = 'Member Dashboard';
$user_id = $_SESSION['user_id'];

try {
    $db = Database::getInstance()->getConnection();
    
    // Get member's statistics
    $stats = [];
    
    // Total contributions (system-wide)
    $stmt = $db->query("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM contributions 
        WHERE status = 'confirmed'
    ");
    $stats['total_contributions'] = $stmt->fetch()['total'];
    
    // Contributions this year (system-wide)
    $stmt = $db->query("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM contributions 
        WHERE YEAR(payment_date) = YEAR(CURDATE())
        AND status = 'confirmed'
    ");
    $stats['yearly_contributions'] = $stmt->fetch()['total'];
    
    // Contributions this month (system-wide)
    $stmt = $db->query("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM contributions 
        WHERE YEAR(payment_date) = YEAR(CURDATE()) 
        AND MONTH(payment_date) = MONTH(CURDATE())
        AND status = 'confirmed'
    ");
    $stats['monthly_contributions'] = $stmt->fetch()['total'];
    
    // Number of contributions (system-wide)
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM contributions 
        WHERE status = 'confirmed'
    ");
    $stats['total_count'] = $stmt->fetch()['count'];
    
    // Recent contributions
    $stmt = $db->prepare("
        SELECT c.*, ct.name as contribution_type
        FROM contributions c
        LEFT JOIN contribution_types ct ON c.contribution_type_id = ct.id
        WHERE c.user_id = ? AND c.status = 'confirmed'
        ORDER BY c.payment_date DESC
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $recent_contributions = $stmt->fetchAll();
    
    // Get active notifications for members
    $stmt = $db->query("
        SELECT * FROM notifications 
        WHERE is_active = 1 
        AND target_audience IN ('all', 'members')
        AND (expires_at IS NULL OR expires_at > NOW())
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $notifications = $stmt->fetchAll();
    
    // Get user profile
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_profile = $stmt->fetch();
    
} catch (Exception $e) {
    error_log('Member dashboard error: ' . $e->getMessage());
    $stats = [
        'total_contributions' => 0,
        'yearly_contributions' => 0,
        'monthly_contributions' => 0,
        'total_count' => 0
    ];
    $recent_contributions = [];
    $notifications = [];
    $user_profile = [];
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
    <?php include '../includes/member_header.php'; ?>
    
    <div class="container">
        <div class="main-content">
            <h1 class="page-title">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>
            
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
                    <div class="stat-value"><?php echo format_currency($stats['total_contributions']); ?></div>
                    <div class="stat-label">Total Contributions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo format_currency($stats['yearly_contributions']); ?></div>
                    <div class="stat-label">This Year</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo format_currency($stats['monthly_contributions']); ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($stats['total_count']); ?></div>
                    <div class="stat-label">Number of Contributions</div>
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
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Method</th>
                                            <th>Receipt</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_contributions as $contribution): ?>
                                        <tr>
                                            <td><?php echo format_date($contribution['payment_date']); ?></td>
                                            <td><?php echo htmlspecialchars($contribution['contribution_type'] ?? 'General'); ?></td>
                                            <td><?php echo format_currency($contribution['amount']); ?></td>
                                            <td><?php echo ucfirst($contribution['payment_method']); ?></td>
                                            <td>
                                                <?php if ($contribution['receipt_number']): ?>
                                                    <a href="receipt.php?id=<?php echo $contribution['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                                        View Receipt
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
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
                            <a href="contributions.php" class="btn btn-primary">View My Contributions</a>
                            <a href="profile.php" class="btn btn-secondary">Update Profile</a>
                            <a href="receipts.php" class="btn btn-success">Download Receipts</a>
                            <a href="statement.php" class="btn btn-warning">View Statement</a>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Summary -->
                <div class="card">
                    <div class="card-header">
                        <h3>Profile Summary</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><strong>Name:</strong> <?php echo htmlspecialchars($user_profile['full_name'] ?? ''); ?></li>
                            <li><strong>Email:</strong> <?php echo htmlspecialchars($user_profile['email'] ?? ''); ?></li>
                            <li><strong>Phone:</strong> <?php echo htmlspecialchars($user_profile['phone'] ?? 'Not provided'); ?></li>
                            <li><strong>Member Since:</strong> <?php echo format_date($user_profile['created_at'] ?? ''); ?></li>
                            <li><strong>Status:</strong> 
                                <span class="text-success"><?php echo ucfirst($user_profile['status'] ?? 'active'); ?></span>
                            </li>
                        </ul>
                        <div class="text-center mt-3">
                            <a href="profile.php" class="btn btn-secondary btn-sm">Update Profile</a>
                        </div>
                    </div>
                </div>
                
                <!-- Notifications -->
                <div class="card">
                    <div class="card-header">
                        <h3>Announcements</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <p class="text-muted">No announcements at this time.</p>
                        <?php else: ?>
                            <div id="announcements-list">
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="alert alert-<?php echo $notification['type']; ?> mb-2">
                                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                        <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                            <?php echo format_datetime($notification['created_at']); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        async function refreshNotifications() {
            try {
                const res = await fetch('../php/get_member_notifications.php', { credentials: 'same-origin' });
                const data = await res.json();
                if (!data.success) return;
                const list = document.getElementById('announcements-list');
                if (!list) return;
                list.innerHTML = '';
                data.data.forEach(n => {
                    const div = document.createElement('div');
                    div.className = `alert alert-${n.type} mb-2`;
                    div.innerHTML = `<strong>${escapeHtml(n.title)}</strong><br><small>${escapeHtml(n.message)}</small><div class='text-muted mt-1' style='font-size:0.75rem;'>${new Date(n.created_at).toLocaleString()}</div>`;
                    list.appendChild(div);
                });
            } catch (e) { /* ignore transient errors */ }
        }
        setInterval(refreshNotifications, 120000);
        document.addEventListener('DOMContentLoaded', refreshNotifications);

        function escapeHtml(str){return (str||'').replace(/[&<>"]+/g, s=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[s]));}

        async function renderTrendChart() {
            try {
                const res = await fetch('../php/get_contribution_trends.php', { credentials: 'same-origin' });
                const data = await res.json();
                if (!data.success) return;
                const labels = data.data.map(x => x.ym);
                const values = data.data.map(x => parseFloat(x.total));
                const canvas = document.createElement('canvas');
                const card = document.querySelector('.dashboard-grid');
                if (card) {
                    const chartCard = document.createElement('div');
                    chartCard.className = 'card';
                    chartCard.innerHTML = `<div class='card-header'><h3>Contribution Trend (6 months)</h3></div>`;
                    const body = document.createElement('div');
                    body.className = 'card-body';
                    body.appendChild(canvas);
                    chartCard.appendChild(body);
                    card.appendChild(chartCard);
                }
                new Chart(canvas.getContext('2d'), {
                    type: 'line',
                    data: { labels, datasets: [{ label: 'Total (KES)', data: values, borderColor: '#0072ff', backgroundColor: 'rgba(0,114,255,0.1)', tension: 0.35, fill: true }] },
                    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
                });
            } catch (e) {}
        }
        document.addEventListener('DOMContentLoaded', renderTrendChart);
    </script>
</body>
</html>
