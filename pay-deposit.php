<?php
require_once 'includes/auth-check.php';
requireLogin(0);
require_once 'config/payment.php';
require_once 'includes/payment-functions.php';

$reservationId = isset($_GET['reservation_id']) ? (int)$_GET['reservation_id'] : (int)($_POST['reservation_id'] ?? 0);
$reservation = getPayableReservation($conn, $reservationId, $_SESSION['user_id']);

if (!$reservation) {
    setFlash('danger', 'That reservation is not available for payment. It may already be paid, cancelled, or the listing has moved on.');
    redirect('my-reservations.php');
}

$error = null;

// ---- Buyer chose a gateway and confirmed ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gateway'])) {
    if (!verifyPaymentCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired, please try again.';
    } else {
        $gateway = $_POST['gateway'] === 'khalti' ? 'khalti' : 'esewa';

        // Already paid? Don't create a duplicate payment.
        if ($reservation['payment_status'] === 'Paid') {
            setFlash('info', 'This reservation is already paid.');
            redirect('my-reservations.php');
        }

        $paymentId = createDepositPaymentIntent($conn, $reservation, $gateway);

        if (!$paymentId) {
            $error = 'Could not start the payment. Please try again in a moment.';
        } elseif ($gateway === 'esewa') {
            $amount = number_format(getReservationDeposit(), 2, '.', '');
            $transactionUuid = $paymentId . '-' . time();

            $stmt = mysqli_prepare($conn, "UPDATE payment_intents SET transaction_id = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $transactionUuid, $paymentId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $signature = esewaSignature($amount, $transactionUuid, ESEWA_MERCHANT_CODE);

            $pageTitle = "Redirecting to eSewa";
            include 'includes/header.php';
            include 'includes/navbar.php';
            ?>
            <div class="container my-5 text-center">
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <p>Redirecting you to eSewa to complete your Rs. <?php echo htmlspecialchars($amount); ?> reservation deposit&hellip;</p>
                <form id="esewaForm" action="<?php echo ESEWA_FORM_URL; ?>" method="POST">
                    <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
                    <input type="hidden" name="tax_amount" value="0">
                    <input type="hidden" name="total_amount" value="<?php echo htmlspecialchars($amount); ?>">
                    <input type="hidden" name="transaction_uuid" value="<?php echo htmlspecialchars($transactionUuid); ?>">
                    <input type="hidden" name="product_code" value="<?php echo htmlspecialchars(ESEWA_MERCHANT_CODE); ?>">
                    <input type="hidden" name="product_service_charge" value="0">
                    <input type="hidden" name="product_delivery_charge" value="0">
                    <input type="hidden" name="success_url" value="<?php echo htmlspecialchars(PAYMENT_BASE_URL . '/esewa-verify.php'); ?>">
                    <input type="hidden" name="failure_url" value="<?php echo htmlspecialchars(PAYMENT_BASE_URL . '/esewa-verify.php?status=failure'); ?>">
                    <input type="hidden" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
                    <input type="hidden" name="signature" value="<?php echo htmlspecialchars($signature); ?>">
                    <noscript><button type="submit" class="btn btn-primary">Continue to eSewa</button></noscript>
                </form>
            </div>
            <script>document.getElementById('esewaForm').submit();</script>
            <?php
            include 'includes/footer.php';
            exit;
        } else { // khalti
            $amountPaisa = (int) round(getReservationDeposit() * 100);
            $payload = [
                'return_url'    => PAYMENT_BASE_URL . '/khalti-verify.php',
                'website_url'   => PAYMENT_BASE_URL,
                'amount'        => $amountPaisa,
                'purchase_order_id'   => (string)$paymentId,
                'purchase_order_name' => 'Reservation deposit - ' . $reservation['mobile_title'],
            ];

            $ch = curl_init(KHALTI_INITIATE_URL);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Key ' . KHALTI_SECRET_KEY,
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch); // TEMPORARY DEBUG - captured before close
            curl_close($ch);
            $data = json_decode((string)$response, true);

            if ($httpCode === 200 && !empty($data['payment_url']) && !empty($data['pidx'])) {
                $stmt = mysqli_prepare($conn, "UPDATE payment_intents SET transaction_id = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $data['pidx'], $paymentId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header('Location: ' . $data['payment_url']);
                exit;
            }

            markDepositFailed($conn, $paymentId);
            // TEMPORARY DEBUG - remove this block once Khalti is working.
            $error = 'Khalti could not be reached right now. Please try eSewa instead, or try again shortly.'
                . ' [DEBUG: httpCode=' . htmlspecialchars((string)$httpCode)
                . ', curlError=' . htmlspecialchars($curlErr)
                . ', response=' . htmlspecialchars((string)$response) . ']';
        }
    }
}

$pageTitle = "Pay Reservation Deposit";
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<div class="container my-5" style="max-width: 560px;">
    <div class="card shadow-sm p-4">
        <h4 class="mb-3"><i class="bi bi-shield-check"></i> Reservation Deposit</h4>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-3 mb-3">
            <img src="uploads/<?php echo htmlspecialchars($reservation['mobile_image']); ?>" width="64" height="64" style="object-fit:cover;border-radius:10px;" onerror="this.src='assets/images/default.jpg'">
            <div>
                <div class="fw-semibold"><?php echo htmlspecialchars($reservation['mobile_title']); ?></div>
                <div class="text-muted small">Seller: <?php echo htmlspecialchars($reservation['seller_name']); ?></div>
            </div>
        </div>

        <table class="table table-borderless mb-3">
            <tr>
                <td class="text-muted">Mobile Price</td>
                <td class="text-end"><?php echo formatPrice($reservation['mobile_price']); ?></td>
            </tr>
            <tr>
                <td class="text-muted fw-semibold">Reservation Deposit</td>
                <td class="text-end fw-semibold"><?php echo formatPrice(getReservationDeposit()); ?></td>
            </tr>
        </table>

        <div class="alert alert-light border small">
            This deposit confirms your reservation with the seller. It does not cover the full purchase price -
            the remaining amount is settled with the seller directly when you complete the deal in person.
            The deposit is paid through eSewa/Khalti's official test/sandbox environment for this project demo.
        </div>

        <form method="POST" class="d-grid gap-2">
            <input type="hidden" name="reservation_id" value="<?php echo (int)$reservation['id']; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(paymentCsrfToken()); ?>">

            <button type="submit" name="gateway" value="esewa" class="btn btn-success">
                <i class="bi bi-wallet2"></i> Pay with eSewa
            </button>
            <button type="submit" name="gateway" value="khalti" class="btn btn-khalti">
                <i class="bi bi-wallet2"></i> Pay with Khalti
            </button>
            <a href="my-reservations.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>