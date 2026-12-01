<?php
require_once '../includes/auth-check.php';
requireAdmin();

$errors = [];

// ---- DELETE ----
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    setFlash('success', 'Category deleted successfully.');
    redirect('categories.php');
}

// ---- CREATE / UPDATE ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : 0;
    $categoryName = trim($_POST['category_name']);
    $description = trim($_POST['description']);

    if (empty($categoryName)) {
        $errors[] = "Category name is required.";
    }

    if (empty($errors)) {
        if ($categoryId > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE categories SET category_name = ?, description = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $categoryName, $description, $categoryId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            setFlash('success', 'Category updated successfully.');
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name, description) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $categoryName, $description);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            setFlash('success', 'Category added successfully.');
        }
        redirect('categories.php');
    }
}

$categories = mysqli_query($conn, "SELECT c.*, (SELECT COUNT(*) FROM mobiles m WHERE m.category_id = c.id) AS total_mobiles
                                    FROM categories c ORDER BY c.category_name");

$pageTitle = "Manage Categories";
$basePath = '../';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-lg-10 col-md-9 p-4">
            <?php showFlash(); ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="bi bi-grid"></i> Manage Categories</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="openCreateCategory()">
                    <i class="bi bi-plus-circle"></i> Add Category
                </button>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul></div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover bg-white shadow-sm">
                    <thead class="table-dark">
                        <tr><th>#</th><th>Category Name</th><th>Description</th><th>Mobiles Listed</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                            <tr>
                                <td><?php echo $c['id']; ?></td>
                                <td><?php echo htmlspecialchars($c['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['description']); ?></td>
                                <td><?php echo $c['total_mobiles']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick='openEditCategory(<?php echo json_encode($c); ?>)' data-bs-toggle="modal" data-bs-target="#categoryModal">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <a href="categories.php?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete('Delete this category? All related mobiles will also be deleted.')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalTitle">Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="category_id" id="category_id">
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="category_name" id="category_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3"></textarea>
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
function openCreateCategory() {
    document.getElementById('categoryModalTitle').innerText = 'Add Category';
    document.getElementById('category_id').value = '';
    document.getElementById('category_name').value = '';
    document.getElementById('description').value = '';
}
function openEditCategory(c) {
    document.getElementById('categoryModalTitle').innerText = 'Edit Category';
    document.getElementById('category_id').value = c.id;
    document.getElementById('category_name').value = c.category_name;
    document.getElementById('description').value = c.description;
}
</script>

<?php include '../includes/footer.php'; ?>
