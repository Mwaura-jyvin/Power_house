<?php
require_once '../includes/config.php';
require_login();

// Ensure this is a member
if ($_SESSION['user_role'] !== 'member') {
    redirect('../admin/dashboard.php');
}

$contribution_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

if (!$contribution_id) {
    redirect('contributions.php');
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get contribution details (only for this member)
    $stmt = $db->prepare("
        SELECT c.*, 
               u.full_name, u.email, u.phone, u.address,
               ct.name as contribution_type,
               recorder.full_name as recorded_by_name
        FROM contributions c
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN contribution_types ct ON c.contribution_type_id = ct.id
        LEFT JOIN users recorder ON c.recorded_by = recorder.id
        WHERE c.id = ? AND c.user_id = ? AND c.status = 'confirmed'
    ");
    $stmt->execute([$contribution_id, $user_id]);
    $contribution = $stmt->fetch();
    
    if (!$contribution) {
        flash_message('Contribution not found or access denied.', 'danger');
        redirect('contributions.php');
    }
    
} catch (Exception $e) {
    error_log('Receipt error: ' . $e->getMessage());
    flash_message('Error generating receipt.', 'danger');
    redirect('contributions.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo htmlspecialchars($contribution['receipt_number']); ?> - Power House</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .receipt-container {
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.5);
           
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 2rem;
            border-bottom: 2px solid #667eea;
            padding-bottom: 1rem;
        }
        
        .receipt-header h1 {
            color: #667eea;
            margin-bottom: 0.5rem;
            font-size: 3rem;
        }
        
        .receipt-header p {
            color: #666;
            margin: 0;
        }
        
        .receipt-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .receipt-section h3 {
            color: #495057;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .receipt-details {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 6px;
            margin-bottom: 2rem;
        }
        
        .amount-highlight {
            font-size: 2rem;
            font-weight: bold;
            color: #28a745;
            text-align: center;
            background: #e8f5e8;
            padding: 1rem;
            border-radius: 6px;
            margin: 1rem 0;
            border: 2px solid #28a745;
        }
        
        .receipt-footer {
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid #dee2e6;
            color: #666;
            font-size: 0.9rem;
        }
        
        .print-buttons {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .print-buttons .btn {
            margin: 0 0.5rem;
        }
        
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: white;
            }
            
            .print-buttons {
                display: none !important;
            }
            
            .receipt-container {
                max-width: none;
                margin: 0;
                box-shadow: none;
                border-radius: 0;
            }
            
            .receipt-header {
                border-bottom: 2px solid #000;
            }
            
            .amount-highlight {
                border: 2px solid #000;
                background: #f0f0f0;
                color: #000;
            }
        }
    </style>
</head>
<body>
    <div class="print-buttons no-print">
        <button onclick="window.print()" class="btn btn-primary">Print Receipt</button>
        <button onclick="window.close()" class="btn btn-secondary">Close</button>
        <a href="contributions.php" class="btn btn-info">Back to Contributions</a>
    </div>
    
    <div class="receipt-container" id="receipt-content">
        <div class="receipt-header">
            <h1>Power🌈 House💥</h1>
            <p>Contribution Management System</p>
            <p>Official Receipt</p>
        </div>
        
        <div class="receipt-info">
            <div class="receipt-section">
                <h3>Receipt Information</h3>
                <p><strong>Receipt Number:</strong><br><?php echo htmlspecialchars($contribution['receipt_number']); ?></p>
                <p><strong>Date Issued:</strong><br><?php echo format_date($contribution['created_at']); ?></p>
                <p><strong>Payment Date:</strong><br><?php echo format_date($contribution['payment_date']); ?></p>
            </div>
            
            <div class="receipt-section">
                <h3>Member Information</h3>
                <p><strong>Name:</strong><br><?php echo htmlspecialchars($contribution['full_name']); ?></p>
                <p><strong>Email:</strong><br><?php echo htmlspecialchars($contribution['email']); ?></p>
                <?php if ($contribution['phone']): ?>
                <p><strong>Phone:</strong><br><?php echo htmlspecialchars($contribution['phone']); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="receipt-details">
            <h3>Contribution Details</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <p><strong>Type:</strong><br><?php echo htmlspecialchars($contribution['contribution_type'] ?? 'General Contribution'); ?></p>
                    <p><strong>Payment Method:</strong><br><?php echo ucfirst(str_replace('_', ' ', $contribution['payment_method'])); ?></p>
                    <p><strong>Payment Date/Time:</strong><br><?php echo $contribution['payment_datetime'] ? format_datetime($contribution['payment_datetime']) : format_date($contribution['payment_date']); ?></p>
                </div>
                <div>
                    <?php if ($contribution['reference_number']): ?>
                    <p><strong>Reference Number:</strong><br><?php echo htmlspecialchars($contribution['reference_number']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($contribution['mpesa_code'])): ?>
                    <p><strong>MPesa Code:</strong><br><?php echo htmlspecialchars($contribution['mpesa_code']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($contribution['payer_phone'])): ?>
                    <p><strong>Payer Phone:</strong><br><?php echo htmlspecialchars($contribution['payer_phone']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($contribution['period_label'])): ?>
                    <p><strong>Period:</strong><br><?php echo htmlspecialchars($contribution['period_label']); ?></p>
                    <?php endif; ?>
                    <p><strong>Status:</strong><br><span style="color: #28a745; font-weight: bold;">Confirmed</span></p>
                </div>
            </div>
            
            <?php if ($contribution['notes']): ?>
            <p><strong>Notes:</strong><br><?php echo htmlspecialchars($contribution['notes']); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="amount-highlight">
            Amount: <?php echo format_currency($contribution['amount']); ?>
        </div>
        
        <div style="text-align: center; margin: 2rem 0;">
            <p><strong>Thank you for your contribution!</strong></p>
            <p style="color: #666; font-style: italic;">
               Our strength doesn't come from one source, but from our connected grid🔌.Alone we are strong, Together we are a Power House." ⚡
            </p>
        </div>
        
        <div class="receipt-footer">
            <p><strong>Power House</strong></p>
            <p>This is an official receipt for your contribution.</p>
            <p>Generated on <?php echo date('F j, Y \a\t g:i A'); ?> (<?php echo date_default_timezone_get(); ?>)</p>
            <?php if ($contribution['recorded_by_name']): ?>
            <p>Recorded by: <?php echo htmlspecialchars($contribution['recorded_by_name']); ?></p>
            <?php endif; ?>
            
            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #dee2e6;">
                <p style="font-size: 0.8rem; color: #999;">
                    For questions about this receipt, please contact the administration.<br>
                    Receipt ID: <?php echo $contribution['id']; ?> | 
                    Generated: <?php echo date('Y-m-d H:i:s'); ?>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-print if requested
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('print') === '1') {
            window.onload = function() {
                window.print();
            };
        }
        
        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            } else if (e.key === 'Escape') {
                if (window.opener) {
                    window.close();
                } else {
                    window.history.back();
                }
            }
        });
        
        // Enhance printing
        window.addEventListener('beforeprint', function() {
            document.title = 'Receipt-' + <?php echo json_encode($contribution['receipt_number']); ?>;
        });
        
        window.addEventListener('afterprint', function() {
            document.title = 'Receipt #<?php echo htmlspecialchars($contribution['receipt_number']); ?> - Power House';
        });
    </script>
</body>
</html>
