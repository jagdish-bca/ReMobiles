<?php
require_once 'includes/auth-check.php';

// ---- Read filters from query string ----
$q          = isset($_GET['q']) ? trim($_GET['q']) : '';
$brandId    = isset($_GET['brand']) ? (int)$_GET['brand'] : 0;
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$minPrice   = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$maxPrice   = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
$ram        = isset($_GET['ram']) ? trim($_GET['ram']) : '';
$storage    = isset($_GET['storage']) ? trim($_GET['storage']) : '';
$condition  = isset($_GET['condition']) ? trim($_GET['condition']) : '';

// ---- Build dynamic query safely using prepared statements ----
$sql = "SELECT m.*, b.brand_name, c.category_name FROM mobiles m
        JOIN brands b ON m.brand_id = b.id
        JOIN categories c ON m.category_id = c.id
        WHERE m.status IN ('Approved', 'Reserved')";
$params = [];
$types = '';

if ($q !== '') {
    $sql .= " AND (m.title LIKE ? OR m.model LIKE ? OR b.brand_name LIKE ?)";
    $like = "%$q%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}
if ($brandId > 0) {
    $sql .= " AND m.brand_id = ?";
    $params[] = $brandId;
    $types .= 'i';
}
if ($categoryId > 0) {
    $sql .= " AND m.category_id = ?";
    $params[] = $categoryId;
    $types .= 'i';
}
if ($minPrice !== null) {
    $sql .= " AND m.price >= ?";
    $params[] = $minPrice;
    $types .= 'd';
}
if ($maxPrice !== null) {
    $sql .= " AND m.price <= ?";
    $params[] = $maxPrice;
    $types .= 'd';
}
if ($ram !== '') {
    $sql .= " AND m.ram = ?";
    $params[] = $ram;
    $types .= 's';
}
if ($storage !== '') {
    $sql .= " AND m.storage = ?";
    $params[] = $storage;
    $types .= 's';
}
if ($condition !== '') {
    $sql .= " AND m.`condition` = ?";
    $params[] = $condition;
    $types .= 's';
}

$sql .= " ORDER BY m.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$results = mysqli_stmt_get_result($stmt);

// Data for filter dropdowns
$brands = mysqli_query($conn, "SELECT * FROM brands ORDER BY brand_name");
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");

$pageTitle = "Browse Mobiles";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container my-5">
    <h3 class="mb-4"><i class="bi bi-search"></i> Browse Mobiles</h3>

    <div class="row">
        <!-- Filters -->
        <div class="col-lg-3 mb-4">
            <div class="card p-3">
                <h6 class="mb-3">Filter Results</h6>
                <form method="GET">
                    <input type="hidden" name="q" value="<?php echo htmlspecialchars($q); ?>">

                    <div class="mb-3">
                        <label class="form-label small">Brand</label>
                        <select name="brand" class="form-select form-select-sm">
                            <option value="0">All Brands</option>
                            <?php while ($b = mysqli_fetch_assoc($brands)): ?>
                                <option value="<?php echo $b['id']; ?>" <?php echo $brandId === (int)$b['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($b['brand_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Category</label>
                        <select name="category" class="form-select form-select-sm">
                            <option value="0">All Categories</option>
                            <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $categoryId === (int)$c['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">Condition</label>
                        <select name="condition" class="form-select form-select-sm">
                            <option value="">Any Condition</option>
                            <?php foreach (['Excellent', 'Good', 'Fair', 'Poor'] as $cnd): ?>
                                <option value="<?php echo $cnd; ?>" <?php echo $condition === $cnd ? 'selected' : ''; ?>><?php echo $cnd; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label small">Min Price</label>
                            <input type="number" name="min_price" class="form-control form-control-sm" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Max Price</label>
                            <input type="number" name="max_price" class="form-control form-control-sm" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small">RAM</label>
                        <input type="text" name="ram" class="form-control form-control-sm" placeholder="e.g. 8GB" value="<?php echo htmlspecialchars($ram); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Storage</label>
                        <input type="text" name="storage" class="form-control form-control-sm" placeholder="e.g. 128GB" value="<?php echo htmlspecialchars($storage); ?>">
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filters</button>
                    <a href="search.php" class="btn btn-outline-secondary btn-sm w-100 mt-2">Clear Filters</a>
                </form>
            </div>
        </div>

        <!-- Results -->
        <div class="col-lg-9">
            <p class="text-muted"><?php echo mysqli_num_rows($results); ?> mobile(s) found<?php echo $q !== '' ? ' for "' . htmlspecialchars($q) . '"' : ''; ?></p>
            <div class="row g-4">
                <?php if (mysqli_num_rows($results) === 0): ?>
                    <div class="col-12">
                        <div class="alert alert-warning">No mobiles matched your search. Try adjusting your filters.</div>
                    </div>
                <?php endif; ?>
                <?php while ($mobile = mysqli_fetch_assoc($results)): ?>
                    <div class="col-md-4 col-sm-6">
                        <div class="card mobile-card">
                            <div class="card-badge-row">
                                <span></span>
                                <span class="badge <?php echo statusBadgeClass($mobile['status']); ?>"><?php echo htmlspecialchars($mobile['status']); ?></span>
                            </div>
                            <img src="uploads/<?php echo htmlspecialchars($mobile['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($mobile['title']); ?>" onerror="this.src='assets/images/default.jpg'">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($mobile['title']); ?></h6>
                                <p class="text-muted small mb-1">
                                    <?php echo htmlspecialchars($mobile['brand_name']); ?> | <?php echo htmlspecialchars($mobile['category_name']); ?><br>
                                    <?php echo htmlspecialchars($mobile['ram']); ?> / <?php echo htmlspecialchars($mobile['storage']); ?> | <?php echo htmlspecialchars($mobile['condition']); ?>
                                </p>
                                <p class="price-tag"><?php echo formatPrice($mobile['price']); ?></p>
                                <a href="mobile-details.php?id=<?php echo $mobile['id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<?php
mysqli_stmt_close($stmt);
include 'includes/footer.php';
?>