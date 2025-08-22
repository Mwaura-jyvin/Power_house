<?php
require_once '../includes/config.php';
require_login();

// Ensure this is a member
if ($_SESSION['user_role'] !== 'member') {
    redirect('../admin/dashboard.php');
}

$page_title = 'My Contributions';
$user_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20; // Show more items on member page
$offset = ($page - 1) * $limit;

// Date filter
$year_filter = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

try {
    $db = Database::getInstance()->getConnection();
    
    // Get total count for this member
    $count_query = "
        SELECT COUNT(*) as total 
        FROM contributions 
        WHERE user_id = ? AND status = 'confirmed' AND YEAR(payment_date) = ?
    ";
    $stmt = $db->prepare($count_query);
    $stmt->execute([$user_id, $year_filter]);
    $total_records = $stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get contributions for this member
    $query = "
        SELECT c.*, ct.name as contribution_type
        FROM contributions c
        LEFT JOIN contribution_types ct ON c.contribution_type_id = ct.id
        WHERE c.user_id = ? AND c.status = 'confirmed' AND YEAR(c.payment_date) = ?
        ORDER BY c.payment_date DESC, c.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id, $year_filter]);
    $contributions = $stmt->fetchAll();
    
    // Get yearly total
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM contributions 
        WHERE user_id = ? AND status = 'confirmed' AND YEAR(payment_date) = ?
    ");
    $stmt->execute([$user_id, $year_filter]);
    $yearly_total = $stmt->fetch()['total'];
    
    // Get available years
    $stmt = $db->prepare("
        SELECT DISTINCT YEAR(payment_date) as year 
        FROM contributions 
        WHERE user_id = ? AND status = 'confirmed' 
        ORDER BY year DESC
    ");
    $stmt->execute([$user_id]);
    $available_years = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log('Member contributions error: ' . $e->getMessage());
    $contributions = [];
    $total_records = 0;
    $total_pages = 0;
    $yearly_total = 0;
    $available_years = [];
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
            <h1 class="page-title"><?php echo $page_title; ?></h1>
            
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
                    <div class="d-flex justify-between align-center">
                        <h3>Contributions for <?php echo $year_filter; ?></h3>
                        <div class="d-flex align-center gap-2">
                            <strong>Year Total: <?php echo format_currency($yearly_total); ?></strong>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Year Filter -->
                    <div class="mb-4">
                        <form method="GET" class="d-flex align-center gap-2">
                            <label for="year" class="form-label mb-0">Filter by Year:</label>
                            <select name="year" id="year" class="form-control" style="width: auto;" onchange="this.form.submit()">
                                <?php foreach ($available_years as $year_option): ?>
                                    <option value="<?php echo $year_option['year']; ?>" <?php echo ($year_option['year'] == $year_filter) ? 'selected' : ''; ?>>
                                        <?php echo $year_option['year']; ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if (empty($available_years)): ?>
                                    <option value="<?php echo date('Y'); ?>">No contributions yet</option>
                                <?php endif; ?>
                            </select>
                        </form>
                    </div>
                    
                    <?php if (empty($contributions)): ?>
                        <div class="text-center py-4">
                            <p class="text-muted">No contributions found for <?php echo $year_filter; ?>.</p>
                            <?php if ($year_filter != date('Y')): ?>
                                <a href="contributions.php" class="btn btn-primary">View Current Year</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table data-table">
                                <thead>
                                    <tr>
                                        <th data-sortable="true">Date</th>
                                        <th data-sortable="true">Type</th>
                                        <th data-sortable="true">Amount</th>
                                        <th>Balance</th>
                                        <th>Payment Method</th>
                                        <th>Reference</th>
                                        <th>MPesa Code</th>
                                        <th>Period</th>
                                        <th>Receipt</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contributions as $contribution): ?>
                                    <tr>
                                        <td><?php echo format_date($contribution['payment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($contribution['contribution_type'] ?? 'General'); ?></td>
                                        <td><strong><?php echo format_currency($contribution['amount']); ?></strong></td>
                                        <td><?php echo isset($contribution['balance']) ? format_currency($contribution['balance']) : '<span class="text-muted">-</span>'; ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $contribution['payment_method'])); ?></td>
                                        <td>
                                            <?php if ($contribution['reference_number']): ?>
                                                <?php echo htmlspecialchars($contribution['reference_number']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($contribution['mpesa_code'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($contribution['period_label'] ?? '-'); ?></td>
                                        <td>
                                            <?php if ($contribution['receipt_number']): ?>
                                                <a href="receipt.php?id=<?php echo $contribution['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                                    <?php echo htmlspecialchars($contribution['receipt_number']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">No receipt</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($contribution['notes']): ?>
                                                <span data-tooltip="<?php echo htmlspecialchars($contribution['notes']); ?>">
                                                    📝 Notes
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr style="background-color: #f8f9fa; font-weight: bold;">
                                        <td colspan="2">Total for <?php echo $year_filter; ?>:</td>
                                        <td><?php echo format_currency($yearly_total); ?></td>
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&year=<?php echo $year_filter; ?>">Previous</a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="current"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&year=<?php echo $year_filter; ?>"><?php echo $i; ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&year=<?php echo $year_filter; ?>">Next</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <div class="text-center mt-4">
                        <a href="statement.php?year=<?php echo $year_filter; ?>" class="btn btn-info">
                            View Full Statement for <?php echo $year_filter; ?>
                        </a>
                        <a href="receipts.php" class="btn btn-success">
                            Download All Receipts
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        // Print contribution summary
        function printContributions() {
            const printWindow = window.open('', '_blank');
            const content = `
                <html>
                <head>
                    <title>Contributions Summary - <?php echo $year_filter; ?></title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
                        th { background-color: #f5f5f5; font-weight: bold; }
                        .total { font-weight: bold; background-color: #f0f0f0; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>Power House</h1>
                        <h2>Contribution Summary for <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
                        <p>Year: <?php echo $year_filter; ?></p>
                    </div>
                    ${document.querySelector('.table-container').innerHTML}
                    <p>Generated on: ${new Date().toLocaleDateString()}</p>
                </body>
                </html>
            `;
            
            printWindow.document.write(content);
            printWindow.document.close();
            printWindow.onload = function() {
                printWindow.print();
                printWindow.close();
            };
        }
        
        // Add print button
        document.addEventListener('DOMContentLoaded', function() {
            const buttonsDiv = document.querySelector('.text-center.mt-4');
            if (buttonsDiv) {
                const printBtn = document.createElement('button');
                printBtn.className = 'btn btn-secondary';
                printBtn.textContent = 'Print Summary';
                printBtn.onclick = printContributions;
                printBtn.style.marginLeft = '10px';
                buttonsDiv.appendChild(printBtn);
            }
        });
        
        // Enhance table sorting for currency values
        const tables = document.querySelectorAll('.data-table');
        tables.forEach(table => {
            const amountHeaders = table.querySelectorAll('th');
            amountHeaders.forEach((header, index) => {
                if (header.textContent.includes('Amount')) {
                    header.addEventListener('click', function() {
                        sortTableByCurrency(table, index);
                    });
                }
            });
        });
        
        function sortTableByCurrency(table, columnIndex) {
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                const aValue = parseFloat(a.cells[columnIndex].textContent.replace(/[^\d.-]/g, ''));
                const bValue = parseFloat(b.cells[columnIndex].textContent.replace(/[^\d.-]/g, ''));
                return bValue - aValue; // Descending order
            });
            
            rows.forEach(row => tbody.appendChild(row));
        }
    </script>
</body>
</html>
