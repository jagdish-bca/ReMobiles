<?php
require_once 'includes/auth-check.php';
requireLogin(0);

// Mark everything as read the moment the user opens this page
$stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$notifications = mysqli_stmt_get_result($stmt);

$pageTitle = "Notifications";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <h3 class="mb-4"><i class="bi bi-bell"></i> Notifications</h3>

    <?php if (mysqli_num_rows($notifications) === 0): ?>
        <div class="alert alert-info mb-0">You don't have any notifications yet.</div>
    <?php else: ?>
        <div class="list-group shadow-sm">
            <?php while ($n = mysqli_fetch_assoc($notifications)): ?>
                <?php $href = !empty($n['link']) ? htmlspecialchars($n['link']) : '#'; ?>
                <a href="<?php echo $href; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3">
                    <span><i class="bi bi-dot"></i> <?php echo htmlspecialchars($n['message']); ?></span>
                    <span class="text-muted small text-nowrap"><?php echo date('d M, h:i A', strtotime($n['created_at'])); ?></span>
                </a>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php
mysqli_stmt_close($stmt);
include 'includes/footer.php';
?>
