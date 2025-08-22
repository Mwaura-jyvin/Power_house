<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Edit Contribution';
$errors = [];
$saved = false;

$contribution_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($contribution_id <= 0) {
    redirect('contributions.php');
}

try {
    $db = Database::getInstance()->getConnection();

    // Fetch existing contribution
    $stmt = $db->prepare("SELECT * FROM contributions WHERE id = ?");
    $stmt->execute([$contribution_id]);
    $contribution = $stmt->fetch();
    if (!$contribution) {
        flash_message('Contribution not found.', 'danger');
        redirect('contributions.php');
    }

    // Fetch member for display
    $memberStmt = $db->prepare('SELECT full_name, email FROM users WHERE id = ?');
    $memberStmt->execute([$contribution['user_id']]);
    $member = $memberStmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf_token)) {
            $errors[] = 'Invalid security token.';
        } else {
            $amount = floatval($_POST['amount'] ?? 0);
            $payment_datetime = sanitize_input($_POST['payment_datetime'] ?? '');
            $payer_phone = sanitize_input($_POST['payer_phone'] ?? '');
            $mpesa_code = sanitize_input($_POST['mpesa_code'] ?? '');
            $period_label = sanitize_input($_POST['period_label'] ?? '');
            $balance = strlen($_POST['balance'] ?? '') ? floatval($_POST['balance']) : 0.00;
            $ui_status = sanitize_input($_POST['status'] ?? 'cleared');
            $status = ($ui_status === 'cleared') ? 'confirmed' : (($ui_status === 'uncleared') ? 'pending' : $ui_status);
            $notes = sanitize_input($_POST['notes'] ?? '');

            if ($amount <= 0) { $errors[] = 'Amount must be greater than 0.'; }
            if (empty($payment_datetime)) { $errors[] = 'Please provide the payment date and time.'; }
            if (($contribution['payment_method'] ?? '') === 'mobile_money' && empty($mpesa_code)) {
                $errors[] = 'MPesa code is required for mobile money payments.';
            }

            if (empty($errors)) {
                try {
                    $dt = str_replace('T', ' ', $payment_datetime) . ':00';
                    $payment_date_only = substr($dt, 0, 10);

                    $upd = $db->prepare('UPDATE contributions SET amount = ?, balance = ?, payer_phone = ?, payment_date = ?, payment_datetime = ?, mpesa_code = ?, period_label = ?, notes = ?, status = ? WHERE id = ?');
                    $upd->execute([
                        $amount,
                        $balance,
                        $payer_phone,
                        $payment_date_only,
                        $dt,
                        $mpesa_code ?: null,
                        $period_label ?: null,
                        $notes ?: null,
                        $status,
                        $contribution_id
                    ]);

                    $saved = true;
                    flash_message('Contribution updated successfully.', 'success');
                    redirect('contributions.php');
                } catch (Exception $e) {
                    error_log('Edit contribution error: ' . $e->getMessage());
                    $errors[] = 'Failed to update contribution.';
                }
            }
        }
    }
} catch (Exception $e) {
    error_log('Edit contribution load error: ' . $e->getMessage());
    flash_message('Database error occurred.', 'danger');
    redirect('contributions.php');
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .field-note { font-size: 0.85rem; color: #6c757d; }
    </style>
    
</head>
<body>
    <?php include '../includes/admin_header.php'; ?>
    <div class="container">
        <div class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <h1 class="page-title">Edit Contribution</h1>
                <a href="contributions.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mt-2 mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h3>Contribution Details</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Member:</strong>
                        <?php echo htmlspecialchars(($member['full_name'] ?? '') . ' ' . ($member['email'] ? '(' . $member['email'] . ')' : '')); ?>
                    </div>

                    <form method="POST">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="amount">Amount *</label>
                                    <input type="number" step="0.01" min="0" id="amount" name="amount" class="form-control" required value="<?php echo htmlspecialchars($_POST['amount'] ?? $contribution['amount']); ?>">
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="balance">Balance</label>
                                    <input type="number" step="0.01" min="0" id="balance" name="balance" class="form-control" value="<?php echo htmlspecialchars($_POST['balance'] ?? ($contribution['balance'] ?? '')); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="payment_datetime">Payment Date/Time *</label>
                                    <input type="datetime-local" id="payment_datetime" name="payment_datetime" class="form-control" required value="<?php
                                        $val = $_POST['payment_datetime'] ?? ($contribution['payment_datetime'] ? date('Y-m-d\TH:i', strtotime($contribution['payment_datetime'])) : date('Y-m-d\TH:i', strtotime($contribution['payment_date'])));
                                        echo htmlspecialchars($val);
                                    ?>">
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="period_label">Period</label>
                                    <input type="month" id="period_label" name="period_label" class="form-control" value="<?php echo htmlspecialchars($_POST['period_label'] ?? ($contribution['period_label'] ?? '')); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="payer_phone">Payer Phone</label>
                                    <input type="tel" id="payer_phone" name="payer_phone" class="form-control" value="<?php echo htmlspecialchars($_POST['payer_phone'] ?? ($contribution['payer_phone'] ?? '')); ?>" placeholder="2547XXXXXXXX">
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="mpesa_code">MPesa Code</label>
                                    <input type="text" id="mpesa_code" name="mpesa_code" class="form-control" value="<?php echo htmlspecialchars($_POST['mpesa_code'] ?? ($contribution['mpesa_code'] ?? '')); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="status">Clearance Status</label>
                                    <select id="status" name="status" class="form-control">
                                        <?php $currentUi = $_POST['status'] ?? ($contribution['status'] === 'confirmed' ? 'cleared' : ($contribution['status'] === 'pending' ? 'uncleared' : $contribution['status'])); ?>
                                        <option value="cleared" <?php echo ($currentUi === 'cleared') ? 'selected' : ''; ?>>Cleared</option>
                                        <option value="uncleared" <?php echo ($currentUi === 'uncleared') ? 'selected' : ''; ?>>Uncleared</option>
                                        <option value="cancelled" <?php echo ($currentUi === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="notes">Notes</label>
                                    <textarea id="notes" name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ($contribution['notes'] ?? '')); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
                            <a href="contributions.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

