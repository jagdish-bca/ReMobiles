<footer class="bg-dark text-light pt-5 pb-3 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5><i class="bi bi-phone"></i> ReMobile</h5>
                    <p class="text-secondary">Nepal's simple marketplace to buy and sell second-hand mobile phones safely and easily.</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <!-- CHANGED: every href below now uses $basePath so links work
                             no matter how deep the current page is (e.g. /Mobile/login.php) -->
                        <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>index.php" class="text-secondary text-decoration-none">Home</a></li>
                        <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>search.php" class="text-secondary text-decoration-none">Browse Mobiles</a></li>
                        <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>about.php" class="text-secondary text-decoration-none">About Us</a></li>
                        <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>contact.php" class="text-secondary text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-3">
                    <h5>Contact Us</h5>
                    <p class="text-secondary mb-1"><i class="bi bi-envelope"></i> support@remobile.com</p>
                    <p class="text-secondary"><i class="bi bi-telephone"></i> +977-1-4000000</p>
                </div>
            </div>
            <hr class="border-secondary">
            <p class="text-center text-secondary mb-0">&copy; <?php echo date('Y'); ?> ReMobile. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
<script src="<?php echo isset($basePath) ? $basePath : ''; ?>assets/js/script.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/script.js') ?: time(); ?>"></script>    <?php showPopup(); ?>
</body>
</html>