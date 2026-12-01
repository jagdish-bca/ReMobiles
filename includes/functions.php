<?php
/*
    =====================================================
    ReMobile - Common Helper Functions
    This file assumes config/database.php has already been
    loaded, so $conn is available.
    =====================================================
*/

// Redirect helper
function redirect($url)
{
    header("Location: " . $url);
    exit();
}

// Check if user is logged in
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Check if logged-in user is admin
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Force a user to be logged in, otherwise send to login page
// $depth = how many folders deep the current file is (0 = root, 1 = /admin)
function requireLogin($depth = 0)
{
    // CHANGED: prevent the browser from serving this protected page from
    // cache after logout (fixes the "Back button still shows the page" issue)
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");

    if (!isLoggedIn()) {
        // CHANGED: remember where the user was trying to go, so login.php
        // can send them back here instead of always to the homepage
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect(str_repeat('../', $depth) . 'login.php');
    }
}

// Force admin access only, otherwise send to the admin login page
function requireAdmin()
{
    // CHANGED: same back-button cache prevention for admin pages
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");

    if (!isLoggedIn() || !isAdmin()) {
        redirect('login.php'); // called only from files inside /admin/, so this resolves to admin/login.php
    }
}

// Flash message helpers (stored in session, shown once)
function setFlash($type, $message)
{
    $_SESSION['flash_type'] = $type;   // success, danger, warning, info
    $_SESSION['flash_message'] = $message;
}

function showFlash()
{
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'];
        $msg  = $_SESSION['flash_message'];
        echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                $msg
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

// CHANGED: a modal-style popup for important moments (login, registration)
// - distinct from showFlash()'s inline banner, which stays for routine
// notices (listing updates, form errors, etc.)
function setPopup($title, $message, $type = 'success')
{
    $_SESSION['popup_title']   = $title;
    $_SESSION['popup_message'] = $message;
    $_SESSION['popup_type']    = $type; // success | info
}

function showPopup()
{
    if (!isset($_SESSION['popup_message'])) {
        return;
    }

    $title = htmlspecialchars($_SESSION['popup_title']);
    $msg   = htmlspecialchars($_SESSION['popup_message']);
    $type  = $_SESSION['popup_type'];
    $icon  = $type === 'success' ? 'bi-check-circle-fill' : 'bi-info-circle-fill';
    $iconColor = $type === 'success' ? 'var(--success)' : 'var(--primary)';

    echo "
    <div class='modal fade' id='welcomePopupModal' tabindex='-1' aria-hidden='true'>
      <div class='modal-dialog modal-dialog-centered'>
        <div class='modal-content' style='border-radius: var(--radius-lg); border: none;'>
          <div class='modal-body text-center p-4 p-md-5'>
            <i class='bi $icon' style='font-size:3.2rem; color:$iconColor;'></i>
            <h4 class='mt-3 mb-2'>$title</h4>
            <p class='text-muted mb-4'>$msg</p>
            <button type='button' class='btn btn-primary px-4' data-bs-dismiss='modal'>Continue</button>
          </div>
        </div>
      </div>
    </div>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('welcomePopupModal');
        if (el) { new bootstrap.Modal(el).show(); }
      });
    </script>";

    unset($_SESSION['popup_title']);
    unset($_SESSION['popup_message']);
    unset($_SESSION['popup_type']);
}

// Handle mobile image upload, returns filename to store in DB
function uploadMobileImage($file, $uploadDir)
{
    $default = 'default.jpg';

    if (!isset($file) || $file['error'] !== 0) {
        return $default;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return $default;
    }

    // Generate a unique file name to avoid overwriting
    $newName = uniqid('mobile_', true) . '.' . $ext;
    $targetPath = rtrim($uploadDir, '/') . '/' . $newName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $newName;
    }

    return $default;
}

// Format price nicely
function formatPrice($price)
{
    return "Rs. " . number_format($price, 2);
}

// Return a Bootstrap/custom badge class for a mobile listing status
// CHANGED: now covers the full Pending/Approved/Reserved/Sold/Rejected workflow
function statusBadgeClass($status)
{
    switch ($status) {
        case 'Approved': return 'badge-available'; // green - live and visible to buyers
        case 'Pending':  return 'badge-pending';    // amber - awaiting admin review
        case 'Reserved': return 'badge-reserved';   // blue - buyer has reserved it
        case 'Sold':     return 'badge-sold';       // gray - deal completed
        case 'Rejected': return 'badge-rejected';   // red - admin rejected the listing
        default:         return 'bg-secondary';
    }
}

/* =====================================================
   OTP Verification Helpers (email + mocked phone)
   ===================================================== */

// Generate a random 6-digit numeric code
function generateOtpCode()
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Create and store a new OTP for a user, replacing any unverified one of the same type
function createOtp($conn, $userId, $type)
{
    $code = generateOtpCode();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Clear out old unverified codes of this type so only the latest is valid
    $stmt = mysqli_prepare($conn, "DELETE FROM otp_verifications WHERE user_id = ? AND type = ? AND verified = 0");
    mysqli_stmt_bind_param($stmt, "is", $userId, $type);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "INSERT INTO otp_verifications (user_id, otp_code, type, expires_at) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $userId, $code, $type, $expiresAt);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $code;
}

// Send the email OTP via PHP's mail(). On XAMPP without SMTP configured this
// often silently fails - that's fine, verify-otp.php also shows the code
// on-screen in a "Development Mode" box as a reliable fallback for demos.
function sendEmailOtp($toEmail, $code)
{
    $subject = "Your ReMobile verification code";
    $message = "Your ReMobile email verification code is: $code\n\nThis code expires in 10 minutes.";
    $headers = "From: no-reply@remobile.com";

    return @mail($toEmail, $subject, $message, $headers);
}

// Verify a submitted code against the latest unverified OTP of that type
function verifyOtpCode($conn, $userId, $submittedCode, $type)
{
    $stmt = mysqli_prepare($conn, "SELECT id, otp_code, expires_at FROM otp_verifications
                                    WHERE user_id = ? AND type = ? AND verified = 0
                                    ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "is", $userId, $type);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if (!$row) {
        return ['success' => false, 'message' => 'No verification code found. Please request a new one.'];
    }
    if (strtotime($row['expires_at']) < time()) {
        return ['success' => false, 'message' => 'This code has expired. Please request a new one.'];
    }
    if ($row['otp_code'] !== $submittedCode) {
        return ['success' => false, 'message' => 'Incorrect code. Please try again.'];
    }

    // Mark this OTP row as verified
    $stmt = mysqli_prepare($conn, "UPDATE otp_verifications SET verified = 1 WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $row['id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Mark the corresponding column on the user as verified
    $column = $type === 'email' ? 'email_verified' : 'phone_verified';
    $stmt = mysqli_prepare($conn, "UPDATE users SET $column = 1 WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return ['success' => true, 'message' => ucfirst($type) . ' verified successfully.'];
}

// Fetch the current (unverified, unexpired) OTP code for display in dev-mode fallback
function getCurrentOtpCode($conn, $userId, $type)
{
    $stmt = mysqli_prepare($conn, "SELECT otp_code FROM otp_verifications
                                    WHERE user_id = ? AND type = ? AND verified = 0
                                    ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "is", $userId, $type);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    return $row ? $row['otp_code'] : null;
}

/* =====================================================
   Inbox / Messaging Helpers
   ===================================================== */

// Total unread messages for a user, shown as a navbar badge
function getUnreadMessageCount($conn, $userId)
{
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM messages WHERE receiver_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    return (int) $row['total'];
}

// Has the seller replied at least once to this buyer about this listing?
// Kept for backward compatibility - hasContactPermission() below is now
// used on mobile-details.php instead, since contact unlock is per-seller
// (all their listings), not per-listing.
function sellerHasReplied($conn, $mobileId, $sellerId, $buyerId)
{
    $stmt = mysqli_prepare($conn, "SELECT id FROM messages
                                    WHERE mobile_id = ? AND sender_id = ? AND receiver_id = ?
                                    LIMIT 1");
    mysqli_stmt_bind_param($stmt, "iii", $mobileId, $sellerId, $buyerId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $found = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $found;
}

// CHANGED: does this buyer have a standing permission to see this seller's
// contact info? Once granted (seller's first reply), this is permanent and
// applies to ALL of that seller's listings, not just the one that started it.
function hasContactPermission($conn, $buyerId, $sellerId)
{
    $stmt = mysqli_prepare($conn, "SELECT 1 FROM seller_contact_permissions WHERE buyer_id = ? AND seller_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $buyerId, $sellerId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $found = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $found;
}

// Grant a buyer permanent contact-visibility for a seller (call this when
// the seller sends their first reply to that buyer).
function grantContactPermission($conn, $buyerId, $sellerId)
{
    $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO seller_contact_permissions (buyer_id, seller_id) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ii", $buyerId, $sellerId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/* =====================================================
   Notifications
   ===================================================== */

// Create a simple in-app notification for a user (Listing Approved,
// Reservation Request Received, Reservation Accepted/Rejected,
// Phone Marked Sold, New Message, etc.)
function notify($conn, $userId, $message, $link = null)
{
    $stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $userId, $message, $link);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Total unread notifications for a user, shown as a navbar bell badge
function getUnreadNotificationCount($conn, $userId)
{
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    return (int) $row['total'];
}

/* =====================================================
   Reservation Workflow
   (Buyer requests -> Seller accepts/rejects -> Seller marks Sold.
   Admin never touches reservation state - moderation only.)
   ===================================================== */

// Badge class for a reservation_requests.status value (distinct from
// statusBadgeClass() above, which is for mobiles.status)
function reservationBadgeClass($status)
{
    switch ($status) {
        case 'Accepted':  return 'badge-available';
        case 'Pending':   return 'badge-pending';
        case 'Rejected':  return 'badge-rejected';
        case 'Cancelled': return 'badge-sold';
        default:          return 'bg-secondary';
    }
}

// Does this buyer already have an active (Pending or Accepted) reservation
// request on this listing? Prevents duplicate requests.
function getActiveReservation($conn, $mobileId, $buyerId)
{
    $stmt = mysqli_prepare($conn, "SELECT * FROM reservation_requests
                                    WHERE mobile_id = ? AND buyer_id = ? AND status IN ('Pending','Accepted')
                                    ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $mobileId, $buyerId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

// Buyer action: create a new reservation request (assumes caller already
// checked the listing is Approved, the buyer isn't the owner, and there's
// no existing active request).
function createReservationRequest($conn, $mobileId, $buyerId, $sellerId)
{
    $stmt = mysqli_prepare($conn, "INSERT INTO reservation_requests (mobile_id, buyer_id, seller_id, status) VALUES (?, ?, ?, 'Pending')");
    mysqli_stmt_bind_param($stmt, "iii", $mobileId, $buyerId, $sellerId);
    mysqli_stmt_execute($stmt);
    $newId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $newId;
}

// Buyer action: cancel their own still-Pending request
function cancelReservationRequest($conn, $requestId, $buyerId)
{
    $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET status = 'Cancelled'
                                    WHERE id = ? AND buyer_id = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "ii", $requestId, $buyerId);
    mysqli_stmt_execute($stmt);
    $ok = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $ok;
}

// Seller action: accept a reservation request. Marks the mobile Reserved,
// auto-rejects any other pending requests on the same listing, and
// notifies both sides.
function acceptReservationRequest($conn, $requestId, $sellerId)
{
    $stmt = mysqli_prepare($conn, "SELECT * FROM reservation_requests WHERE id = ? AND seller_id = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "ii", $requestId, $sellerId);
    mysqli_stmt_execute($stmt);
    $req = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if (!$req) {
        return false;
    }

    mysqli_query($conn, "UPDATE reservation_requests SET status = 'Accepted' WHERE id = " . (int)$requestId);

    // Any other still-pending requests on this listing are no longer relevant
    $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET status = 'Rejected'
                                    WHERE mobile_id = ? AND id != ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "ii", $req['mobile_id'], $requestId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "UPDATE mobiles SET status = 'Reserved' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $req['mobile_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $req;
}

// Seller action: reject a reservation request (listing stays Approved)
function rejectReservationRequest($conn, $requestId, $sellerId)
{
    $stmt = mysqli_prepare($conn, "SELECT * FROM reservation_requests WHERE id = ? AND seller_id = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "ii", $requestId, $sellerId);
    mysqli_stmt_execute($stmt);
    $req = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if (!$req) {
        return false;
    }

    $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET status = 'Rejected' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $requestId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $req;
}

// Seller action: mark a Reserved listing as Sold
function markMobileSold($conn, $mobileId, $sellerId)
{
    $stmt = mysqli_prepare($conn, "UPDATE mobiles SET status = 'Sold' WHERE id = ? AND user_id = ? AND status = 'Reserved'");
    mysqli_stmt_bind_param($stmt, "ii", $mobileId, $sellerId);
    mysqli_stmt_execute($stmt);
    $ok = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $ok;
}

// CHANGED (new): buyer action - back out of an already-Accepted reservation
// (i.e. after the mobile has become Reserved, possibly after paying the
// deposit). Frees the mobile back up for other buyers. Cannot be used once
// the seller has already marked the mobile Sold - the atomic "WHERE
// status = 'Reserved'" guard below is what enforces that, the same way
// markMobileSold() guards the seller's side.
//
// If a deposit was already paid, it is NOT refunded or marked Refunded -
// it stays Paid, meaning the seller keeps it as a cancellation fee for
// backing out of an already-accepted reservation.
function cancelAcceptedReservation($conn, $requestId, $buyerId)
{
    $stmt = mysqli_prepare($conn, "SELECT * FROM reservation_requests WHERE id = ? AND buyer_id = ? AND status = 'Accepted'");
    mysqli_stmt_bind_param($stmt, "ii", $requestId, $buyerId);
    mysqli_stmt_execute($stmt);
    $req = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if (!$req) {
        return false;
    }

    mysqli_begin_transaction($conn);
    try {
        // Guard: only succeeds if the mobile is still actually Reserved -
        // if the seller already marked it Sold in the meantime, this does
        // nothing and the cancel is rejected below.
        $stmt = mysqli_prepare($conn, "UPDATE mobiles SET status = 'Approved' WHERE id = ? AND status = 'Reserved'");
        mysqli_stmt_bind_param($stmt, "i", $req['mobile_id']);
        mysqli_stmt_execute($stmt);
        $mobileFreed = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if (!$mobileFreed) {
            mysqli_rollback($conn);
            return false;
        }

        $wasPaid = ($req['payment_status'] === 'Paid');

        $stmt = mysqli_prepare($conn, "UPDATE reservation_requests SET status = 'Cancelled' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $requestId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        $req['deposit_was_paid'] = $wasPaid;
        return $req;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return false;
    }
}
?>