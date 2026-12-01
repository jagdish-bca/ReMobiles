<?php
require_once 'includes/auth-check.php';

// Only customers use this page. Logged-in admins are sent to the admin panel.
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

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
            $errors[] = "Your account has been deactivated. Please contact support.";
        } elseif ($user['role'] === 'admin') {
            // ---- Block admin accounts from the customer login form ----
            $errors[] = "This is an admin account. Please use the <a href='admin/login.php'>Admin Login</a> page instead.";
        } else {
            // ---- Successful customer login ----
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];

            // ---- Remember Me ----
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 days

                $stmt = mysqli_prepare($conn, "UPDATE users SET remember_token = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $token, $user['id']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                setcookie('remember_email', $user['email'], $expiry, '/');
                setcookie('remember_token', $token, $expiry, '/');
            }

            setPopup('Welcome Back!', 'Hello ' . htmlspecialchars($user['fullname']) . ', you\'re now logged in.');

            // CHANGED: return the user to whatever protected page they were
            // trying to reach before being sent to login, instead of always
            // going to the homepage
            if (!empty($_SESSION['redirect_url']) && strpos($_SESSION['redirect_url'], 'http') !== 0) {
                $redirectTo = $_SESSION['redirect_url'];
                unset($_SESSION['redirect_url']);
                redirect($redirectTo);
            }
            redirect('index.php');
        }
    }
}

$pageTitle = "Login";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container">
    <div class="card auth-card shadow-sm">
        <div class="card-body p-4">
            <h3 class="text-center mb-4"><i class="bi bi-box-arrow-in-right"></i> Login to ReMobile</h3>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error) echo "<li>" . $error . "</li>"; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                    <label class="form-check-label" for="remember">Remember Me</label>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>

            <p class="text-center mt-3 mb-0">
                <a href="forgot-password.php">Forgot Password?</a>
            </p>
            <p class="text-center mb-0">Don't have an account? <a href="register.php">Register here</a></p>

            <p class="text-center mt-3 mb-0 small">
                <i class="bi bi-shield-lock"></i> Are you an administrator? <a href="admin/login.php">Login here</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
