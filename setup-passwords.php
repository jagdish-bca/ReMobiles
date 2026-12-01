<?php
/*
    =====================================================
    ReMobile - One-Time Password Setup Script
    -----------------------------------------------------
    MySQL cannot run PHP's password_hash() function, so the
    remobile.sql file inserts placeholder passwords for the
    demo accounts. Run this script ONCE in your browser after
    importing the SQL file to generate real, working hashes:

        http://localhost/ReMobile/setup-passwords.php

    It sets:
        admin@remobile.com   -> Admin@123
        john@example.com     -> Customer@123

    After running once, this file can be safely deleted.
    =====================================================
*/

require_once 'config/database.php';

$accounts = [
    'admin@remobile.com' => 'Admin@123',
    'john@example.com'   => 'Customer@123',
];

$updated = [];

foreach ($accounts as $email => $plainPassword) {
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

    $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "ss", $hash, $email);

    if (mysqli_stmt_execute($stmt)) {
        $updated[] = $email;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>ReMobile - Password Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="col-md-6 mx-auto card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Password Setup Complete</h4>
                <?php if (count($updated) > 0): ?>
                    <p class="text-success">Successfully set passwords for:</p>
                    <ul>
                        <?php foreach ($updated as $email): ?>
                            <li><?php echo htmlspecialchars($email); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <hr>
                    <p><strong>Login Credentials:</strong></p>
                    <p>Admin &rarr; admin@remobile.com / Admin@123</p>
                    <p>Customer &rarr; john@example.com / Customer@123</p>
                    <p class="text-muted small">For security, you can now delete setup-passwords.php from the project folder.</p>
                <?php else: ?>
                    <p class="text-danger">No accounts were updated. Please check your database connection and that remobile.sql was imported correctly.</p>
                <?php endif; ?>
                <a href="login.php" class="btn btn-primary mt-2">Go to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
