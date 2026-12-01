<?php
require_once 'includes/auth-check.php';

// Remember role before the session is destroyed, so we know where to redirect
$wasAdmin = isLoggedIn() && isAdmin();

// Clear remember_token from database if it exists
if (isLoggedIn()) {
    $stmt = mysqli_prepare($conn, "UPDATE users SET remember_token = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Destroy session
$_SESSION = [];
session_destroy();

// Clear remember-me cookies
setcookie('remember_email', '', time() - 3600, '/');
setcookie('remember_token', '', time() - 3600, '/');

// CHANGED: always redirect to index.php after logout (both admin and customer)
redirect('index.php');
