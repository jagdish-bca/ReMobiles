<?php
require_once '../includes/auth-check.php';
requireAdmin();

$errors = [];

// ---- DELETE ----
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id !== (int)$_SESSION['user_id']) { // prevent self-delete
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        setFlash('success', 'User deleted successfully.');
    } else {
        setFlash('danger', 'You cannot delete your own account.');
    }
    redirect('users.php');
}

// ---- TOGGLE STATUS ----
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    if ($id !== (int)$_SESSION['user_id']) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = IF(status='Active','Inactive','Active') WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        setFlash('success', 'User status updated.');
    }
    redirect('users.php');
}

// ---- CREATE / UPDATE ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId   = isset($_POST['user_id']) && $_POST['user_id'] !== '' ? (int)$_POST['user_id'] : 0;
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $role     = trim($_POST['role']);
    $status   = trim($_POST['status']);
    $password = $_POST['password'] ?? '';

    if (empty($fullname) || empty($username) || empty($email)) {
        $errors[] = "Full name, username and email are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }
    if (!in_array($role, ['admin', 'customer'])) {
        $errors[] = "Invalid role.";
    }
    if (!in_array($status, ['Active', 'Inactive'])) {
        $errors[] = "Invalid status.";
    }

    if (empty($errors)) {
        if ($userId > 0) {
            // ---- Update existing user ----
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "UPDATE users SET fullname=?, username=?, email=?, phone=?, role=?, status=?, password=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, "sssssssi", $fullname, $username, $email, $phone, $role, $status, $hashed, $userId);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET fullname=?, username=?, email=?, phone=?, role=?, status=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, "ssssssi", $fullname, $username, $email, $phone, $role, $status, $userId);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            setFlash('success', 'User updated successfully.');
        } else {
            // ---- Create new user ----
            if (empty($password)) {
                $errors[] = "Password is required for new users.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "INSERT INTO users (fullname, username, email, phone, password, role, status) VALUES (?,?,?,?,?,?,?)");
                mysqli_stmt_bind_param($stmt, "sssssss", $fullname, $username, $email, $phone, $hashed, $role, $status);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                setFlash('success', 'User created successfully.');
            }
        }
        if (empty($errors)) {
            redirect('users.php');
        }
    }
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC");

$pageTitle = "Manage Users";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-lg-10 col-md-9 p-4">
            <?php showFlash(); ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="bi bi-people"></i> Manage Users</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openCreateUser()">
                    <i class="bi bi-plus-circle"></i> Add User
                </button>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul></div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover bg-white shadow-sm">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th><th>Full Name</th><th>Username</th><th>Email</th><th>Phone</th>
                            <th>Role</th><th>Status</th><th>Joined</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td><?php echo $u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['fullname']); ?></td>
                                <td><?php echo htmlspecialchars($u['username']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo htmlspecialchars($u['phone']); ?></td>
                                <td><span class="badge bg-<?php echo $u['role'] === 'admin' ? 'dark' : 'primary'; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                                <td>
                                    <a href="users.php?toggle=<?php echo $u['id']; ?>" class="badge <?php echo $u['status'] === 'Active' ? 'bg-success' : 'bg-secondary'; ?> text-decoration-none">
                                        <?php echo $u['status']; ?>
                                    </a>
                                </td>
                                <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary"
                                        onclick='openEditUser(<?php echo json_encode($u); ?>)'
                                        data-bs-toggle="modal" data-bs-target="#userModal">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <a href="users.php?delete=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete('Delete this user?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- User Modal (Add / Edit) -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalTitle">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="user_id">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="fullname" id="fullname" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" id="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-muted small">(leave blank to keep unchanged)</span></label>
                        <input type="password" name="password" id="password" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" id="role" class="form-select">
                            <option value="customer">Customer</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCreateUser() {
    document.getElementById('userModalTitle').innerText = 'Add User';
    document.getElementById('user_id').value = '';
    document.getElementById('fullname').value = '';
    document.getElementById('username').value = '';
    document.getElementById('email').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('password').value = '';
    document.getElementById('role').value = 'customer';
    document.getElementById('status').value = 'Active';
}
function openEditUser(u) {
    document.getElementById('userModalTitle').innerText = 'Edit User';
    document.getElementById('user_id').value = u.id;
    document.getElementById('fullname').value = u.fullname;
    document.getElementById('username').value = u.username;
    document.getElementById('email').value = u.email;
    document.getElementById('phone').value = u.phone;
    document.getElementById('password').value = '';
    document.getElementById('role').value = u.role;
    document.getElementById('status').value = u.status;
}
</script>

<?php include '../includes/footer.php'; ?>
