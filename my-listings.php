<?php
require_once 'includes/auth-check.php';
requireLogin(0);
require_once 'config/payment.php';
require_once 'includes/payment-functions.php';

// ---- Seller action: accept a reservation request ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_request'])) {
    $req = acceptReservationRequest($conn, (int)$_POST['accept_request'], $_SESSION['user_id']);
    if ($req) {
        notify($conn, $req['buyer_id'], 'Your reservation request was accepted!', 'my-reservations.php');
        setFlash('success', 'Reservation accepted. The listing is now marked Reserved.');
    } else {
        setFlash('danger', 'That request could not be found or was already handled.');
    }
    redirect('my-listings.php');
}

// ---- Seller action: reject a reservation request ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_request'])) {
    $req = rejectReservationRequest($conn, (int)$_POST['reject_request'], $_SESSION['user_id']);
    if ($req) {
        notify($conn, $req['buyer_id'], 'Your reservation request was rejected.', 'my-reservations.php');
        setFlash('info', 'Reservation request rejected.');
    } else {
        setFlash('danger', 'That request could not be found or was already handled.');
    }
    redirect('my-listings.php');
}

// ---- Seller action: mark a Reserved listing as Sold ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_sold'])) {
    $mobileId = (int)$_POST['mark_sold'];
    if (markMobileSold($conn, $mobileId, $_SESSION['user_id'])) {
        setFlash('success', 'Listing marked as Sold.');
    } else {
        setFlash('danger', 'Only a Reserved listing can be marked Sold.');
    }
    redirect('my-listings.php');
}

// ---- Pending reservation requests on this seller's listings ----
$stmt = mysqli_prepare($conn, "SELECT r.*, m.title AS mobile_title, m.image AS mobile_image, u.fullname AS buyer_name
                                FROM reservation_requests r
                                JOIN mobiles m ON r.mobile_id = m.id
                                JOIN users u ON r.buyer_id = u.id
                                WHERE r.seller_id = ? AND r.status = 'Pending'
                                ORDER BY r.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$reservationRequests = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

// CHANGED: left-join the (at most one) Accepted reservation on each listing so
// the seller can see the deposit status alongside the Reserved badge.
$stmt = mysqli_prepare($conn, "SELECT m.*, b.brand_name, c.category_name, r.payment_status AS deposit_status FROM mobiles m
                                JOIN brands b ON m.brand_id = b.id
                                JOIN categories c ON m.category_id = c.id
                                LEFT JOIN reservation_requests r ON r.mobile_id = m.id AND r.status = 'Accepted'
                                WHERE m.user_id = ?
                                ORDER BY m.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$listings = mysqli_stmt_get_result($stmt);

$pageTitle = "My Listings";
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3><i class="bi bi-list-ul"></i> My Listings</h3>
        <a href="add-mobile.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add New Listing</a>
    </div>

    <!-- Reservation Requests -->
    <div class="mb-5">
        <h5 class="mb-3"><i class="bi bi-bookmark-star"></i> Reservation Requests</h5>
        <?php if (mysqli_num_rows($reservationRequests) === 0): ?>
            <div class="alert alert-info mb-0">No pending reservation requests right now.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle bg-white">
                    <thead class="table-dark">
                        <tr><th>Phone</th><th>Buyer</th><th>Request Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($r = mysqli_fetch_assoc($reservationRequests)): ?>
                            <tr>
                                <td class="d-flex align-items-center gap-2">
                                    <img src="uploads/<?php echo htmlspecialchars($r['mobile_image']); ?>" width="44" height="44" style="object-fit:cover;border-radius:8px;" onerror="this.src='assets/images/default.jpg'">
                                    <a href="mobile-details.php?id=<?php echo $r['mobile_id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($r['mobile_title']); ?></a>
                                </td>
                                <td><?php echo htmlspecialchars($r['buyer_name']); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($r['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="accept_request" value="<?php echo (int)$r['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Accept</button>
                                    </form>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="reject_request" value="<?php echo (int)$r['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete('Reject this reservation request?')"><i class="bi bi-x-lg"></i> Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if (mysqli_num_rows($listings) === 0): ?>
        <div class="alert alert-info">You haven't listed any mobiles yet. <a href="add-mobile.php">Post your first listing</a>.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead class="table-dark">
                    <tr>
                        <th>Photo</th>
                        <th>Title</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Posted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($m = mysqli_fetch_assoc($listings)): ?>
                        <tr>
                            <td><img src="uploads/<?php echo htmlspecialchars($m['image']); ?>" width="60" height="60" style="object-fit:cover;" onerror="this.src='assets/images/default.jpg'"></td>
                            <td><?php echo htmlspecialchars($m['title']); ?></td>
                            <td><?php echo htmlspecialchars($m['brand_name']); ?></td>
                            <td><?php echo htmlspecialchars($m['category_name']); ?></td>
                            <td><?php echo formatPrice($m['price']); ?></td>
                            <td>
                                <span class="badge <?php echo statusBadgeClass($m['status']); ?>"><?php echo htmlspecialchars($m['status']); ?></span>
                                <?php if ($m['status'] === 'Reserved' && $m['deposit_status']): ?>
                                    <span class="badge <?php echo paymentStatusBadgeClass($m['deposit_status']); ?>" title="Reservation deposit status">Deposit: <?php echo htmlspecialchars($m['deposit_status']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d M Y', strtotime($m['created_at'])); ?></td>
                            <td>
                                <a href="mobile-details.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                <?php if (in_array($m['status'], ['Pending', 'Approved'], true)): ?>
                                    <a href="edit-mobile.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <a href="delete-mobile.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirmDelete('Delete this listing?')"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                                <?php if ($m['status'] === 'Reserved'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="mark_sold" value="<?php echo $m['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-dark" title="Mark Sold" onclick="return confirmDelete('Mark this listing as Sold?')"><i class="bi bi-check-circle"></i> Mark Sold</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
mysqli_stmt_close($stmt);
include 'includes/footer.php';
?>
