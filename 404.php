<?php
require_once 'includes/auth-check.php';
$pageTitle = "Page Not Found";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5 text-center py-5">
    <i class="bi bi-emoji-frown display-1 text-primary"></i>
    <h1 class="mt-3">404</h1>
    <p class="lead">Oops! The page or listing you're looking for doesn't exist.</p>
    <a href="index.php" class="btn btn-primary mt-3"><i class="bi bi-house"></i> Back to Home</a>
</div>

<?php include 'includes/footer.php'; ?>
