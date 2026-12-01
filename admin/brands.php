<?php
require_once '../includes/auth-check.php';
requireAdmin();

$errors = [];

// ---- DELETE ----
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM brands WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    setFlash('success', 'Brand deleted successfully.');
    redirect('brands.php');
}

// ---- CREATE / UPDATE ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brandId = isset($_POST['brand_id']) && $_POST['brand_id'] !== '' ? (int)$_POST['brand_id'] : 0;
    $brandName = trim($_POST['brand_name']);

    if (empty($brandName)) {
        $errors[] = "Brand name is required.";
    }

    if (empty($errors)) {
        if ($brandId > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE brands SET brand_name = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $brandName, $brandId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            setFlash('success', 'Brand updated successfully.');
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO brands (brand_name) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $brandName);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            setFlash('success', 'Brand added successfully.');
        }
        redirect('brands.php');
    }
}

$brands = mysqli_query($conn, "SELECT b.*, (SELECT COUNT(*) FROM mobiles m WHERE m.brand_id = b.id) AS total_mobiles
                                FROM brands b ORDER BY b.brand_name");

$pageTitle = "Manage Brands";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-lg-10 col-md-9 p-4">
            <?php showFlash(); ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="bi bi-tags"></i> Manage Brands</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#brandModal" onclick="openCreateBrand()">
                    <i class="bi bi-plus-circle"></i> Add Brand
                </button>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul></div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover bg-white shadow-sm">
                    <thead class="table-dark">
                        <tr><th>#</th><th>Brand Name</th><th>Mobiles Listed</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($b = mysqli_fetch_assoc($brands)): ?>
                            <tr>
                                <td><?php echo $b['id']; ?></td>
                                <td><?php echo htmlspecialchars($b['brand_name']); ?></td>
                                <td><?php echo $b['total_mobiles']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick='openEditBrand(<?php echo json_encode($b); ?>)' data-bs-toggle="modal" data-bs-target="#brandModal">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <a href="brands.php?delete=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete('Delete this brand? All related mobiles will also be deleted.')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Brand Modal -->
<div class="modal fade" id="brandModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="brandModalTitle">Add Brand</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="brand_id" id="brand_id">
                    <div class="mb-3">
                        <label class="form-label">Brand Name</label>
                        <input type="text" name="brand_name" id="brand_name" class="form-control" required>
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
function openCreateBrand() {
    document.getElementById('brandModalTitle').innerText = 'Add Brand';
    document.getElementById('brand_id').value = '';
    document.getElementById('brand_name').value = '';
}
function openEditBrand(b) {
    document.getElementById('brandModalTitle').innerText = 'Edit Brand';
    document.getElementById('brand_id').value = b.id;
    document.getElementById('brand_name').value = b.brand_name;
}
</script>

<?php include '../includes/footer.php'; ?>
