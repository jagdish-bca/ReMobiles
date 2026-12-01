<?php
require_once 'includes/auth-check.php';
requireLogin(0);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn, "SELECT * FROM mobiles WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$mobile = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$mobile) {
    redirect('404.php');
}

// Only the owner (or admin) can edit
if ($mobile['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    setFlash('danger', 'You are not authorized to edit this listing.');
    redirect('my-listings.php');
}

// CHANGED (security fix): a seller can no longer edit a listing once it's
// Reserved or Sold - that's exactly the window where a bait-and-switch scam
// (swap listing details after a buyer has already committed) would happen.
// Admins can still edit/override at any status.
if (!isAdmin() && in_array($mobile['status'], ['Reserved', 'Sold'], true)) {
    setFlash('danger', 'This listing cannot be edited because it is already ' . strtolower($mobile['status']) . '.');
    redirect('my-listings.php');
}

$errors = [];
$brands = mysqli_query($conn, "SELECT * FROM brands ORDER BY brand_name");
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brandId    = (int)$_POST['brand_id'];
    $categoryId = (int)$_POST['category_id'];
    $title      = trim($_POST['title']);
    $model      = trim($_POST['model']);
    $ram        = trim($_POST['ram']);
    $storage    = trim($_POST['storage']);
    $battery    = trim($_POST['battery_health']);
    $color      = trim($_POST['color']);
    $condition  = trim($_POST['condition']);
    $price      = trim($_POST['price']);
    $description = trim($_POST['description']);

    if (empty($title) || empty($price) || $brandId <= 0 || $categoryId <= 0) {
        $errors[] = "Please fill in all required fields.";
    }
    if (!is_numeric($price) || $price <= 0) {
        $errors[] = "Please enter a valid price.";
    }
    if (!in_array($condition, ['Excellent', 'Good', 'Fair', 'Poor'])) {
        $errors[] = "Please select a valid condition.";
    }

    // CHANGED (security fix): status is admin-only now. A regular seller
    // can never submit their own status value - the server decides it.
    if (isAdmin()) {
        $status = trim($_POST['status'] ?? $mobile['status']);
        if (!in_array($status, ['Pending', 'Approved', 'Reserved', 'Sold', 'Rejected'], true)) {
            $errors[] = "Please select a valid status.";
        }
    } else {
        // Editing an already-approved listing sends it back for re-review,
        // so a seller can't get a phone approved then quietly change the
        // details afterward. Pending/Rejected listings just stay Pending.
        $status = ($mobile['status'] === 'Approved') ? 'Pending' : 'Pending';
    }

    if (empty($errors)) {
        // Only replace image if a new one was uploaded
        if (!empty($_FILES['image']['name'])) {
            $image = uploadMobileImage($_FILES['image'], __DIR__ . '/uploads');
        } else {
            $image = $mobile['image'];
        }

        // Bind types: brand_id(i) category_id(i) title(s) model(s) ram(s) storage(s)
        // battery_health(s) color(s) condition(s) price(d) description(s) image(s) status(s) id(i)
        $stmt = mysqli_prepare($conn, "UPDATE mobiles SET brand_id=?, category_id=?, title=?, model=?, ram=?, storage=?,
                                        battery_health=?, color=?, `condition`=?, price=?, description=?, image=?, status=?
                                        WHERE id=?");
        mysqli_stmt_bind_param(
            $stmt,
            "iisssssssdsssi",
            $brandId, $categoryId, $title, $model, $ram, $storage, $battery, $color, $condition, $price, $description, $image, $status, $id
        );

        if (mysqli_stmt_execute($stmt)) {
            if (!isAdmin() && $mobile['status'] === 'Approved' && $status === 'Pending') {
                setFlash('success', 'Listing updated. Since it was already live, it will be reviewed again before reappearing to buyers.');
            } else {
                setFlash('success', 'Listing updated successfully.');
            }
            redirect('my-listings.php');
        } else {
            $errors[] = "Something went wrong while updating. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}

$pageTitle = "Edit Listing";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="mb-4"><i class="bi bi-pencil"></i> Edit Listing</h3>

            <?php if (!isAdmin() && $mobile['status'] === 'Approved'): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> This listing is currently live. Saving changes will send it back for admin re-approval before it's visible to buyers again.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Listing Title *</label>
                        <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($mobile['title']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Model</label>
                        <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($mobile['model']); ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Brand *</label>
                        <select name="brand_id" class="form-select" required>
                            <?php while ($b = mysqli_fetch_assoc($brands)): ?>
                                <option value="<?php echo $b['id']; ?>" <?php echo $b['id'] == $mobile['brand_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($b['brand_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == $mobile['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['category_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label">RAM</label>
                        <input type="text" name="ram" class="form-control" value="<?php echo htmlspecialchars($mobile['ram']); ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Storage</label>
                        <input type="text" name="storage" class="form-control" value="<?php echo htmlspecialchars($mobile['storage']); ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Battery Health</label>
                        <input type="text" name="battery_health" class="form-control" value="<?php echo htmlspecialchars($mobile['battery_health']); ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Color</label>
                        <input type="text" name="color" class="form-control" value="<?php echo htmlspecialchars($mobile['color']); ?>">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label">Condition *</label>
                        <select name="condition" class="form-select" required>
                            <?php foreach (['Excellent', 'Good', 'Fair', 'Poor'] as $cnd): ?>
                                <option value="<?php echo $cnd; ?>" <?php echo $mobile['condition'] === $cnd ? 'selected' : ''; ?>><?php echo $cnd; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Price (Rs.) *</label>
                        <input type="number" step="0.01" min="1" name="price" class="form-control" required value="<?php echo htmlspecialchars($mobile['price']); ?>">
                    </div>

                    <!-- CHANGED (security fix): status dropdown only shown to admins.
                         Sellers can no longer set their own approval status. -->
                    <?php if (isAdmin()): ?>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Status * <span class="text-muted small">(admin only)</span></label>
                            <select name="status" class="form-select" required>
                                <?php foreach (['Pending', 'Approved', 'Reserved', 'Sold', 'Rejected'] as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo $mobile['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="col-md-3 mb-3">
                        <label class="form-label">Replace Photo</label>
                        <input type="file" name="image" id="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <div class="col-12 mb-3">
                        <p class="small text-muted">Current photo:</p>
                        <img src="uploads/<?php echo htmlspecialchars($mobile['image']); ?>" style="max-height:150px;" class="mb-2" onerror="this.src='assets/images/default.jpg'">
                        <img id="imagePreview" src="#" alt="Preview" class="d-none mb-2" style="max-height:150px;">
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($mobile['description']); ?></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Changes</button>
                <a href="my-listings.php" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>