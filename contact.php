<?php
require_once 'includes/auth-check.php';

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // This is a simple demo contact form (no email server configured in XAMPP by default)
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (!empty($name) && !empty($email) && !empty($message)) {
        $sent = true;
    }
}

$pageTitle = "Contact Us";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <h2 class="mb-4 text-center">Contact Us</h2>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <?php if ($sent): ?>
                <div class="alert alert-success">Thank you for reaching out! We'll get back to you soon.</div>
            <?php endif; ?>
            <div class="card p-4">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Your Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Your Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea name="message" rows="4" class="form-control" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Send Message</button>
                </form>
            </div>

            <div class="text-center mt-4 text-muted">
                <p><i class="bi bi-envelope"></i> support@remobile.com</p>
                <p><i class="bi bi-telephone"></i> +977-1-4000000</p>
                <p><i class="bi bi-geo-alt"></i> Kathmandu, Nepal</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
