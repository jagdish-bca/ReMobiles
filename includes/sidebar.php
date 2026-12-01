<?php
// Determine which admin page is currently active for highlighting
$current = basename($_SERVER['PHP_SELF']);
?>
<div class="col-lg-2 col-md-3 admin-sidebar bg-dark min-vh-100 p-0">
    <div class="text-center py-4 border-bottom border-secondary">
        <a href="dashboard.php" class="text-white text-decoration-none fw-bold fs-5">
            <i class="bi bi-phone"></i> ReMobile Admin
        </a>
    </div>
    <ul class="nav flex-column p-3">
        <li class="nav-item">
            <a class="nav-link text-white <?php echo $current === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?php echo $current === 'users.php' ? 'active' : ''; ?>" href="users.php">
                <i class="bi bi-people"></i> Manage Users
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?php echo $current === 'brands.php' ? 'active' : ''; ?>" href="brands.php">
                <i class="bi bi-tags"></i> Manage Brands
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?php echo $current === 'categories.php' ? 'active' : ''; ?>" href="categories.php">
                <i class="bi bi-grid"></i> Manage Categories
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?php echo $current === 'mobiles.php' ? 'active' : ''; ?>" href="mobiles.php">
                <i class="bi bi-phone-fill"></i> Manage Mobiles
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white <?php echo $current === 'payments.php' ? 'active' : ''; ?>" href="payments.php">
                <i class="bi bi-cash-coin"></i> Payments
            </a>
        </li>
        <li class="nav-item mt-3 border-top border-secondary pt-3">
            <a class="nav-link text-white" href="../index.php">
                <i class="bi bi-house"></i> Visit Site
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-danger" href="../logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </li>
    </ul>
</div>
