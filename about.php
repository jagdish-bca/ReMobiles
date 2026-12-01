<?php
require_once 'includes/auth-check.php';
$pageTitle = "About Us";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <div class="row align-items-center g-4">
        <div class="col-md-6">
            <h2>About ReMobile</h2>
            <p class="lead">ReMobile is a simple, student-built marketplace that connects people who want to sell their used mobile phones with buyers looking for a good, affordable deal.</p>
            <p>Our mission is to make buying and selling second-hand phones safe, transparent and easy for everyone. Sellers can list their phones in minutes, and buyers can browse detailed listings with specifications, photos and direct seller contact.</p>
            <p>This project was built as a BCA final year project to demonstrate a complete full-stack web application using HTML5, CSS3, Bootstrap 5, JavaScript, Core PHP and MySQL.</p>
        </div>
        <div class="col-md-6 text-center">
            <i class="bi bi-phone display-1 text-primary"></i>
        </div>
    </div>

    <hr class="my-5">

    <div class="row text-center g-4">
        <div class="col-md-4">
            <i class="bi bi-shield-check fs-1 text-primary"></i>
            <h5 class="mt-2">Safe & Secure</h5>
            <p class="text-muted">Passwords are hashed and every form is validated for your safety.</p>
        </div>
        <div class="col-md-4">
            <i class="bi bi-lightning-charge fs-1 text-primary"></i>
            <h5 class="mt-2">Fast & Simple</h5>
            <p class="text-muted">List a mobile for sale in just a few minutes.</p>
        </div>
        <div class="col-md-4">
            <i class="bi bi-people fs-1 text-primary"></i>
            <h5 class="mt-2">Community Driven</h5>
            <p class="text-muted">Built for students and everyday users to trade easily.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
