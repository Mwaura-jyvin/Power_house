<?php
if (!is_logged_in() || $_SESSION['user_role'] !== 'member') {
    redirect('../login.php');
}
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<header class="header animate__animated animate__fadeInDown">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center py-3">
            <div class="logo">
                <h1 class="h3 mb-0"><i class="fa-solid fa-church me-2"></i>Power House</h1>
            </div>
            <div class="user-info d-flex align-items-center gap-2">
                <span class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="../logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
            </div>
        </div>
    </div>
</header>

<nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm animate__animated animate__fadeIn">
    <div class="container">
        <a class="navbar-brand" href="#">Menu</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#memberNav" aria-controls="memberNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="memberNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i class="fa-solid fa-gauge-high me-1"></i>Dashboard</a></li>
                <li class="nav-item"><a href="contributions.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'contributions.php' ? 'active' : ''; ?>"><i class="fa-solid fa-hand-holding-dollar me-1"></i>My Contributions</a></li>
                <li class="nav-item"><a href="receipts.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'receipts.php' ? 'active' : ''; ?>"><i class="fa-solid fa-receipt me-1"></i>Receipts</a></li>
                <li class="nav-item"><a href="statement.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'statement.php' ? 'active' : ''; ?>"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Statement</a></li>
                
                <li class="nav-item"><a href="profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>"><i class="fa-solid fa-user me-1"></i>Profile</a></li>
            </ul>
        </div>
    </div>
    <style>
        .nav-link.active { font-weight: 600; }
    </style>
</nav>
