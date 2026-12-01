<?php
require_once '../includes/auth-check.php';
requireAdmin();
require_once '../config/payment.php';
require_once '../includes/payment-functions.php';

// ---- Filter ----
// Read-only monitoring only, per the existing admin's moderator-only role:
// there is deliberately no action here to mark a payment successful/failed -
// that must always come from the real gateway verification.
$statusFilter = isset($_GET['filter']) ? $_GET['filter'] : '';
$validFilters = ['Pending', 'Completed', 'Failed', 'Cancelled', 'Refunded'];

$sql = "SELECT p.*, u.fullname AS buyer_name, m.title AS mobile_title
        FROM payment_intents p
        JOIN users u ON p.buyer_id = u.id
        JOIN mobiles m ON p.mobile_id = m.id";
if (in_array($statusFilter, $validFilters, true)) {
    $sql .= " WHERE p.status = '" . mysqli_real_escape_string($conn, $statusFilter) . "'";
}
$sql .= " ORDER BY p.created_at DESC";
$payments = mysqli_query($conn, $sql);

$totalCollected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM payment_intents WHERE status = 'Completed'"))['total'];
$pendingCount   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM payment_intents WHERE status = 'Pending'"))['total'];

$pageTitle = "Manage Payments";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-lg-10 col-md-9 p-4">
            <?php showFlash(); ?>
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h3 class="mb-0"><i class="bi bi-cash-coin"></i> Reservation Deposit Payments</h3>
                <div>
                    <a href="payments.php" class="btn btn-sm btn-outline-secondary <?php echo $statusFilter === '' ? 'active' : ''; ?>">All</a>
                    <a href="payments.php?filter=Pending" class="btn btn-sm btn-outline-warning <?php echo $statusFilter === 'Pending' ? 'active' : ''; ?>">Pending</a>
                    <a href="payments.php?filter=Completed" class="btn btn-sm btn-outline-success <?php echo $statusFilter === 'Completed' ? 'active' : ''; ?>">Completed</a>
                    <a href="payments.php?filter=Failed" class="btn btn-sm btn-outline-danger <?php echo $statusFilter === 'Failed' ? 'active' : ''; ?>">Failed</a>
                    <a href="payments.php?filter=Cancelled" class="btn btn-sm btn-outline-dark <?php echo $statusFilter === 'Cancelled' ? 'active' : ''; ?>">Cancelled</a>
                    <a href="payments.php?filter=Refunded" class="btn btn-sm btn-outline-info <?php echo $statusFilter === 'Refunded' ? 'active' : ''; ?>">Refunded</a>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4 col-sm-6">
                    <div class="card p-3 shadow-sm border-success">
                        <p class="text-muted mb-0">Deposits Collected</p>
                        <h3><?php echo formatPrice($totalCollected); ?></h3>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="card p-3 shadow-sm border-warning">
                        <p class="text-muted mb-0">Awaiting Verification</p>
                        <h3><?php echo (int)$pendingCount; ?></h3>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover bg-white shadow-sm align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th><th>Buyer</th><th>Mobile</th><th>Amount</th>
                            <th>Gateway</th><th>Transaction Ref</th><th>Status</th><th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($payments) === 0): ?>
                            <tr><td colspan="8" class="text-center text-muted">No payments found.</td></tr>
                        <?php endif; ?>
                        <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                            <tr>
                                <td>#<?php echo (int)$p['id']; ?></td>
                                <td><?php echo htmlspecialchars($p['buyer_name']); ?></td>
                                <td><?php echo htmlspecialchars($p['mobile_title']); ?></td>
                                <td><?php echo formatPrice($p['amount']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($p['gateway'])); ?></td>
                                <td class="small"><?php echo $p['transaction_id'] ? htmlspecialchars($p['transaction_id']) : '&mdash;'; ?></td>
                                <td>
                                    <?php
                                    $cls = ['Completed' => 'badge-available', 'Pending' => 'badge-pending', 'Failed' => 'badge-rejected', 'Cancelled' => 'badge-sold', 'Refunded' => 'badge-sold'];
                                    ?>
                                    <span class="badge <?php echo $cls[$p['status']] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($p['status']); ?></span>
                                </td>
                                <td><?php echo date('d M Y, h:i A', strtotime($p['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
