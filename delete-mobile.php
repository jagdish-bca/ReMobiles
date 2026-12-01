<?php
require_once 'includes/auth-check.php';
requireLogin(0);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn, "SELECT * FROM mobiles WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$mobile = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$mobile) {
    setFlash('danger', 'Listing not found.');
    redirect('my-listings.php');
}

// Only the owner (or admin) can delete
if ($mobile['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    setFlash('danger', 'You are not authorized to delete this listing.');
    redirect('my-listings.php');
}

// CHANGED (C2C workflow): a seller can no longer delete a listing once it's
// Reserved or Sold - a buyer has already committed to it. Admins can still
// remove any listing as a moderation action.
if (!isAdmin() && in_array($mobile['status'], ['Reserved', 'Sold'], true)) {
    setFlash('danger', 'This listing cannot be deleted because it is already ' . strtolower($mobile['status']) . '.');
    redirect('my-listings.php');
}

// Delete the image file if it isn't the default one
if ($mobile['image'] !== 'default.jpg' && file_exists(__DIR__ . '/uploads/' . $mobile['image'])) {
    unlink(__DIR__ . '/uploads/' . $mobile['image']);
}

$stmt = mysqli_prepare($conn, "DELETE FROM mobiles WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

setFlash('success', 'Listing deleted successfully.');

// Send admin back to admin mobiles page, customer back to my-listings
if (isAdmin() && strpos($_SERVER['HTTP_REFERER'] ?? '', '/admin/') !== false) {
    redirect('admin/mobiles.php');
}
redirect('my-listings.php');
