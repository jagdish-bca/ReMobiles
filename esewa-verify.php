<?php
require_once 'includes/auth-check.php';
requireLogin(0);
require_once 'config/payment.php';
require_once 'includes/payment-functions.php';

$success = false;
$message = '';

if (isset($_GET['status']) && $_GET['status'] === 'failure') {
    // Buyer cancelled or eSewa reported failure before returning - nothing to
    // verify server-side, just release the Pending intent if we can find it.
    $message = 'Payment was cancelled or did not complete.';
} elseif (isset($_GET['data'])) {
    $decoded = json_decode(base64_decode($_GET['data']), true);
    $transactionUuid = is_array($decoded) ? ($decoded['transaction_uuid'] ?? '') : '';
    $paymentId = (int) (explode('-', (string)$transactionUuid)[0] ?? 0);

    $payment = $paymentId ? getPaymentIntent($conn, $paymentId, $_SESSION['user_id']) : null;

    if (!$payment || $payment['gateway'] !== 'esewa' || $payment['transaction_id'] !== $transactionUuid) {
        $message = 'This payment reference could not be verified.';
    } elseif ($payment['status'] !== 'Pending') {
        // Already processed (e.g. page reloaded) - treat as success if it was completed.
        $success = ($payment['status'] === 'Completed');
        $message = $success ? 'Your reservation deposit is confirmed.' : 'This payment has already been processed.';
    } else {
        // Authoritative check: ask eSewa directly, using OUR stored amount -
        // never the amount from the returned data string.
        $amount = number_format($payment['amount'], 2, '.', '');
        $result = verifyEsewaPayment(ESEWA_MERCHANT_CODE, $transactionUuid, $amount);

        if ($result['ok']) {
            markDepositPaid($conn, $paymentId, $result['ref']);
            $success = true;
            $message = 'Your reservation deposit is confirmed.';

            // Let the seller know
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
            $message = 'eSewa could not confirm this payment.';
        }
    }
} else {
    $message = 'No payment information was received.';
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
