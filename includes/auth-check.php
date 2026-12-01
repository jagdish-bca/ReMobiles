<?php
/*
    =====================================================
    ReMobile - Session Bootstrap & Remember-Me Auto Login
    Include this file at the very TOP of every root-level
    page, BEFORE any HTML output:

        require_once 'includes/auth-check.php';

    For pages inside /admin/, include it as:

        require_once '../includes/auth-check.php';
    =====================================================
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// If user is not logged in but a "Remember Me" cookie exists, try auto-login
if (!isLoggedIn() && isset($_COOKIE['remember_email']) && isset($_COOKIE['remember_token'])) {

    $email = $_COOKIE['remember_email'];
    $token = $_COOKIE['remember_token'];

    $sql = "SELECT id, fullname, username, email, role, remember_token, status
            FROM users WHERE email = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        if ($user['status'] === 'Active' && !empty($user['remember_token']) && hash_equals($user['remember_token'], $token)) {
            // Valid token -> log the user in automatically
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];
        }
    }
    mysqli_stmt_close($stmt);
}
?>
