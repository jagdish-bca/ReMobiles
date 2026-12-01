<?php
require_once 'includes/auth-check.php';
requireLogin(0);

$userId   = $_SESSION['user_id'];
$mobileId = isset($_GET['mobile_id']) ? (int) $_GET['mobile_id'] : 0;
$otherId  = isset($_GET['with']) ? (int) $_GET['with'] : 0;

if ($mobileId <= 0 || $otherId <= 0 || $otherId === $userId) {
    redirect('messages.php');
}

// ---- Confirm this conversation actually exists and belongs to this user ----
$stmt = mysqli_prepare($conn, "SELECT id FROM messages
                                WHERE mobile_id = ?
                                  AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
                                LIMIT 1");
mysqli_stmt_bind_param($stmt, "iiiii", $mobileId, $userId, $otherId, $otherId, $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$conversationExists = mysqli_stmt_num_rows($stmt) > 0;
mysqli_stmt_close($stmt);

if (!$conversationExists) {
    setFlash('danger', 'That conversation could not be found.');
    redirect('messages.php');
}

// ---- Fetch the listing and the other person ----
$stmt = mysqli_prepare($conn, "SELECT id, title, image, user_id FROM mobiles WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $mobileId);
mysqli_stmt_execute($stmt);
$mobile = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$mobile) {
    setFlash('danger', 'This listing no longer exists.');
    redirect('messages.php');
}

$stmt = mysqli_prepare($conn, "SELECT id, fullname FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $otherId);
mysqli_stmt_execute($stmt);
$otherUser = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$otherUser) {
    setFlash('danger', 'This user no longer exists.');
    redirect('messages.php');
}

// ---- Handle sending a reply ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = trim($_POST['message'] ?? '');
    if (!empty($text)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO messages (sender_id, receiver_id, mobile_id, message) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiis", $userId, $otherId, $mobileId, $text);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        notify($conn, $otherId, htmlspecialchars($_SESSION['fullname']) . ' sent you a message about "' . htmlspecialchars($mobile['title']) . '"', "thread.php?mobile_id=$mobileId&with=$userId");

        // CHANGED: if the person replying is the seller of THIS listing,
        // permanently unlock their contact info for this buyer - across
        // ALL of the seller's listings, not just this one.
        if ((int) $mobile['user_id'] === $userId) {
            grantContactPermission($conn, $otherId, $userId);
        }
    }
    redirect("thread.php?mobile_id=$mobileId&with=$otherId");
}

// ---- Mark incoming messages in this thread as read ----
$stmt = mysqli_prepare($conn, "UPDATE messages SET is_read = 1
                                WHERE mobile_id = ? AND sender_id = ? AND receiver_id = ? AND is_read = 0");
mysqli_stmt_bind_param($stmt, "iii", $mobileId, $otherId, $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ---- Fetch the full thread ----
$stmt = mysqli_prepare($conn, "SELECT * FROM messages
                                WHERE mobile_id = ?
                                  AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
                                ORDER BY created_at ASC");
mysqli_stmt_bind_param($stmt, "iiiii", $mobileId, $userId, $otherId, $otherId, $userId);
mysqli_stmt_execute($stmt);
$messages = mysqli_stmt_get_result($stmt);

$pageTitle = "Conversation with " . $otherUser['fullname'];
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <a href="messages.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to Messages</a>

    <div class="card shadow-sm mt-3">
        <div class="card-header bg-white d-flex align-items-center gap-3 py-3">
            <img src="uploads/<?php echo htmlspecialchars($mobile['image']); ?>" alt=""
                 style="width:48px;height:48px;object-fit:cover;border-radius:8px;"
                 onerror="this.src='assets/images/default.jpg'">
            <div>
                <div class="fw-bold"><?php echo htmlspecialchars($otherUser['fullname']); ?></div>
                <a href="mobile-details.php?id=<?php echo $mobile['id']; ?>" class="small text-decoration-none">
                    <?php echo htmlspecialchars($mobile['title']); ?>
                </a>
            </div>
        </div>

        <div class="card-body" style="max-height:420px; overflow-y:auto;">
            <?php if (mysqli_num_rows($messages) === 0): ?>
                <p class="text-muted text-center mb-0">No messages yet. Say hello!</p>
            <?php endif; ?>
            <?php while ($msg = mysqli_fetch_assoc($messages)): ?>
                <?php $isMine = (int) $msg['sender_id'] === $userId; ?>
                <div class="d-flex mb-3 <?php echo $isMine ? 'justify-content-end' : 'justify-content-start'; ?>">
                    <div class="p-2 px-3" style="max-width:70%; border-radius: var(--radius); background: <?php echo $isMine ? 'var(--primary)' : 'var(--bg-secondary)'; ?>; color: <?php echo $isMine ? '#fff' : 'var(--text)'; ?>;">
                        <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                        <div class="small mt-1" style="opacity:0.7;"><?php echo date('d M, h:i A', strtotime($msg['created_at'])); ?></div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <div class="card-footer bg-white">
            <form method="POST" class="d-flex gap-2">
                <input type="text" name="message" class="form-control" placeholder="Type a message..." required autocomplete="off">
                <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i></button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
