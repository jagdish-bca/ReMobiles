<?php
require_once 'includes/auth-check.php';
requireLogin(0);
require_once 'config/payment.php';
require_once 'includes/payment-functions.php';

$success = false;
$message = '';

$pidx = $_GET['pidx'] ?? '';
$paymentId = (int) ($_GET['purchase_order_id'] ?? 0);

$payment = $paymentId ? getPaymentIntent($conn, $paymentId, $_SESSION['user_id']) : null;

if (!$pidx || !$payment || $payment['gateway'] !== 'khalti' || $payment['transaction_id'] !== $pidx) {
    $message = 'This payment reference could not be verified.';
} elseif ($payment['status'] !== 'Pending') {
    $success = ($payment['status'] === 'Completed');
    $message = $success ? 'Your reservation deposit is confirmed.' : 'This payment has already been processed.';
} else {
    // Authoritative check: ask Khalti directly via server-side lookup.
    $result = verifyKhaltiPayment($pidx);
    $expectedPaisa = (int) round($payment['amount'] * 100);

    if ($result['ok'] && $result['amount_paisa'] === $expectedPaisa) {
        markDepositPaid($conn, $paymentId, $pidx);
        $success = true;
        $message = 'Your reservation deposit is confirmed.';

        $r = getPaymentIntent($conn, $paymentId);
        if ($r && !empty($r['reservation_id'])) {
            $rs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT seller_id, mobile_id FROM reservation_requests WHERE id = " . (int)$r['reservation_id']));
            if ($rs) {
                $mobileTitle = mysqli_fetch_assoc(mysqli_query($conn, "SELECT title FROM mobiles WHERE id = " . (int)$rs['mobile_id']))['title'] ?? 'your listing';
                notify($conn, $rs['seller_id'], "Reservation deposit received for \"$mobileTitle\".", 'my-listings.php');
            }
        }
    } else {
        markDepositFailed($conn, $paymentId);
        $message = 'Khalti could not confirm this payment, or the amount did not match.';
    }
}

$pageTitle = $success ? "Payment Successful" : "Payment Not Completed";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5 text-center" style="max-width: 520px;">
    <div class="card shadow-sm p-5">
        <?php if ($success): ?>
            <i class="bi bi-check-circle-fill text-success" style="font-size:3rem;"></i>
            <h4 class="mt-3">Deposit Paid</h4>
        <?php else: ?>
            <i class="bi bi-x-circle-fill text-danger" style="font-size:3rem;"></i>
            <h4 class="mt-3">Payment Not Completed</h4>
        <?php endif; ?>
        <p class="text-muted"><?php echo htmlspecialchars($message); ?></p>
        <a href="my-reservations.php" class="btn btn-primary mt-2">Go to My Reservations</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
