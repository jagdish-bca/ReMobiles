<?php
require_once 'includes/auth-check.php';
requireLogin(0);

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

    // ---- Validation ----
    if (empty($title) || empty($price) || $brandId <= 0 || $categoryId <= 0) {
        $errors[] = "Please fill in all required fields (title, brand, category, price).";
    }
    if (!is_numeric($price) || $price <= 0) {
        $errors[] = "Please enter a valid price.";
    }
    if (!in_array($condition, ['Excellent', 'Good', 'Fair', 'Poor'])) {
        $errors[] = "Please select a valid condition.";
    }
    // CHANGED: photo is now required for a new listing, not optional
    if (empty($_FILES['image']['name'])) {
        $errors[] = "Please upload at least one photo of the device.";
    } else {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $errors[] = "Photo must be a JPG, PNG, or WEBP image.";
        }
    }

    if (empty($errors)) {
        $image = uploadMobileImage($_FILES['image'] ?? null, __DIR__ . '/uploads');

        // CHANGED: new listings start as 'Pending' and only appear to buyers
        // once an admin approves them (see 'Approved' filter in search.php/index.php)
        $stmt = mysqli_prepare($conn, "INSERT INTO mobiles
            (user_id, brand_id, category_id, title, model, ram, storage, battery_health, color, `condition`, price, description, image, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
        mysqli_stmt_bind_param(
            $stmt,
            "iiisssssssdss",
            $_SESSION['user_id'], $brandId, $categoryId, $title, $model, $ram, $storage, $battery, $color, $condition, $price, $description, $image
        );

        if (mysqli_stmt_execute($stmt)) {
            setFlash('success', 'Your listing has been submitted and is awaiting admin approval. It will appear on the site once approved.');
            redirect('my-listings.php');
        } else {
            $errors[] = "Something went wrong while saving your listing. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}

$pageTitle = "Sell Your Mobile";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="mb-4"><i class="bi bi-plus-circle"></i> List a Mobile for Sale</h3>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Listing Title *</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. iPhone 12 - Excellent Condition" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Model</label>
                        <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($_POST['model'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Brand *</label>
                        <select name="brand_id" class="form-select" required>
                            <option value="">-- Select Brand --</option>
                            <?php while ($b = mysqli_fetch_assoc($brands)): ?>
                                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['brand_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label">RAM</label>
                        <input type="text" name="ram" class="form-control" placeholder="e.g. 8GB">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Storage</label>
                        <input type="text" name="storage" class="form-control" placeholder="e.g. 128GB">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Battery Health</label>
                        <input type="text" name="battery_health" class="form-control" placeholder="e.g. 90%">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Color</label>
                        <input type="text" name="color" class="form-control">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Condition *</label>
                        <select name="condition" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php foreach (['Excellent', 'Good', 'Fair', 'Poor'] as $cnd): ?>
                                <option value="<?php echo $cnd; ?>"><?php echo $cnd; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Price (Rs.) *</label>
                        <input type="number" step="0.01" min="1" name="price" class="form-control" required value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Photo *</label>
                        <input type="file" name="image" id="image" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                    </div>

                    <div class="col-12 mb-3">
                        <img id="imagePreview" src="#" alt="Preview" class="d-none mb-2" style="max-height:150px;">
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Describe the condition, accessories included, reason for selling, etc."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Your listing will be reviewed by an admin before it appears publicly. This usually takes a short while.
                </div>

                <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> Post Listing</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>