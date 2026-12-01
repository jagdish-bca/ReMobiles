<?php
require_once '../includes/auth-check.php';
requireAdmin();

// ---- Gather statistics ----
$totalUsers      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='customer'"))['total'];
$totalMobiles    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM mobiles"))['total'];
$totalBrands     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM brands"))['total'];
$totalCategories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM categories"))['total'];
$pendingListings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM mobiles WHERE status='Pending'"))['total'];
$approvedListings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM mobiles WHERE status='Approved'"))['total'];
// CHANGED: added Reserved and Rejected counts now that the status workflow has 5 states
$reservedListings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM mobiles WHERE status='Reserved'"))['total'];
$soldListings    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM mobiles WHERE status='Sold'"))['total'];
$rejectedListings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM mobiles WHERE status='Rejected'"))['total'];
// CHANGED: added deposit stats now that reservation payments exist
$depositsCollected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM payment_intents WHERE status='Completed'"))['total'];

// ---- Recent listings ----
$recentMobiles = mysqli_query($conn, "SELECT m.*, u.fullname, b.brand_name FROM mobiles m
                                       JOIN users u ON m.user_id = u.id
                                       JOIN brands b ON m.brand_id = b.id
                                       ORDER BY m.created_at DESC LIMIT 5");

$pageTitle = "Admin Dashboard";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-lg-10 col-md-9 p-4">
            <?php showFlash(); ?>
            <h3 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard Overview</h3>

            <?php if ($pendingListings > 0): ?>
                <div class="alert alert-warning d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-hourglass-split"></i> <?php echo $pendingListings; ?> listing<?php echo $pendingListings == 1 ? '' : 's'; ?> waiting for your review.</span>
                    <a href="mobiles.php?filter=Pending" class="btn btn-sm btn-warning">Review Now</a>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-4 col-sm-6">
                    <a href="users.php" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Total Users</p>
                                    <h3><?php echo $totalUsers; ?></h3>
                                </div>
                                <i class="bi bi-people fs-1 text-primary"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="mobiles.php" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Total Mobiles</p>
                                    <h3><?php echo $totalMobiles; ?></h3>
                                </div>
                                <i class="bi bi-phone fs-1 text-success"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="brands.php" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Total Brands</p>
                                    <h3><?php echo $totalBrands; ?></h3>
                                </div>
                                <i class="bi bi-tags fs-1 text-warning"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="categories.php" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Total Categories</p>
                                    <h3><?php echo $totalCategories; ?></h3>
                                </div>
                                <i class="bi bi-grid fs-1 text-info"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="mobiles.php?filter=Pending" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm border-warning">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Pending Review</p>
                                    <h3><?php echo $pendingListings; ?></h3>
                                </div>
                                <i class="bi bi-hourglass-split fs-1 text-warning"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="mobiles.php?filter=Approved" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm border-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Approved (Live)</p>
                                    <h3><?php echo $approvedListings; ?></h3>
                                </div>
                                <i class="bi bi-check-circle fs-1 text-success"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="mobiles.php?filter=Reserved" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm border-primary">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Reserved</p>
                                    <h3><?php echo $reservedListings; ?></h3>
                                </div>
                                <i class="bi bi-bookmark-check fs-1 text-primary"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="mobiles.php?filter=Sold" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm border-secondary">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Sold Listings</p>
                                    <h3><?php echo $soldListings; ?></h3>
                                </div>
                                <i class="bi bi-check-circle fs-1 text-secondary"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="payments.php?filter=Completed" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm border-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Deposits Collected</p>
                                    <h3><?php echo formatPrice($depositsCollected); ?></h3>
                                </div>
                                <i class="bi bi-cash-coin fs-1 text-success"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 col-sm-6">
                    <a href="mobiles.php?filter=Rejected" class="text-decoration-none text-reset stat-card-link">
                        <div class="card p-3 shadow-sm border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-0">Rejected</p>
                                    <h3><?php echo $rejectedListings; ?></h3>
                                </div>
                                <i class="bi bi-x-circle fs-1 text-danger"></i>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <h5 class="mb-3">Recent Listings</h5>
            <div class="table-responsive">
                <table class="table table-hover bg-white shadow-sm">
                    <thead class="table-dark">
                        <tr>
                            <th>Title</th>
                            <th>Brand</th>
                            <th>Seller</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Posted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($recentMobiles) === 0): ?>
                            <tr><td colspan="6" class="text-center text-muted">No listings yet.</td></tr>
                        <?php endif; ?>
                        <?php while ($m = mysqli_fetch_assoc($recentMobiles)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($m['title']); ?></td>
                                <td><?php echo htmlspecialchars($m['brand_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['fullname']); ?></td>
                                <td><?php echo formatPrice($m['price']); ?></td>
                                <td><span class="badge <?php echo statusBadgeClass($m['status']); ?>"><?php echo htmlspecialchars($m['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($m['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>