<?php
require_once 'includes/auth-check.php';
requireLogin(0);

$userId = $_SESSION['user_id'];
$errors = [];

// Fetch current user data
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);

    if (empty($fullname) || empty($username) || empty($email)) {
        $errors[] = "Full name, username and email are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!empty($phone) && !preg_match('/^[0-9]{7,15}$/', $phone)) {
        $errors[] = "Please enter a valid phone number.";
    }

    // Check duplicate email/username (excluding current user)
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ?");
        mysqli_stmt_bind_param($stmt, "ssi", $email, $username, $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "That email or username is already taken by another account.";
        }
        mysqli_stmt_close($stmt);
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET fullname = ?, username = ?, email = ?, phone = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $fullname, $username, $email, $phone, $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['username'] = $username;
        $_SESSION['fullname'] = $fullname;

        setFlash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }

    // Keep edited values on screen if there were errors
    $user['fullname'] = $fullname;
    $user['username'] = $username;
    $user['email'] = $email;
    $user['phone'] = $phone;
}

$pageTitle = "My Profile";
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<div class="container my-5">
    <div class="card auth-card shadow-sm">
        <div class="card-body p-4">
            <h3 class="text-center mb-4"><i class="bi bi-person-circle"></i> My Profile</h3>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="fullname" class="form-control" required value="<?php echo htmlspecialchars($user['fullname']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($user['username']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>" disabled>
                </div>
                <button type="submit" class="btn btn-primary w-100">Save Changes</button>
            </form>

            <p class="text-center mt-3 mb-0"><a href="change-password.php">Change my password</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
