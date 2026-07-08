<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    $errors[] = 'Invalid or expired form submission. Please try again.';
}

$tipCategories = ['Diet', 'Fitness', 'Water', 'Weight', 'General health'];

$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false) {
    $editStmt = $pdo->prepare('SELECT id, title, content, category FROM health_tips WHERE id = ?');
    $editStmt->execute([$editId]);
    $editing = $editStmt->fetch();
    if (!$editing) {
        $errors[] = 'The health tip you are trying to edit was not found.';
    }
}

$form = [
    'title' => $editing['title'] ?? '',
    'content' => $editing['content'] ?? '',
    'category' => $editing['category'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $form['title'] = trim($_POST['title'] ?? '');
    $form['content'] = trim($_POST['content'] ?? '');
    $form['category'] = trim($_POST['category'] ?? '');
    $editPostId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($form['title'] === '') {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($form['title']) > 150) {
        $errors[] = 'Title must be 150 characters or fewer.';
    }

    if ($form['content'] === '') {
        $errors[] = 'Content is required.';
    } elseif (mb_strlen($form['content']) > 2000) {
        $errors[] = 'Content must be 2000 characters or fewer.';
    }

    if (!in_array($form['category'], $tipCategories, true)) {
        $errors[] = 'Please select a valid category.';
    }

    if (empty($errors)) {
        if ($editPostId !== null && $editPostId !== false) {
            $stmt = $pdo->prepare('UPDATE health_tips SET title = ?, content = ?, category = ? WHERE id = ?');
            $stmt->execute([$form['title'], $form['content'], $form['category'], $editPostId]);
            $success = 'Health tip updated successfully.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO health_tips (title, content, category) VALUES (?, ?, ?)');
            $stmt->execute([$form['title'], $form['content'], $form['category']]);
            $success = 'Health tip added successfully.';
            $form = ['title' => '', 'content' => '', 'category' => ''];
            $editing = null;
        }
    }
}

if (isset($_POST['delete_id']) && empty($errors)) {
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId !== null && $deleteId !== false) {
        $stmt = $pdo->prepare('DELETE FROM health_tips WHERE id = ?');
        $stmt->execute([$deleteId]);
        $success = 'Health tip deleted successfully.';
    }
}

$listStmt = $pdo->prepare('SELECT id, title, content, category, created_at FROM health_tips ORDER BY created_at DESC, id DESC');
$listStmt->execute();
$tips = $listStmt->fetchAll();
?>
<?php
$pageTitle = 'Health Tips';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Health Tips</h1>
                <p class="text-muted mb-0">Manage health tips shown to users.</p>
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
                        <h2 class="h5 mb-3"><?php echo $editing ? 'Edit Health Tip' : 'Add Health Tip'; ?></h2>
                        <form method="post" action="health_tips.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id" value="<?php echo e($editing['id']); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" name="title" id="title" class="form-control" maxlength="150" value="<?php echo e($form['title']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <select name="category" id="category" class="form-select" required>
                                    <option value="">Select category</option>
                                    <?php foreach ($tipCategories as $option): ?>
                                        <option value="<?php echo e($option); ?>" <?php echo $form['category'] === $option ? 'selected' : ''; ?>>
                                            <?php echo e($option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="content" class="form-label">Content</label>
                                <textarea name="content" id="content" class="form-control" rows="5" maxlength="2000"><?php echo e($form['content']); ?></textarea>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $editing ? 'Update Tip' : 'Add Tip'; ?>
                                </button>
                                <?php if ($editing): ?>
                                    <a href="health_tips.php" class="btn btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">All Health Tips</h2>
                        <?php if (empty($tips)): ?>
                            <div class="alert alert-info mb-0">No health tips found. Add one to get started.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Category</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tips as $tip): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?php echo e($tip['title']); ?></div>
                                                    <div class="text-muted small text-truncate" style="max-width: 360px;"><?php echo e($tip['content']); ?></div>
                                                </td>
                                                <td><span class="badge text-bg-success"><?php echo e($tip['category']); ?></span></td>
                                                <td class="text-end">
                                                    <a href="health_tips.php?edit=<?php echo e($tip['id']); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="post" action="health_tips.php" class="d-inline" onsubmit="return confirm('Delete this health tip?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="delete_id" value="<?php echo e($tip['id']); ?>">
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
