<?php
require_once 'includes/auth-check.php';
requireLogin(0);
require_once 'config/payment.php';
require_once 'includes/payment-functions.php';

// ---- Buyer action: cancel a still-Pending request, or an already-Accepted reservation ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_reservation'])) {
    $rid = (int)$_POST['cancel_reservation'];
    if (cancelReservationRequest($conn, $rid, $_SESSION['user_id'])) {
        setFlash('info', 'Reservation request cancelled.');
    } elseif ($cancelled = cancelAcceptedReservation($conn, $rid, $_SESSION['user_id'])) {
        notify($conn, $cancelled['seller_id'], 'A buyer cancelled their reservation on your listing.' .
            ($cancelled['deposit_was_paid'] ? ' Their deposit is non-refundable and remains yours.' : ''), 'my-listings.php');
        setFlash('info', $cancelled['deposit_was_paid']
            ? 'Reservation cancelled. Your deposit is non-refundable and is kept by the seller.'
            : 'Reservation cancelled. The listing is available again.');
    } else {
        setFlash('danger', 'That reservation could not be cancelled (it may already be sold or handled).');
    }
    redirect('my-reservations.php');
}

// ---- All reservation requests this user has made, newest first ----
$stmt = mysqli_prepare($conn, "SELECT r.*, m.title AS mobile_title, m.image AS mobile_image, m.price, m.status AS mobile_status,
                                       u.fullname AS seller_name,
                                       p.gateway AS pay_gateway, p.amount AS pay_amount,
                                       p.transaction_id AS pay_transaction_id, p.status AS pay_status
                                FROM reservation_requests r
                                JOIN mobiles m ON r.mobile_id = m.id
                                JOIN users u ON r.seller_id = u.id
                                LEFT JOIN payment_intents p ON p.id = r.payment_intent_id
                                WHERE r.buyer_id = ?
                                ORDER BY r.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$reservations = mysqli_stmt_get_result($stmt);

$pageTitle = "My Reservations";
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<div class="container my-5">
    <h3 class="mb-4"><i class="bi bi-bookmark-star"></i> My Reservations</h3>

    <?php if (mysqli_num_rows($reservations) === 0): ?>
        <div class="alert alert-info">You haven't requested to reserve any phones yet. <a href="search.php">Browse mobiles</a> to find one.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead class="table-dark">
                    <tr>
                        <th>Phone</th>
                        <th>Seller</th>
                        <th>Price</th>
                        <th>Request Status</th>
                        <th>Deposit</th>
                        <th>Requested On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($reservations)): ?>
                        <tr>
                            <td class="d-flex align-items-center gap-2">
                                <img src="uploads/<?php echo htmlspecialchars($r['mobile_image']); ?>" width="48" height="48" style="object-fit:cover;border-radius:8px;" onerror="this.src='assets/images/default.jpg'">
                                <a href="mobile-details.php?id=<?php echo $r['mobile_id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($r['mobile_title']); ?></a>
                            </td>
                            <td><?php echo htmlspecialchars($r['seller_name']); ?></td>
                            <td><?php echo formatPrice($r['price']); ?></td>
                            <td>
                                <span class="badge <?php echo reservationBadgeClass($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span>
                                <?php if ($r['status'] === 'Accepted' && $r['mobile_status'] === 'Sold'): ?>
                                    <span class="badge badge-sold ms-1">Sold</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['status'] !== 'Accepted'): ?>
                                    <span class="text-muted small">&mdash;</span>
                                <?php else: ?>
                                    <span class="badge <?php echo paymentStatusBadgeClass($r['payment_status']); ?>"><?php echo htmlspecialchars($r['payment_status']); ?></span>
                                    <?php if ($r['payment_status'] === 'Paid'): ?>
                                        <div class="small text-muted mt-1">
                                            <?php echo formatPrice($r['pay_amount']); ?> via <?php echo htmlspecialchars(ucfirst($r['pay_gateway'])); ?>
                                            <?php if (!empty($r['pay_transaction_id'])): ?>
                                                <br>Ref: <?php echo htmlspecialchars($r['pay_transaction_id']); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d M Y, h:i A', strtotime($r['created_at'])); ?></td>
                            <td>
                                <?php if ($r['status'] === 'Pending'): ?>
                                    <form method="POST" onsubmit="return confirmDelete('Cancel this reservation request?')">
                                        <input type="hidden" name="cancel_reservation" value="<?php echo (int)$r['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Cancel</button>
                                    </form>
                                <?php elseif ($r['status'] === 'Accepted' && $r['mobile_status'] === 'Reserved'): ?>
                                    <?php if ($r['payment_status'] !== 'Paid'): ?>
                                        <a href="pay-deposit.php?reservation_id=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-success mb-1 d-block">
                                            <i class="bi bi-wallet2"></i> Pay Deposit
                                        </a>
                                    <?php endif; ?>
                                    <form method="POST" onsubmit="return confirm('<?php echo $r['payment_status'] === 'Paid' ? 'Cancel this reservation? Your deposit is non-refundable and will be kept by the seller.' : 'Cancel this reservation? The phone will become available to other buyers.'; ?>');">
                                        <input type="hidden" name="cancel_reservation" value="<?php echo (int)$r['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">&mdash;</span>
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
