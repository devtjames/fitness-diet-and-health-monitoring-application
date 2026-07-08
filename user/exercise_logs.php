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

$selectedDate = trim($_GET['date'] ?? '');
if ($selectedDate === '' || DateTime::createFromFormat('Y-m-d', $selectedDate) === false) {
    $selectedDate = date('Y-m-d');
}

$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false) {
    $editStmt = $pdo->prepare(
        'SELECT id, exercise_name, duration_minutes, calories_burned, log_date
         FROM exercise_logs
         WHERE id = ? AND user_id = ?'
    );
    $editStmt->execute([$editId, $userId]);
    $editing = $editStmt->fetch();
    if ($editing) {
        $selectedDate = $editing['log_date'];
    } else {
        $errors[] = 'The exercise log you are trying to edit was not found.';
    }
}

$form = [
    'exercise_name' => $editing['exercise_name'] ?? '',
    'duration_minutes' => ($editing && $editing['duration_minutes'] !== null) ? (string) (int) $editing['duration_minutes'] : '',
    'calories_burned' => ($editing && $editing['calories_burned'] !== null) ? rtrim(rtrim(number_format((float) $editing['calories_burned'], 2), '0'), '.') : '',
    'log_date' => $editing['log_date'] ?? $selectedDate,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $form['exercise_name'] = trim($_POST['exercise_name'] ?? '');
    $form['duration_minutes'] = trim($_POST['duration_minutes'] ?? '');
    $form['calories_burned'] = trim($_POST['calories_burned'] ?? '');
    $form['log_date'] = trim($_POST['log_date'] ?? '');

    $editPostId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($form['exercise_name'] === '') {
        $errors[] = 'Exercise name is required.';
    } elseif (mb_strlen($form['exercise_name']) > 150) {
        $errors[] = 'Exercise name must be 150 characters or fewer.';
    }

    if ($form['duration_minutes'] === '' || !is_numeric($form['duration_minutes'])) {
        $errors[] = 'Duration must be a number.';
    } elseif ((int) $form['duration_minutes'] < 1 || (int) $form['duration_minutes'] > 1440) {
        $errors[] = 'Duration must be between 1 and 1440 minutes.';
    }

    if ($form['calories_burned'] === '' || !is_numeric($form['calories_burned'])) {
        $errors[] = 'Calories burned must be a number.';
    } elseif ((float) $form['calories_burned'] < 0) {
        $errors[] = 'Calories burned cannot be negative.';
    }

    if ($form['log_date'] === '' || DateTime::createFromFormat('Y-m-d', $form['log_date']) === false) {
        $errors[] = 'Please enter a valid date.';
    }

    if (empty($errors)) {
        $exerciseName = $form['exercise_name'];
        $duration = (int) $form['duration_minutes'];
        $caloriesBurned = round((float) $form['calories_burned'], 2);
        $logDate = $form['log_date'];

        if ($editPostId !== null && $editPostId !== false) {
            $stmt = $pdo->prepare(
                'UPDATE exercise_logs
                 SET exercise_name = ?, duration_minutes = ?, calories_burned = ?, log_date = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$exerciseName, $duration, $caloriesBurned, $logDate, $editPostId, $userId]);
            $success = 'Exercise log updated successfully.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO exercise_logs (user_id, exercise_name, duration_minutes, calories_burned, log_date)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $exerciseName, $duration, $caloriesBurned, $logDate]);
            $success = 'Exercise log added successfully.';
        }

        $selectedDate = $logDate;
        $form = [
            'exercise_name' => '',
            'duration_minutes' => '',
            'calories_burned' => '',
            'log_date' => $logDate,
        ];
        $editing = null;
    }
}

if (isset($_POST['delete_id']) && empty($errors)) {
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId !== null && $deleteId !== false) {
        $stmt = $pdo->prepare('DELETE FROM exercise_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$deleteId, $userId]);
        $success = 'Exercise log deleted successfully.';
    }
}

$logsStmt = $pdo->prepare(
    'SELECT id, exercise_name, duration_minutes, calories_burned, log_date
     FROM exercise_logs
     WHERE user_id = ? AND log_date = ?
     ORDER BY id DESC'
);
$logsStmt->execute([$userId, $selectedDate]);
$logs = $logsStmt->fetchAll();

$totalStmt = $pdo->prepare('SELECT SUM(calories_burned) FROM exercise_logs WHERE user_id = ? AND log_date = ?');
$totalStmt->execute([$userId, $selectedDate]);
$totalCalories = (float) ($totalStmt->fetchColumn() ?: 0);
?>
<?php
$pageTitle = 'Exercise Logs';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Exercise Logs</h1>
                <p class="text-muted mb-0">Track your daily workouts and calories burned.</p>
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
                        <h2 class="h5 mb-3"><?php echo $editing ? 'Edit Exercise Log' : 'Add Exercise Log'; ?></h2>
                        <form method="post" action="exercise_logs.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id" value="<?php echo e($editing['id']); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="exercise_name" class="form-label">Exercise name</label>
                                <input type="text" name="exercise_name" id="exercise_name" class="form-control" maxlength="150" value="<?php echo e($form['exercise_name']); ?>" placeholder="e.g. Running" required>
                            </div>

                            <div class="mb-3">
                                <label for="duration_minutes" class="form-label">Duration (minutes)</label>
                                <input type="number" step="1" min="1" max="1440" name="duration_minutes" id="duration_minutes" class="form-control" value="<?php echo e($form['duration_minutes']); ?>" placeholder="e.g. 30" required>
                            </div>

                            <div class="mb-3">
                                <label for="calories_burned" class="form-label">Calories burned (kcal)</label>
                                <input type="number" step="0.01" min="0" name="calories_burned" id="calories_burned" class="form-control" value="<?php echo e($form['calories_burned']); ?>" placeholder="e.g. 250" required>
                            </div>

                            <div class="mb-4">
                                <label for="log_date" class="form-label">Date</label>
                                <input type="date" name="log_date" id="log_date" class="form-control" value="<?php echo e($form['log_date']); ?>" required>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $editing ? 'Update Exercise Log' : 'Add Exercise Log'; ?>
                                </button>
                                <?php if ($editing): ?>
                                    <a href="exercise_logs.php?date=<?php echo e($selectedDate); ?>" class="btn btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <form method="get" action="exercise_logs.php" class="row g-2 align-items-end mb-3">
                            <div class="col-8 col-sm-6">
                                <label for="filter_date" class="form-label mb-1">View exercises for date</label>
                                <input type="date" name="date" id="filter_date" class="form-control" value="<?php echo e($selectedDate); ?>">
                            </div>
                            <div class="col-4 col-sm-6">
                                <button type="submit" class="btn btn-outline-success w-100">View</button>
                            </div>
                        </form>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Exercises on <?php echo e(date('M j, Y', strtotime($selectedDate))); ?></h2>
                            <span class="badge text-bg-success fs-6"><?php echo e(number_format($totalCalories, 0)); ?> kcal</span>
                        </div>

                        <?php if (empty($logs)): ?>
                            <div class="alert alert-info mb-0">No exercise logs found for this date.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Exercise</th>
                                            <th>Duration</th>
                                            <th>Calories</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $log): ?>
                                            <tr>
                                                <td><?php echo e($log['exercise_name']); ?></td>
                                                <td><?php echo e((int) $log['duration_minutes']); ?> min</td>
                                                <td><?php echo e(number_format((float) $log['calories_burned'], 0)); ?> kcal</td>
                                                <td class="text-end">
                                                    <a href="exercise_logs.php?edit=<?php echo e($log['id']); ?>&date=<?php echo e($selectedDate); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="post" action="exercise_logs.php" class="d-inline" onsubmit="return confirm('Delete this exercise log?');">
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
