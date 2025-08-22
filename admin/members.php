<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Members Management';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = DEFAULT_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';

try {
    $db = Database::getInstance()->getConnection();
    
    // Build query
    $where_conditions = ["role = 'member'"];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(full_name LIKE ? OR email LIKE ? OR username LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
    $stmt = $db->prepare($count_query);
    $stmt->execute($params);
    $total_records = $stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get members
    $query = "
        SELECT u.*, 
               COALESCE(SUM(c.amount), 0) as total_contributions,
               COUNT(c.id) as contribution_count
        FROM users u
        LEFT JOIN contributions c ON u.id = c.user_id AND c.status = 'confirmed'
        WHERE $where_clause
        GROUP BY u.id
        ORDER BY u.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $members = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log('Members page error: ' . $e->getMessage());
    $members = [];
    $total_records = 0;
    $total_pages = 0;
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
            <div class="d-flex justify-between align-center mb-4">
                <h1 class="page-title">Members Management</h1>
                <a href="add_member.php" class="btn btn-success">Add New Member</a>
            </div>
            
            <?php 
            $flash = get_flash_message();
            if ($flash): 
            ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>All Members (<?php echo number_format($total_records); ?> total)</h3>
                </div>
                <div class="card-body">
                    <!-- Search and Filter Form -->
                    <form method="GET" class="mb-4">
                        <div class="form-row">
                            <div class="form-col">
                                <input 
                                    type="text" 
                                    name="search" 
                                    class="form-control" 
                                    placeholder="Search members by name, email, or username..." 
                                    value="<?php echo htmlspecialchars($search); ?>"
                                >
                            </div>
                            <div class="form-col" style="max-width: 200px;">
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div style="min-width: auto;">
                                <button type="submit" class="btn btn-primary">Search</button>
                                <a href="members.php" class="btn btn-secondary">Reset</a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (empty($members)): ?>
                        <p class="text-muted text-center py-4">No members found.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table data-table">
                                <thead>
                                    <tr>
                                        <th data-sortable="true">Name</th>
                                        <th data-sortable="true">Email</th>
                                        <th data-sortable="true">Phone</th>
                                        <th data-sortable="true">Total Contributions</th>
                                        <th data-sortable="true">Contributions Count</th>
                                        <th data-sortable="true">Status</th>
                                        <th data-sortable="true">Joined</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $member): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($member['full_name']); ?></strong><br>
                                            <small class="text-muted">@<?php echo htmlspecialchars($member['username']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                                        <td><?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></td>
                                        <td><?php echo format_currency($member['total_contributions']); ?></td>
                                        <td><?php echo number_format($member['contribution_count']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $member['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo ucfirst($member['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo format_date($member['created_at']); ?></td>
                                        <td class="text-center">
                                            <div class="d-flex gap-1 justify-center">
                                                <a href="view_member.php?id=<?php echo $member['id']; ?>" class="btn btn-sm btn-primary" data-tooltip="View Details">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                <a href="edit_member.php?id=<?php echo $member['id']; ?>" class="btn btn-sm btn-warning" data-tooltip="Edit Member">
                                                    <i class="fa-solid fa-pen"></i>
                                                </a>
                                                <a href="member_contributions.php?id=<?php echo $member['id']; ?>" class="btn btn-sm btn-info" data-tooltip="View Contributions">
                                                    <i class="fa-solid fa-hand-holding-dollar"></i>
                                                </a>
                                                <a href="record_contribution.php?user_id=<?php echo $member['id']; ?>" class="btn btn-sm btn-success" data-tooltip="Record Contribution">
                                                    <i class="fa-solid fa-plus"></i>
                                                </a>
                                                <?php if ($member['status'] === 'active'): ?>
                                                    <button onclick="toggleMemberStatus(<?php echo $member['id']; ?>, 'inactive')" class="btn btn-sm btn-secondary" data-tooltip="Deactivate">
                                                        <i class="fa-solid fa-user-slash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="toggleMemberStatus(<?php echo $member['id']; ?>, 'active')" class="btn btn-sm btn-success" data-tooltip="Activate">
                                                        <i class="fa-solid fa-user-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">
                                        Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="current"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">
                                        Next
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        function toggleMemberStatus(memberId, status) {
            const action = status === 'active' ? 'activate' : 'deactivate';
            
            if (confirm(`Are you sure you want to ${action} this member?`)) {
                // Send AJAX request to toggle status
                postForm('../php/toggle_member_status.php', {
                    member_id: memberId,
                    status: status,
                    csrf_token: document.querySelector('input[name="csrf_token"]')?.value || ''
                }).then(response => {
                    if (response && response.success) {
                        location.reload();
                    } else {
                        const msg = (response && response.message) ? response.message : 'Unknown error';
                        alert('Error: ' + msg);
                    }
                }).catch(error => {
                    alert('An error occurred. Please try again.');
                    console.error('Error:', error);
                });
            }
        }
        
        // Export members functionality
        function exportMembers() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', '1');
            window.location.href = 'export_members.php?' + params.toString();
        }
        
        // Add export button
        document.addEventListener('DOMContentLoaded', function() {
            const headerDiv = document.querySelector('.d-flex.justify-between.align-center');
            if (headerDiv) {
                const exportBtn = document.createElement('a');
                exportBtn.href = '#';
                exportBtn.className = 'btn btn-secondary';
                exportBtn.textContent = 'Export';
                exportBtn.onclick = exportMembers;
                exportBtn.style.marginLeft = '10px';
                
                headerDiv.querySelector('a').parentNode.appendChild(exportBtn);
            }
        });
    </script>
    
    <!-- Hidden CSRF token for AJAX requests -->
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
</body>
</html>

<style>
.badge {
    display: inline-block;
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    font-weight: 700;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 0.25rem;
}

.badge-success {
    color: #fff;
    background-color: #28a745;
}

.badge-danger {
    color: #fff;
    background-color: #dc3545;
}

.gap-1 {
    gap: 0.25rem;
}
</style>
