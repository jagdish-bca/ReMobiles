<?php
require_once '../includes/auth-check.php';

// If an admin is already logged in, go straight to the dashboard
if (isLoggedIn() && isAdmin()) {
    redirect('dashboard.php');
}

// If a customer is currently logged in, they must log out before accessing admin login
$loggedInAsCustomer = isLoggedIn() && !isAdmin();

$errors = [];

if (!$loggedInAsCustomer && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errors[] = "Please enter both email and password.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id, fullname, username, email, password, role, status FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = "Invalid email or password.";
        } elseif ($user['status'] !== 'Active') {
            $errors[] = "This account has been deactivated.";
        } elseif ($user['role'] !== 'admin') {
            $errors[] = "This account does not have admin access. Please use the <a href='../login.php'>customer login</a> instead.";
        } else {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];

            setPopup('Welcome Back, Admin!', 'Hello ' . htmlspecialchars($user['fullname']) . ', you have successfully logged in.');
            redirect('dashboard.php');
        }
    }
}

$pageTitle = "Admin Login";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container">
    <div class="card auth-card shadow-sm mt-5">
        <div class="card-body p-4">
            <h3 class="text-center mb-1"><i class="bi bi-shield-lock"></i> Admin Login</h3>
            <p class="text-center text-muted small mb-4">Restricted area for ReMobile administrators only.</p>

            <?php if ($loggedInAsCustomer): ?>
                <div class="alert alert-warning">
                    You are currently logged in as a customer (<?php echo htmlspecialchars($_SESSION['username']); ?>).
                    Please <a href="../logout.php">log out</a> first to access the admin login.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error) echo "<li>" . $error . "</li>"; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!$loggedInAsCustomer): ?>
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Admin Email</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-dark w-100"><i class="bi bi-box-arrow-in-right"></i> Login as Admin</button>
                </form>

                
            <?php endif; ?>

            <p class="text-center mt-3 mb-0 small">
                <i class="bi bi-arrow-left"></i> Not an admin? <a href="../login.php">Customer Login</a>
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>