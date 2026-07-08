<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    $errors[] = 'Invalid or expired form submission. Please try again.';
}

$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false) {
    $editStmt = $pdo->prepare('SELECT id, category_name, description FROM exercise_categories WHERE id = ?');
    $editStmt->execute([$editId]);
    $editing = $editStmt->fetch();
    if (!$editing) {
        $errors[] = 'The exercise category you are trying to edit was not found.';
    }
}

$form = [
    'category_name' => $editing['category_name'] ?? '',
    'description' => $editing['description'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $form['category_name'] = trim($_POST['category_name'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $editPostId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($form['category_name'] === '') {
        $errors[] = 'Category name is required.';
    } elseif (mb_strlen($form['category_name']) > 100) {
        $errors[] = 'Category name must be 100 characters or fewer.';
    }

    if (mb_strlen($form['description']) > 1000) {
        $errors[] = 'Description must be 1000 characters or fewer.';
    }

    if (empty($errors)) {
        if ($editPostId !== null && $editPostId !== false) {
            $stmt = $pdo->prepare('UPDATE exercise_categories SET category_name = ?, description = ? WHERE id = ?');
            $stmt->execute([$form['category_name'], $form['description'], $editPostId]);
            $success = 'Exercise category updated successfully.';
        } else {
            $dupStmt = $pdo->prepare('SELECT id FROM exercise_categories WHERE category_name = ?');
            $dupStmt->execute([$form['category_name']]);
            if ($dupStmt->fetch()) {
                $errors[] = 'An exercise category with this name already exists.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO exercise_categories (category_name, description) VALUES (?, ?)');
                $stmt->execute([$form['category_name'], $form['description']]);
                $success = 'Exercise category added successfully.';
                $form = ['category_name' => '', 'description' => ''];
                $editing = null;
            }
        }
    }
}

if (isset($_POST['delete_id']) && empty($errors)) {
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId !== null && $deleteId !== false) {
        $stmt = $pdo->prepare('DELETE FROM exercise_categories WHERE id = ?');
        $stmt->execute([$deleteId]);
        $success = 'Exercise category deleted successfully.';
    }
}

$listStmt = $pdo->prepare('SELECT id, category_name, description, created_at FROM exercise_categories ORDER BY category_name ASC');
$listStmt->execute();
$categories = $listStmt->fetchAll();
?>
<?php
$pageTitle = 'Exercise Categories';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Exercise Categories</h1>
                <p class="text-muted mb-0">Manage exercise categories used across the application.</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><?php echo $editing ? 'Edit Exercise Category' : 'Add Exercise Category'; ?></h2>
                        <form method="post" action="exercise_categories.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id" value="<?php echo e($editing['id']); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="category_name" class="form-label">Category name</label>
                                <input type="text" name="category_name" id="category_name" class="form-control" maxlength="100" value="<?php echo e($form['category_name']); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label">Description</label>
                                <textarea name="description" id="description" class="form-control" rows="4" maxlength="1000"><?php echo e($form['description']); ?></textarea>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $editing ? 'Update Category' : 'Add Category'; ?>
                                </button>
                                <?php if ($editing): ?>
                                    <a href="exercise_categories.php" class="btn btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">All Exercise Categories</h2>
                        <?php if (empty($categories)): ?>
                            <div class="alert alert-info mb-0">No exercise categories found. Add one to get started.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $cat): ?>
                                            <tr>
                                                <td><?php echo e($cat['category_name']); ?></td>
                                                <td><?php echo e($cat['description']); ?></td>
                                                <td class="text-end">
                                                    <a href="exercise_categories.php?edit=<?php echo e($cat['id']); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="post" action="exercise_categories.php" class="d-inline" onsubmit="return confirm('Delete this exercise category?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="delete_id" value="<?php echo e($cat['id']); ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
