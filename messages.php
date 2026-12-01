<?php
require_once 'includes/auth-check.php';
requireLogin(0);

$userId = $_SESSION['user_id'];

// ---- Find every distinct conversation (mobile_id + other person) this user is part of ----
$stmt = mysqli_prepare($conn, "SELECT m.mobile_id,
                                       IF(m.sender_id = ?, m.receiver_id, m.sender_id) AS other_user_id
                                FROM messages m
                                WHERE m.sender_id = ? OR m.receiver_id = ?
                                GROUP BY m.mobile_id, other_user_id
                                ORDER BY MAX(m.created_at) DESC");
mysqli_stmt_bind_param($stmt, "iii", $userId, $userId, $userId);
mysqli_stmt_execute($stmt);
$conversations = mysqli_stmt_get_result($stmt);
$convoList = [];
while ($row = mysqli_fetch_assoc($conversations)) {
    $convoList[] = $row;
}
mysqli_stmt_close($stmt);

// ---- Enrich each conversation with listing info, other user's name, last message, unread count ----
$threads = [];
foreach ($convoList as $c) {
    $mobileId = (int) $c['mobile_id'];
    $otherId  = (int) $c['other_user_id'];

    $stmt = mysqli_prepare($conn, "SELECT title, image FROM mobiles WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $mobileId);
    mysqli_stmt_execute($stmt);
    $mobile = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    if (!$mobile) continue; // listing was deleted

    $stmt = mysqli_prepare($conn, "SELECT fullname FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $otherId);
    mysqli_stmt_execute($stmt);
    $otherUser = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);
    if (!$otherUser) continue; // user was deleted

    $stmt = mysqli_prepare($conn, "SELECT message, sender_id, created_at FROM messages
                                    WHERE mobile_id = ? AND (sender_id = ? OR receiver_id = ?)
                                    ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "iii", $mobileId, $otherId, $otherId);
    mysqli_stmt_execute($stmt);
    $lastMsg = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM messages
                                    WHERE mobile_id = ? AND sender_id = ? AND receiver_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "iii", $mobileId, $otherId, $userId);
    mysqli_stmt_execute($stmt);
    $unread = mysqli_stmt_get_result($stmt)->fetch_assoc()['total'];
    mysqli_stmt_close($stmt);

    $threads[] = [
        'mobile_id'    => $mobileId,
        'mobile_title' => $mobile['title'],
        'mobile_image' => $mobile['image'],
        'other_id'     => $otherId,
        'other_name'   => $otherUser['fullname'],
        'last_message' => $lastMsg['message'] ?? '',
        'last_time'    => $lastMsg['created_at'] ?? null,
        'is_mine'      => $lastMsg && (int) $lastMsg['sender_id'] === $userId,
        'unread'       => (int) $unread,
    ];
}

$pageTitle = "Messages";
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<div class="container my-5">
    <h3 class="mb-4"><i class="bi bi-chat-dots"></i> Messages</h3>

    <?php if (empty($threads)): ?>
        <div class="alert alert-info">You don't have any conversations yet. Message a seller from a listing page to get started.</div>
    <?php else: ?>
        <div class="list-group shadow-sm">
            <?php foreach ($threads as $t): ?>
                <a href="thread.php?mobile_id=<?php echo $t['mobile_id']; ?>&with=<?php echo $t['other_id']; ?>"
                   class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                    <img src="uploads/<?php echo htmlspecialchars($t['mobile_image']); ?>" alt=""
                         style="width:56px;height:56px;object-fit:cover;border-radius:8px;"
                         onerror="this.src='assets/images/default.jpg'">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between">
                            <strong><?php echo htmlspecialchars($t['other_name']); ?></strong>
                            <?php if ($t['last_time']): ?>
                                <span class="text-muted small"><?php echo date('d M, h:i A', strtotime($t['last_time'])); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted small mb-1"><?php echo htmlspecialchars($t['mobile_title']); ?></div>
                        <div class="<?php echo $t['unread'] > 0 ? 'fw-bold' : 'text-muted'; ?> small">
                            <?php echo $t['is_mine'] ? 'You: ' : ''; ?><?php echo htmlspecialchars(mb_strimwidth($t['last_message'], 0, 70, '...')); ?>
                        </div>
                    </div>
                    <?php if ($t['unread'] > 0): ?>
                        <span class="badge badge-available rounded-pill"><?php echo $t['unread']; ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
