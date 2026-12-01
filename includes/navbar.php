<?php
$base = isset($basePath) ? $basePath : '';
$currentPage = basename($_SERVER['PHP_SELF']);
if (!function_exists('navActive')) {
    function navActive($page, $currentPage) { return $page === $currentPage ? ' active' : ''; }
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
<div class="container-fluid px-3 px-xl-5">
        <a class="navbar-brand fw-bold" href="<?php echo $base; ?>index.php">
            <i class="bi bi-phone"></i> ReMobile
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link<?php echo navActive('index.php', $currentPage); ?>" href="<?php echo $base; ?>index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navActive('search.php', $currentPage); ?>" href="<?php echo $base; ?>search.php">Browse Mobiles</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navActive('about.php', $currentPage); ?>" href="<?php echo $base; ?>about.php">About</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navActive('contact.php', $currentPage); ?>" href="<?php echo $base; ?>contact.php">Contact</a></li>
            </ul>

            <form class="d-flex me-3" role="search" action="<?php echo $base; ?>search.php" method="GET">
                <input class="form-control me-2" type="search" name="q" placeholder="Search mobiles..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                <button class="btn btn-outline-light" type="submit"><i class="bi bi-search"></i></button>
            </form>

            <div class="d-flex align-items-center gap-2 flex-wrap navbar-actions">
                <!-- Dark mode toggle -->
                <div class="me-lg-1">
                    <button class="theme-toggle" aria-label="Toggle dark mode" title="Toggle dark mode"></button>
                </div>

                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a class="btn btn-sm btn-primary rounded-pill px-3" href="<?php echo $base; ?>admin/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Admin Panel
                        </a>
                    <?php else: ?>
                        <!-- CHANGED: primary action stands out as a pill button, icon actions grouped as a compact toolbar -->
                        <a class="btn btn-sm btn-primary rounded-pill px-3" href="<?php echo $base; ?>add-mobile.php">
                            <i class="bi bi-plus-circle"></i> <span class="d-none d-xl-inline">Sell Mobile</span>
                        </a>

                        <a class="navbar-icon-btn" href="<?php echo $base; ?>my-listings.php" title="My Listings">
                            <i class="bi bi-list-ul"></i>
                        </a>

                        <?php
                        $pendingReqStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM reservation_requests WHERE seller_id = ? AND status = 'Pending'");
                        mysqli_stmt_bind_param($pendingReqStmt, "i", $_SESSION['user_id']);
                        mysqli_stmt_execute($pendingReqStmt);
                        $pendingReservations = (int) mysqli_stmt_get_result($pendingReqStmt)->fetch_assoc()['total'];
                        mysqli_stmt_close($pendingReqStmt);
                        ?>
                        <a class="navbar-icon-btn position-relative" href="<?php echo $base; ?>my-reservations.php" title="Reservations">
                            <i class="bi bi-bookmark-star"></i>
                            <?php if ($pendingReservations > 0): ?>
                                <span class="badge badge-reserved rounded-pill navbar-icon-badge"><?php echo $pendingReservations; ?></span>
                            <?php endif; ?>
                        </a>

                        <?php $unreadCount = getUnreadMessageCount($conn, $_SESSION['user_id']); ?>
                        <a class="navbar-icon-btn position-relative" href="<?php echo $base; ?>messages.php" title="Messages">
                            <i class="bi bi-chat-dots"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge badge-available rounded-pill navbar-icon-badge"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a>

                        <?php $unreadNotifs = getUnreadNotificationCount($conn, $_SESSION['user_id']); ?>
                        <a class="navbar-icon-btn position-relative" href="<?php echo $base; ?>notifications.php" title="Notifications">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadNotifs > 0): ?>
                                <span class="badge badge-pending rounded-pill navbar-icon-badge"><?php echo $unreadNotifs; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <div class="dropdown">
                        <a class="navbar-icon-btn dropdown-toggle d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown" style="width:auto; padding:6px 12px;">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-md-inline"><?php echo htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo $base; ?>profile.php"><i class="bi bi-person"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base; ?>change-password.php"><i class="bi bi-key"></i> Change Password</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo $base; ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="nav-link d-inline" href="<?php echo $base; ?>login.php">Login</a>
                    <a class="btn btn-sm btn-primary rounded-pill px-3" href="<?php echo $base; ?>register.php">Register</a>
                    <a class="nav-link small text-secondary d-inline" href="<?php echo $base; ?>admin/login.php"><i class="bi bi-shield-lock"></i> Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>