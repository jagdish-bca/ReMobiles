<?php
require_once '../includes/auth-check.php';
requireAdmin();

// ---- DELETE ----
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = mysqli_prepare($conn, "SELECT image FROM mobiles WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    if ($row && $row['image'] !== 'default.jpg' && file_exists(__DIR__ . '/../uploads/' . $row['image'])) {
        unlink(__DIR__ . '/../uploads/' . $row['image']);
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM mobiles WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    setFlash('success', 'Listing deleted successfully.');
    redirect('mobiles.php');
}

// ---- CHANGE STATUS (Approve / Reject / back to Pending only - moderation actions) ----
// CHANGED (C2C workflow): admin is a moderator only. Reserved/Sold are now
// controlled exclusively by the seller through the reservation workflow, so
// they're removed from the admin's allowed status transitions.
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status = $_GET['status'];
    $validStatuses = ['Pending', 'Approved', 'Rejected'];

    if (in_array($status, $validStatuses, true)) {
        $stmt = mysqli_prepare($conn, "SELECT user_id, title FROM mobiles WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $target = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE mobiles SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $status, $_SESSION['user_id'], $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($target) {
            $notifyMsgs = [
                'Approved' => 'Your listing "' . htmlspecialchars($target['title']) . '" was approved and is now live.',
                'Rejected' => 'Your listing "' . htmlspecialchars($target['title']) . '" was rejected by the admin.',
                'Pending'  => 'Your listing "' . htmlspecialchars($target['title']) . '" was sent back for review.',
            ];
            if (isset($notifyMsgs[$status])) {
                notify($conn, $target['user_id'], $notifyMsgs[$status], 'my-listings.php');
            }
        }

        $labels = [
            'Approved' => 'Listing approved and is now live for buyers.',
            'Rejected' => 'Listing rejected.',
            'Pending'  => 'Listing sent back to pending review.',
        ];
        setFlash('success', $labels[$status] ?? 'Listing status updated.');
    }
    redirect('mobiles.php' . (isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : ''));
}

// ---- Filter ----
$statusFilter = isset($_GET['filter']) ? $_GET['filter'] : '';
$validFilters = ['Pending', 'Approved', 'Reserved', 'Sold', 'Rejected'];

$sql = "SELECT m.*, b.brand_name, c.category_name, u.fullname AS seller
        FROM mobiles m
        JOIN brands b ON m.brand_id = b.id
        JOIN categories c ON m.category_id = c.id
        JOIN users u ON m.user_id = u.id";
if (in_array($statusFilter, $validFilters, true)) {
    $sql .= " WHERE m.status = '" . mysqli_real_escape_string($conn, $statusFilter) . "'";
}
$sql .= " ORDER BY FIELD(m.status, 'Pending', 'Reserved', 'Approved', 'Sold', 'Rejected'), m.created_at DESC";
$mobiles = mysqli_query($conn, $sql);

$pageTitle = "Manage Mobiles";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-lg-10 col-md-9 p-4">
            <?php showFlash(); ?>
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h3 class="mb-0"><i class="bi bi-phone-fill"></i> Manage Mobile Listings</h3>
                <div>
                    <a href="mobiles.php" class="btn btn-sm btn-outline-secondary <?php echo $statusFilter === '' ? 'active' : ''; ?>">All</a>
                    <a href="mobiles.php?filter=Pending" class="btn btn-sm btn-outline-warning <?php echo $statusFilter === 'Pending' ? 'active' : ''; ?>">Pending Review</a>
                    <a href="mobiles.php?filter=Approved" class="btn btn-sm btn-outline-success <?php echo $statusFilter === 'Approved' ? 'active' : ''; ?>">Approved</a>
                    <a href="mobiles.php?filter=Reserved" class="btn btn-sm btn-outline-primary <?php echo $statusFilter === 'Reserved' ? 'active' : ''; ?>">Reserved</a>
                    <a href="mobiles.php?filter=Sold" class="btn btn-sm btn-outline-dark <?php echo $statusFilter === 'Sold' ? 'active' : ''; ?>">Sold</a>
                    <a href="mobiles.php?filter=Rejected" class="btn btn-sm btn-outline-danger <?php echo $statusFilter === 'Rejected' ? 'active' : ''; ?>">Rejected</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover bg-white shadow-sm align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Photo</th><th>Title</th><th>Brand</th><th>Category</th><th>Seller</th>
                            <th>Price</th><th>Status</th><th>Posted</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($mobiles) === 0): ?>
                            <tr><td colspan="9" class="text-center text-muted">No listings found.</td></tr>
                        <?php endif; ?>
                        <?php while ($m = mysqli_fetch_assoc($mobiles)): ?>
                            <tr>
                                <td><img src="../uploads/<?php echo htmlspecialchars($m['image']); ?>" width="50" height="50" style="object-fit:cover;" onerror="this.src='../assets/images/default.jpg'"></td>
                                <td><?php echo htmlspecialchars($m['title']); ?></td>
                                <td><?php echo htmlspecialchars($m['brand_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['seller']); ?></td>
                                <td><?php echo formatPrice($m['price']); ?></td>
                                <td><span class="badge <?php echo statusBadgeClass($m['status']); ?>"><?php echo htmlspecialchars($m['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($m['created_at'])); ?></td>
                                <td>
                                    <?php if ($m['status'] === 'Pending'): ?>
                                        <!-- CHANGED: dedicated Approve/Reject buttons for listings awaiting review -->
                                        <a href="mobiles.php?status=Approved&id=<?php echo $m['id']; ?>&filter=<?php echo urlencode($statusFilter); ?>"
                                           class="btn btn-sm btn-success" title="Approve">
                                            <i class="bi bi-check-lg"></i> Approve
                                        </a>
                                        <a href="mobiles.php?status=Rejected&id=<?php echo $m['id']; ?>&filter=<?php echo urlencode($statusFilter); ?>"
                                           class="btn btn-sm btn-outline-danger" title="Reject"
                                           onclick="return confirmDelete('Reject this listing?')">
                                            <i class="bi bi-x-lg"></i> Reject
                                        </a>
                                    <?php else: ?>
                                        <div class="dropdown d-inline">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Status</button>
                                            <ul class="dropdown-menu">
                                                <?php if ($m['status'] !== 'Approved'): ?>
                                                    <li><a class="dropdown-item" href="mobiles.php?status=Approved&id=<?php echo $m['id']; ?>">Mark Approved</a></li>
                                                <?php endif; ?>
                                                <li><a class="dropdown-item" href="mobiles.php?status=Pending&id=<?php echo $m['id']; ?>">Send back to Pending</a></li>
                                                <li><a class="dropdown-item text-danger" href="mobiles.php?status=Rejected&id=<?php echo $m['id']; ?>">Reject</a></li>
                                            </ul>
                                           
                                    <?php endif; ?>
                                    <a href="../mobile-details.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-eye"></i></a>
                                    <a href="../edit-mobile.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="mobiles.php?delete=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete('Delete this listing?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>