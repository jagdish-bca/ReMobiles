<?php
require_once 'includes/auth-check.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $newPassword = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (empty($email) || empty($newPassword) || empty($confirm)) {
        $errors[] = "Please fill in all fields.";
    }
    if (strlen($newPassword) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if ($newPassword !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) === 0) {
            $errors[] = "No account found with that email address.";
            mysqli_stmt_close($stmt);
        } else {
            mysqli_stmt_bind_result($stmt, $userId);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($update, "si", $hashed, $userId);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);

            $success = "Password updated successfully. You can now log in with your new password.";
        }
    }
}

$pageTitle = "Forgot Password";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container">
    <div class="card auth-card shadow-sm">
        <div class="card-body p-4">
            <h3 class="text-center mb-3"><i class="bi bi-key"></i> Reset Password</h3>
            <p class="text-muted small text-center">This is a simplified reset form for demo purposes. Enter your account email and choose a new password.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?> <a href="login.php">Login now</a></div>
            <?php else: ?>
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Registered Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Reset Password</button>
                </form>
            <?php endif; ?>

            <p class="text-center mt-3 mb-0"><a href="login.php">Back to Login</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
