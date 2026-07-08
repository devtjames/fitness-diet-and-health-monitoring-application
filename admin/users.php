<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';

$adminId = (int) $_SESSION['user_id'];
$errors = [];
$success = '';

$search = trim($_GET['search'] ?? $_POST['search'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid or expired form submission. Please try again.';
    } elseif (!isset($_POST['user_id'], $_POST['action'])) {
        $errors[] = 'Invalid request.';
    } else {
        $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'];

        if ($targetId === null || $targetId === false) {
            $errors[] = 'Invalid user reference.';
        } elseif ($targetId === $adminId) {
            $errors[] = 'You cannot modify or delete your own account.';
        } elseif (!in_array($action, ['block', 'activate', 'delete'], true)) {
            $errors[] = 'Invalid action.';
        } else {
            $checkStmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ?');
            $checkStmt->execute([$targetId]);
            $target = $checkStmt->fetch();

            if (!$target) {
                $errors[] = 'The selected user was not found.';
            } else {
                if ($action === 'block') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
                    $stmt->execute([$targetId]);
                    $success = 'User has been blocked.';
                } elseif ($action === 'activate') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                    $stmt->execute([$targetId]);
                    $success = 'User has been activated.';
                } elseif ($action === 'delete') {
                    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                    $stmt->execute([$targetId]);
                    $success = 'User has been deleted.';
                }
            }
        }
    }
}

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, status, created_at
         FROM users
         WHERE full_name LIKE ? OR email LIKE ?
         ORDER BY full_name ASC'
    );
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, status, created_at
         FROM users
         ORDER BY full_name ASC'
    );
    $stmt->execute();
}
$users = $stmt->fetchAll();
?>
<?php
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Manage Users</h1>
                <p class="text-muted mb-0">View, search, block, activate, and remove user accounts.</p>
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

        <div class="card log-card">
            <div class="card-body p-4">
                <form method="get" action="users.php" class="row g-2 align-items-end mb-3">
                    <div class="col-12 col-md-8 col-lg-6">
                        <label for="search" class="form-label mb-1">Search users</label>
                        <input type="text" name="search" id="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search by name or email">
                    </div>
                    <div class="col-6 col-md-2">
                        <button type="submit" class="btn btn-outline-success w-100">Search</button>
                    </div>
                    <div class="col-6 col-md-2">
                        <a href="users.php" class="btn btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo e($user['full_name']); ?></td>
                                        <td><?php echo e($user['email']); ?></td>
                                        <td>
                                            <span class="badge text-bg-secondary"><?php echo e($user['role']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <span class="badge text-bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-danger">Blocked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo e(date('M j, Y', strtotime($user['created_at']))); ?></td>
                                        <td class="text-end">
                                            <?php if ((int) $user['id'] === $adminId): ?>
                                                <span class="text-muted small">This is you</span>
                                            <?php else: ?>
                                                <?php if ($user['status'] === 'active'): ?>
                                                    <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Block this user?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="action" value="block">
                                                        <input type="hidden" name="user_id" value="<?php echo e($user['id']); ?>">
                                                        <input type="hidden" name="search" value="<?php echo e($search); ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning">Block</button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Activate this user?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="action" value="activate">
                                                        <input type="hidden" name="user_id" value="<?php echo e($user['id']); ?>">
                                                        <input type="hidden" name="search" value="<?php echo e($search); ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Delete this user and all their data?');">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="user_id" value="<?php echo e($user['id']); ?>">
                                                    <input type="hidden" name="search" value="<?php echo e($search); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
