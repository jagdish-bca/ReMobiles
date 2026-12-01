<?php
require_once 'includes/auth-check.php';
require_once 'config/payment.php';
require_once 'includes/payment-functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    redirect('search.php');
}

// ---- Fetch mobile + seller + brand + category ----
$stmt = mysqli_prepare($conn, "SELECT m.*, b.brand_name, c.category_name,
                                       u.fullname AS seller_name, u.email AS seller_email, u.phone AS seller_phone
                                FROM mobiles m
                                JOIN brands b ON m.brand_id = b.id
                                JOIN categories c ON m.category_id = c.id
                                JOIN users u ON m.user_id = u.id
                                WHERE m.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$mobile = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$mobile) {
    redirect('404.php');
}

// ---- Handle "Contact Seller" message form ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    requireLogin(0);

    $messageText = trim($_POST['message']);
    if (!empty($messageText) && $_SESSION['user_id'] != $mobile['user_id']) {
        $stmt = mysqli_prepare($conn, "INSERT INTO messages (sender_id, receiver_id, mobile_id, message) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiis", $_SESSION['user_id'], $mobile['user_id'], $id, $messageText);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        notify($conn, $mobile['user_id'], htmlspecialchars($_SESSION['fullname']) . ' sent you a message about "' . htmlspecialchars($mobile['title']) . '"', "thread.php?mobile_id=$id&with=" . $_SESSION['user_id']);

        // CHANGED: send the buyer straight into the conversation thread
        // instead of just flashing a "message sent" notice
        redirect("thread.php?mobile_id=$id&with=" . $mobile['user_id']);
    }
}

// ---- Handle "Reserve Phone" (creates a reservation request for the seller to accept/reject) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserve'])) {
    requireLogin(0);

    if ($_SESSION['user_id'] != $mobile['user_id']
        && $mobile['status'] === 'Approved'
        && !getActiveReservation($conn, $id, $_SESSION['user_id'])) {

        createReservationRequest($conn, $id, $_SESSION['user_id'], $mobile['user_id']);
        notify($conn, $mobile['user_id'], htmlspecialchars($_SESSION['fullname']) . ' requested to reserve "' . htmlspecialchars($mobile['title']) . '"', 'my-listings.php');
        setFlash('success', 'Reservation request sent! The seller will accept or reject it soon.');
    }
    redirect("mobile-details.php?id=$id");
}

// ---- Handle "Cancel Reservation Request" (Pending) or "Cancel Reservation" (Accepted) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_reservation'])) {
    requireLogin(0);
    $rid = (int)$_POST['cancel_reservation'];
    if (cancelReservationRequest($conn, $rid, $_SESSION['user_id'])) {
        setFlash('info', 'Your reservation request was cancelled.');
    } elseif ($cancelled = cancelAcceptedReservation($conn, $rid, $_SESSION['user_id'])) {
        notify($conn, $cancelled['seller_id'], 'A buyer cancelled their reservation on your listing.' .
            ($cancelled['deposit_was_paid'] ? ' Their deposit is non-refundable and remains yours.' : ''), 'my-listings.php');
        setFlash('info', $cancelled['deposit_was_paid']
            ? 'Reservation cancelled. Your deposit is non-refundable and is kept by the seller.'
            : 'Reservation cancelled. The listing is available again.');
    } else {
        setFlash('danger', 'That reservation could not be cancelled (it may already be sold or handled).');
    }
    redirect("mobile-details.php?id=$id");
}

// ---- Related mobiles (same brand, excluding current) ----
$stmt = mysqli_prepare($conn, "SELECT m.*, b.brand_name FROM mobiles m
                                JOIN brands b ON m.brand_id = b.id
                                WHERE m.brand_id = ? AND m.id != ? AND m.status = 'Approved'
                                LIMIT 4");
mysqli_stmt_bind_param($stmt, "ii", $mobile['brand_id'], $id);
mysqli_stmt_execute($stmt);
$related = mysqli_stmt_get_result($stmt);

// ---- Buyer's existing reservation request state on this listing (for the button below) ----
$myReservation = null;
if (isLoggedIn() && $_SESSION['user_id'] != $mobile['user_id']) {
    $myReservation = getActiveReservation($conn, $id, $_SESSION['user_id']);
}

$pageTitle = htmlspecialchars($mobile['title']);
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<div class="container my-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="search.php">Browse</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($mobile['title']); ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Image -->
        <div class="col-md-5 text-center">
            <img src="uploads/<?php echo htmlspecialchars($mobile['image']); ?>" class="detail-img" alt="<?php echo htmlspecialchars($mobile['title']); ?>" onerror="this.src='assets/images/default.jpg'">
        </div>

        <!-- Specifications -->
        <div class="col-md-7">
            <span class="badge <?php echo statusBadgeClass($mobile['status']); ?>"><?php echo htmlspecialchars($mobile['status']); ?></span>
            <h2 class="mt-2"><?php echo htmlspecialchars($mobile['title']); ?></h2>
            <p class="price-tag fs-3"><?php echo formatPrice($mobile['price']); ?></p>

            <table class="table table-sm w-75">
                <tr><th>Brand</th><td><?php echo htmlspecialchars($mobile['brand_name']); ?></td></tr>
                <tr><th>Category</th><td><?php echo htmlspecialchars($mobile['category_name']); ?></td></tr>
                <tr><th>Model</th><td><?php echo htmlspecialchars($mobile['model']); ?></td></tr>
                <tr><th>RAM</th><td><?php echo htmlspecialchars($mobile['ram']); ?></td></tr>
                <tr><th>Storage</th><td><?php echo htmlspecialchars($mobile['storage']); ?></td></tr>
                <tr><th>Battery Health</th><td><?php echo htmlspecialchars($mobile['battery_health']); ?></td></tr>
                <tr><th>Color</th><td><?php echo htmlspecialchars($mobile['color']); ?></td></tr>
                <tr><th>Condition</th><td><?php echo htmlspecialchars($mobile['condition']); ?></td></tr>
                <tr><th>Posted On</th><td><?php echo date('d M Y', strtotime($mobile['created_at'])); ?></td></tr>
            </table>

            <h5 class="mt-3">Description</h5>
            <p><?php echo nl2br(htmlspecialchars($mobile['description'])); ?></p>

            <?php if (!isLoggedIn()): ?>
                <hr>
                <p><a href="login.php">Login</a> to view seller details and contact the seller.</p>

            <?php elseif ($_SESSION['user_id'] == $mobile['user_id']): ?>
                <!-- CHANGED: owner's own listing never shows the Seller Information
                     section at all, per the "improve seller view" requirement -->
                <hr>
                <p class="text-muted mb-2">This is your own listing.</p>
                <a href="edit-mobile.php?id=<?php echo $mobile['id']; ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil"></i> Edit Listing
                </a>

            <?php else: ?>
                <hr>
                <h5>Seller Information</h5>
                <p class="mb-1">
                    <i class="bi bi-person"></i>
                    <a href="seller-profile.php?id=<?php echo (int)$mobile['user_id']; ?>">
                        <?php echo htmlspecialchars($mobile['seller_name']); ?>
                    </a>
                </p>

                <?php $unlocked = hasContactPermission($conn, $_SESSION['user_id'], $mobile['user_id']); ?>
                <?php if ($unlocked): ?>
                    <p class="mb-1"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($mobile['seller_email']); ?></p>
                    <?php if (!empty($mobile['seller_phone'])): ?>
                        <p class="mb-3"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($mobile['seller_phone']); ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted small mb-3"><i class="bi bi-lock"></i> Contact details will appear here once the seller replies to your message.</p>
                <?php endif; ?>

                <form method="POST" class="mt-2">
                    <div class="mb-2">
                        <textarea name="message" class="form-control" rows="3" placeholder="Write a message to the seller..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Contact Seller</button>
                </form>

                <a href="messages.php" class="small d-inline-block mt-2"><i class="bi bi-chat-dots"></i> View all your messages</a>

                <?php /* CHANGED: a Reserved mobile now checks whether it's THIS buyer's own
                         accepted reservation first, so they see their deposit CTA/status
                         instead of the generic "reserved by another buyer" message. */ ?>
                <?php if ($mobile['status'] === 'Reserved' && $myReservation && $myReservation['status'] === 'Accepted'): ?>
                    <div class="mt-4">
                        <?php if ($myReservation['payment_status'] === 'Paid'): ?>
                            <span class="badge badge-available fs-6 px-3 py-2"><i class="bi bi-check-circle"></i> Reservation Deposit Paid</span>
                            <p class="text-muted small mt-2 mb-2">Your Rs. <?php echo number_format(getReservationDeposit(), 0); ?> deposit is confirmed. Arrange the inspection and remaining payment with the seller directly.</p>
                        <?php else: ?>
                            <h6><i class="bi bi-check-circle text-success"></i> Your Reservation Was Accepted</h6>
                            <p class="text-muted small mb-2">Pay the reservation deposit to confirm and hold your reservation.</p>
                            <a href="pay-deposit.php?reservation_id=<?php echo (int)$myReservation['id']; ?>" class="btn btn-success mb-2">
                                <i class="bi bi-wallet2"></i> Pay Rs. <?php echo number_format(getReservationDeposit(), 0); ?> Deposit
                            </a>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('<?php echo $myReservation['payment_status'] === 'Paid' ? 'Cancel your reservation? Your deposit is non-refundable and will be kept by the seller.' : 'Cancel your reservation? The phone will become available to other buyers.'; ?>');">
                            <input type="hidden" name="cancel_reservation" value="<?php echo (int)$myReservation['id']; ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm d-block"><i class="bi bi-x-circle"></i> Cancel Reservation</button>
                        </form>
                    </div>
                <?php elseif ($mobile['status'] === 'Reserved'): ?>
                    <div class="mt-4 text-muted small"><i class="bi bi-bookmark-check"></i> This phone has already been reserved by another buyer.</div>
                <?php elseif ($mobile['status'] === 'Sold'): ?>
                    <div class="mt-4 text-muted small"><i class="bi bi-check-circle"></i> This phone has already been sold.</div>
                <?php elseif ($mobile['status'] === 'Approved'): ?>
                    <div class="mt-4">
                        <?php if ($myReservation && $myReservation['status'] === 'Pending'): ?>
                            <h6>Reservation Requested</h6>
                            <p class="text-muted small mb-2"><i class="bi bi-hourglass-split"></i> Waiting for the seller to accept or reject your request.</p>
                            <form method="POST">
                                <input type="hidden" name="cancel_reservation" value="<?php echo (int)$myReservation['id']; ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Cancel Request</button>
                            </form>
                        <?php else: ?>
                            <h6>Reserve this phone</h6>
                            <p class="text-muted small mb-2">Reserving sends a request to the seller. Once accepted, you'll pay a small refundable-by-arrangement reservation deposit online; the rest of the price is settled with the seller directly at inspection.</p>
                            <form method="POST">
                                <input type="hidden" name="reserve" value="1">
                                <button type="submit" class="btn btn-success"><i class="bi bi-bookmark-plus"></i> Reserve Phone</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </div>

    <!-- Related Mobiles -->
    <?php if (mysqli_num_rows($related) > 0): ?>
        <h4 class="mt-5 mb-3">Related Mobiles</h4>
        <div class="row g-4">
            <?php while ($r = mysqli_fetch_assoc($related)): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card mobile-card">
                        <img src="uploads/<?php echo htmlspecialchars($r['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($r['title']); ?>" onerror="this.src='assets/images/default.jpg'">
                        <div class="card-body">
                            <h6 class="card-title"><?php echo htmlspecialchars($r['title']); ?></h6>
                            <p class="price-tag"><?php echo formatPrice($r['price']); ?></p>
                            <a href="mobile-details.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>