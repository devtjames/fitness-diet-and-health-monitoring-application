<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('user');
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    $errors[] = 'Invalid or expired form submission. Please try again.';
}

$errors = [];
$success = '';

$mealTypes = ['Breakfast', 'Lunch', 'Dinner', 'Snack'];

$selectedDate = trim($_GET['date'] ?? '');
if ($selectedDate === '' || DateTime::createFromFormat('Y-m-d', $selectedDate) === false) {
    $selectedDate = date('Y-m-d');
}

$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false) {
    $editStmt = $pdo->prepare(
        'SELECT id, meal_type, food_name, quantity, calories, log_date
         FROM meal_logs
         WHERE id = ? AND user_id = ?'
    );
    $editStmt->execute([$editId, $userId]);
    $editing = $editStmt->fetch();
    if ($editing) {
        $selectedDate = $editing['log_date'];
    } else {
        $errors[] = 'The meal log you are trying to edit was not found.';
    }
}

$form = [
    'meal_type' => $editing['meal_type'] ?? '',
    'food_name' => $editing['food_name'] ?? '',
    'quantity' => $editing['quantity'] ?? '',
    'calories' => ($editing && $editing['calories'] !== null) ? rtrim(rtrim(number_format((float) $editing['calories'], 2), '0'), '.') : '',
    'log_date' => $editing['log_date'] ?? $selectedDate,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $form['meal_type'] = trim($_POST['meal_type'] ?? '');
    $form['food_name'] = trim($_POST['food_name'] ?? '');
    $form['quantity'] = trim($_POST['quantity'] ?? '');
    $form['calories'] = trim($_POST['calories'] ?? '');
    $form['log_date'] = trim($_POST['log_date'] ?? '');

    $editPostId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!in_array($form['meal_type'], $mealTypes, true)) {
        $errors[] = 'Please select a valid meal type.';
    }

    if ($form['food_name'] === '') {
        $errors[] = 'Food name is required.';
    } elseif (mb_strlen($form['food_name']) > 150) {
        $errors[] = 'Food name must be 150 characters or fewer.';
    }

    if ($form['quantity'] === '') {
        $errors[] = 'Quantity is required.';
    } elseif (mb_strlen($form['quantity']) > 100) {
        $errors[] = 'Quantity must be 100 characters or fewer.';
    }

    if ($form['calories'] === '' || !is_numeric($form['calories'])) {
        $errors[] = 'Calories must be a number.';
    } elseif ((float) $form['calories'] < 0) {
        $errors[] = 'Calories cannot be negative.';
    }

    if ($form['log_date'] === '' || DateTime::createFromFormat('Y-m-d', $form['log_date']) === false) {
        $errors[] = 'Please enter a valid date.';
    }

    if (empty($errors)) {
        $mealType = $form['meal_type'];
        $foodName = $form['food_name'];
        $quantity = $form['quantity'];
        $calories = round((float) $form['calories'], 2);
        $logDate = $form['log_date'];

        if ($editPostId !== null && $editPostId !== false) {
            $stmt = $pdo->prepare(
                'UPDATE meal_logs
                 SET meal_type = ?, food_name = ?, quantity = ?, calories = ?, log_date = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$mealType, $foodName, $quantity, $calories, $logDate, $editPostId, $userId]);
            $success = 'Meal log updated successfully.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO meal_logs (user_id, meal_type, food_name, quantity, calories, log_date)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $mealType, $foodName, $quantity, $calories, $logDate]);
            $success = 'Meal log added successfully.';
        }

        $selectedDate = $logDate;
        $form = [
            'meal_type' => '',
            'food_name' => '',
            'quantity' => '',
            'calories' => '',
            'log_date' => $logDate,
        ];
        $editing = null;
    }
}

if (isset($_POST['delete_id']) && empty($errors)) {
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId !== null && $deleteId !== false) {
        $stmt = $pdo->prepare('DELETE FROM meal_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$deleteId, $userId]);
        $success = 'Meal log deleted successfully.';
    }
}

$logsStmt = $pdo->prepare(
    'SELECT id, meal_type, food_name, quantity, calories, log_date
     FROM meal_logs
     WHERE user_id = ? AND log_date = ?
     ORDER BY id DESC'
);
$logsStmt->execute([$userId, $selectedDate]);
$logs = $logsStmt->fetchAll();

$totalStmt = $pdo->prepare('SELECT SUM(calories) FROM meal_logs WHERE user_id = ? AND log_date = ?');
$totalStmt->execute([$userId, $selectedDate]);
$totalCalories = (float) ($totalStmt->fetchColumn() ?: 0);
?>
<?php
$pageTitle = 'Meal Logs';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Meal Logs</h1>
                <p class="text-muted mb-0">Track your daily meals and calories.</p>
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
            <div class="col-12 col-lg-5">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><?php echo $editing ? 'Edit Meal Log' : 'Add Meal Log'; ?></h2>
                        <form method="post" action="meal_logs.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id" value="<?php echo e($editing['id']); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="meal_type" class="form-label">Meal type</label>
                                <select name="meal_type" id="meal_type" class="form-select" required>
                                    <option value="">Select meal type</option>
                                    <?php foreach ($mealTypes as $option): ?>
                                        <option value="<?php echo e($option); ?>" <?php echo $form['meal_type'] === $option ? 'selected' : ''; ?>>
                                            <?php echo e($option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="food_name" class="form-label">Food name</label>
                                <input type="text" name="food_name" id="food_name" class="form-control" maxlength="150" value="<?php echo e($form['food_name']); ?>" placeholder="e.g. Grilled chicken" required>
                            </div>

                            <div class="mb-3">
                                <label for="quantity" class="form-label">Quantity</label>
                                <input type="text" name="quantity" id="quantity" class="form-control" maxlength="100" value="<?php echo e($form['quantity']); ?>" placeholder="e.g. 200 g" required>
                            </div>

                            <div class="mb-3">
                                <label for="calories" class="form-label">Calories (kcal)</label>
                                <input type="number" step="0.01" min="0" name="calories" id="calories" class="form-control" value="<?php echo e($form['calories']); ?>" placeholder="e.g. 350" required>
                            </div>

                            <div class="mb-4">
                                <label for="log_date" class="form-label">Date</label>
                                <input type="date" name="log_date" id="log_date" class="form-control" value="<?php echo e($form['log_date']); ?>" required>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $editing ? 'Update Meal Log' : 'Add Meal Log'; ?>
                                </button>
                                <?php if ($editing): ?>
                                    <a href="meal_logs.php?date=<?php echo e($selectedDate); ?>" class="btn btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <form method="get" action="meal_logs.php" class="row g-2 align-items-end mb-3">
                            <div class="col-8 col-sm-6">
                                <label for="filter_date" class="form-label mb-1">View meals for date</label>
                                <input type="date" name="date" id="filter_date" class="form-control" value="<?php echo e($selectedDate); ?>">
                            </div>
                            <div class="col-4 col-sm-6">
                                <button type="submit" class="btn btn-outline-success w-100">View</button>
                            </div>
                        </form>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Meals on <?php echo e(date('M j, Y', strtotime($selectedDate))); ?></h2>
                            <span class="badge text-bg-success fs-6"><?php echo e(number_format($totalCalories, 0)); ?> kcal</span>
                        </div>

                        <?php if (empty($logs)): ?>
                            <div class="alert alert-info mb-0">No meal logs found for this date.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Meal</th>
                                            <th>Food</th>
                                            <th>Qty</th>
                                            <th>Calories</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $log): ?>
                                            <tr>
                                                <td><?php echo e($log['meal_type']); ?></td>
                                                <td><?php echo e($log['food_name']); ?></td>
                                                <td><?php echo e($log['quantity']); ?></td>
                                                <td><?php echo e(number_format((float) $log['calories'], 0)); ?> kcal</td>
                                                <td class="text-end">
                                                    <a href="meal_logs.php?edit=<?php echo e($log['id']); ?>&date=<?php echo e($selectedDate); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="post" action="meal_logs.php" class="d-inline" onsubmit="return confirm('Delete this meal log?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="delete_id" value="<?php echo e($log['id']); ?>">
                                                        <input type="hidden" name="date" value="<?php echo e($selectedDate); ?>">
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
