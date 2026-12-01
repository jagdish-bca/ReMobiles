<?php
require_once 'includes/auth-check.php';

$sellerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($sellerId <= 0) {
    redirect('search.php');
}

// ---- Fetch seller basic info (no email/phone here - keep those gated on the listing page) ----
$stmt = mysqli_prepare($conn, "SELECT id, fullname, username, created_at
                                FROM users
                                WHERE id = ? AND status = 'Active' LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $sellerId);
mysqli_stmt_execute($stmt);
$seller = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$seller) {
    redirect('404.php');
}

// ---- Seller's active listings ----
$stmt = mysqli_prepare($conn, "SELECT m.*, b.brand_name
                                FROM mobiles m
                                JOIN brands b ON m.brand_id = b.id
                                WHERE m.user_id = ? AND m.status = 'Approved'
                                ORDER BY m.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $sellerId);
mysqli_stmt_execute($stmt);
$listings = mysqli_stmt_get_result($stmt);
$listingCount = mysqli_num_rows($listings);

// ---- Total listings ever posted (nice trust stat) ----
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM mobiles WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $sellerId);
mysqli_stmt_execute($stmt);
$totalListings = mysqli_stmt_get_result($stmt)->fetch_assoc()['total'];
mysqli_stmt_close($stmt);

$pageTitle = htmlspecialchars($seller['fullname']) . "'s Profile";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="search.php">Browse</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($seller['fullname']); ?></li>
        </ol>
    </nav>

    <div class="card shadow-sm mb-4">
        <div class="card-body p-4 d-flex align-items-center gap-3 flex-wrap">
            <div class="rounded-circle d-flex align-items-center justify-content-center"
                 style="width:72px;height:72px;background:rgba(124,152,133,0.12);">
                <i class="bi bi-person-fill fs-1" style="color: var(--primary);"></i>
            </div>
            <div>
                <h3 class="mb-1"><?php echo htmlspecialchars($seller['fullname']); ?></h3>
                <p class="text-muted mb-1">@<?php echo htmlspecialchars($seller['username']); ?></p>
                <p class="text-muted mb-0">
                    <i class="bi bi-calendar3"></i> Member since <?php echo date('M Y', strtotime($seller['created_at'])); ?>
                    &nbsp;&middot;&nbsp;
                    <i class="bi bi-phone"></i> <?php echo (int)$totalListings; ?> listing<?php echo $totalListings == 1 ? '' : 's'; ?> total
                </p>
            </div>
            <div class="ms-md-auto">
                <span class="badge badge-available fs-6 px-3 py-2">
                    <?php echo $listingCount; ?> Active Listing<?php echo $listingCount == 1 ? '' : 's'; ?>
                </span>
            </div>
        </div>
    </div>

    <h4 class="mb-3">Listings by <?php echo htmlspecialchars($seller['fullname']); ?></h4>

    <?php if ($listingCount > 0): ?>
        <div class="row g-4">
            <?php while ($m = mysqli_fetch_assoc($listings)): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card mobile-card">
                        <img src="uploads/<?php echo htmlspecialchars($m['image']); ?>" class="card-img-top"
                             alt="<?php echo htmlspecialchars($m['title']); ?>"
                             onerror="this.src='assets/images/default.jpg'">
                        <div class="card-body">
                            <h6 class="card-title"><?php echo htmlspecialchars($m['title']); ?></h6>
                            <p class="price-tag"><?php echo formatPrice($m['price']); ?></p>
                            <a href="mobile-details.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="text-muted">This seller has no active listings right now.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
