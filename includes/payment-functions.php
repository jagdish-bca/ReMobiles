<?php
/*
    =====================================================
    ReMobile - Reservation Deposit Payment Helpers
    Include AFTER includes/functions.php and config/payment.php:

        require_once 'includes/auth-check.php';
        require_once 'config/payment.php';
        require_once 'includes/payment-functions.php';

    Everything that touches money or a reservation's payment
    state lives here. Nothing in here trusts values sent by the
    browser (amount, status, ids) beyond looking them up and
    re-checking ownership against the database/session.
    =====================================================
*/

function getReservationDeposit()
{
    return RESERVATION_DEPOSIT;
}

function paymentStatusBadgeClass($status)
{
    switch ($status) {
        case 'Paid':     return 'badge-available';
        case 'Pending':  return 'badge-pending';
        case 'Refunded': return 'badge-sold';
        default:         return 'bg-secondary'; // Unpaid
    }
}

// ---- Lightweight CSRF token, scoped to the payment forms only ----
function paymentCsrfToken()
{
    if (empty($_SESSION['payment_csrf'])) {
        $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['payment_csrf'];
}

function verifyPaymentCsrf($token)
{
    return !empty($_SESSION['payment_csrf']) && is_string($token) && hash_equals($_SESSION['payment_csrf'], $token);
}

// Fetch a reservation_requests row the current buyer is allowed to pay for:
// must belong to this buyer, must be Accepted by the seller, and the
// mobile must still actually be Reserved (not since Sold/relisted).
function getPayableReservation($conn, $reservationId, $buyerId)
{
    $stmt = mysqli_prepare($conn, "SELECT r.*, m.title AS mobile_title, m.price AS mobile_price,
                                           m.image AS mobile_image, m.status AS mobile_status,
                                           u.fullname AS seller_name
                                    FROM reservation_requests r
                                    JOIN mobiles m ON r.mobile_id = m.id
                                    JOIN users u ON r.seller_id = u.id
                                    WHERE r.id = ? AND r.buyer_id = ? AND r.status = 'Accepted'
                                          AND m.status = 'Reserved'
                                    LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $reservationId, $buyerId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

// Look up a payment_intents row, optionally scoped to a buyer for
// authorization checks on the return/verify pages.
function getPaymentIntent($conn, $paymentId, $buyerId = null)
{
    if ($buyerId !== null) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM payment_intents WHERE id = ? AND buyer_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ii", $paymentId, $buyerId);
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM payment_intents WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $paymentId);
    }
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

// Create a new Pending payment_intent for a reservation deposit and
// link it back onto the reservation request. The amount is ALWAYS the
// server-side deposit constant - never anything read from the request.
// Returns the new payment_intents.id, or false on failure.
function createDepositPaymentIntent($conn, $reservation, $gateway)
{
    mysqli_begin_transaction($conn);
    try {
        $amount = getReservationDeposit();

        $stmt = mysqli_prepare($conn, "INSERT INTO payment_intents (buyer_id, mobile_id, reservation_id, gateway, amount, status)
                                        VALUES (?, ?, ?, ?, ?, 'Pending')");
        mysqli_stmt_bind_param($stmt, "iiisd", $reservation['buyer_id'], $reservation['mobile_id'], $reservation['id'], $gateway, $amount);
        mysqli_stmt_execute($stmt);
        $paymentId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // Only move to Pending if this reservation isn't already Paid
        // (guards against re-initiating a payment for an already-paid deposit)
        $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET payment_status = 'Pending', payment_intent_id = ?
                                        WHERE id = ? AND payment_status != 'Paid'");
        mysqli_stmt_bind_param($stmt, "ii", $paymentId, $reservation['id']);
        mysqli_stmt_execute($stmt);
        $ok = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if (!$ok) {
            mysqli_rollback($conn);
            return false;
        }

        mysqli_commit($conn);
        return $paymentId;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return false;
    }
}

// Finalize a successful, gateway-verified payment. Idempotent: only the
// first call (while status is still Pending) actually applies anything,
// so a replayed callback/return visit can't double-process.
function markDepositPaid($conn, $paymentId, $transactionId)
{
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "UPDATE payment_intents SET status = 'Completed', transaction_id = ?, verified_at = NOW()
                                        WHERE id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "si", $transactionId, $paymentId);
        mysqli_stmt_execute($stmt);
        $ok = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if (!$ok) {
            // Either unknown id, or already processed - nothing more to do.
            mysqli_rollback($conn);
            return false;
        }

        $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET payment_status = 'Paid'
                                        WHERE payment_intent_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $paymentId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return true;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return false;
    }
}

// Mark a payment as failed/cancelled and let the buyer retry.
function markDepositFailed($conn, $paymentId)
{
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "UPDATE payment_intents SET status = 'Failed' WHERE id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $paymentId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET payment_status = 'Unpaid', payment_intent_id = NULL
                                        WHERE payment_intent_id = ? AND payment_status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $paymentId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return true;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return false;
    }
}

// ---- eSewa v2 signature (HMAC-SHA256, base64) ----
function esewaSignature($totalAmount, $transactionUuid, $productCode)
{
    $message = "total_amount={$totalAmount},transaction_uuid={$transactionUuid},product_code={$productCode}";
    return base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));
}

// Server-to-server status check against eSewa - this is the ONLY thing
// that is allowed to mark a payment Completed for the esewa gateway.
// Never trust the success_url query string alone.
function verifyEsewaPayment($productCode, $transactionUuid, $totalAmount)
{
    $url = ESEWA_STATUS_CHECK_URL . '?' . http_build_query([
        'product_code'     => $productCode,
        'total_amount'     => $totalAmount,
        'transaction_uuid' => $transactionUuid,
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return ['ok' => false, 'ref' => null];
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return ['ok' => false, 'ref' => null];
    }

    $status = $data['status'] ?? '';
    $ref    = $data['ref_id'] ?? $transactionUuid;

    return ['ok' => ($status === 'COMPLETE'), 'ref' => $ref];
}

// Server-to-server lookup against Khalti - the only thing allowed to
// mark a payment Completed for the khalti gateway.
function verifyKhaltiPayment($pidx)
{
    $ch = curl_init(KHALTI_LOOKUP_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['pidx' => $pidx]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Key ' . KHALTI_SECRET_KEY,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return ['ok' => false, 'amount_paisa' => 0];
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return ['ok' => false, 'amount_paisa' => 0];
    }

    $status = $data['status'] ?? '';
    $amount = $data['total_amount'] ?? 0; // paisa

    return ['ok' => ($status === 'Completed'), 'amount_paisa' => (int)$amount];
}
