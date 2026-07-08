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

$dailyTarget = 2.5;

$selectedDate = trim($_GET['date'] ?? '');
if ($selectedDate === '' || DateTime::createFromFormat('Y-m-d', $selectedDate) === false) {
    $selectedDate = date('Y-m-d');
}

$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false) {
    $editStmt = $pdo->prepare(
        'SELECT id, amount_litres, log_date
         FROM water_logs
         WHERE id = ? AND user_id = ?'
    );
    $editStmt->execute([$editId, $userId]);
    $editing = $editStmt->fetch();
    if ($editing) {
        $selectedDate = $editing['log_date'];
    } else {
        $errors[] = 'The water log you are trying to edit was not found.';
    }
}

$form = [
    'amount_litres' => ($editing && $editing['amount_litres'] !== null) ? rtrim(rtrim(number_format((float) $editing['amount_litres'], 2), '0'), '.') : '',
    'log_date' => $editing['log_date'] ?? $selectedDate,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $form['amount_litres'] = trim($_POST['amount_litres'] ?? '');
    $form['log_date'] = trim($_POST['log_date'] ?? '');

    $editPostId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($form['amount_litres'] === '' || !is_numeric($form['amount_litres'])) {
        $errors[] = 'Amount must be a number.';
    } elseif ((float) $form['amount_litres'] <= 0) {
        $errors[] = 'Amount must be greater than zero.';
    } elseif ((float) $form['amount_litres'] > 50) {
        $errors[] = 'Amount cannot exceed 50 litres.';
    }

    if ($form['log_date'] === '' || DateTime::createFromFormat('Y-m-d', $form['log_date']) === false) {
        $errors[] = 'Please enter a valid date.';
    }

    if (empty($errors)) {
        $amount = round((float) $form['amount_litres'], 2);
        $logDate = $form['log_date'];

        if ($editPostId !== null && $editPostId !== false) {
            $stmt = $pdo->prepare(
                'UPDATE water_logs
                 SET amount_litres = ?, log_date = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$amount, $logDate, $editPostId, $userId]);
            $success = 'Water intake updated successfully.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO water_logs (user_id, amount_litres, log_date)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $amount, $logDate]);
            $success = 'Water intake added successfully.';
        }

        $selectedDate = $logDate;
        $form = [
            'amount_litres' => '',
            'log_date' => $logDate,
        ];
        $editing = null;
    }
}

if (isset($_POST['delete_id']) && empty($errors)) {
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId !== null && $deleteId !== false) {
        $stmt = $pdo->prepare('DELETE FROM water_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$deleteId, $userId]);
        $success = 'Water intake deleted successfully.';
    }
}

$logsStmt = $pdo->prepare(
    'SELECT id, amount_litres, log_date
     FROM water_logs
     WHERE user_id = ? AND log_date = ?
     ORDER BY id DESC'
);
$logsStmt->execute([$userId, $selectedDate]);
$logs = $logsStmt->fetchAll();

$totalStmt = $pdo->prepare('SELECT SUM(amount_litres) FROM water_logs WHERE user_id = ? AND log_date = ?');
$totalStmt->execute([$userId, $selectedDate]);
$totalIntake = (float) ($totalStmt->fetchColumn() ?: 0);
$progress = $dailyTarget > 0 ? min(100, round(($totalIntake / $dailyTarget) * 100, 1)) : 0;
$progressRaw = $dailyTarget > 0 ? round(($totalIntake / $dailyTarget) * 100, 1) : 0;
?>
<?php
$pageTitle = 'Water Intake';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Water Intake</h1>
                <p class="text-muted mb-0">Track your daily water consumption.</p>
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
                        <h2 class="h5 mb-3"><?php echo $editing ? 'Edit Water Intake' : 'Add Water Intake'; ?></h2>
                        <form method="post" action="water_logs.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id" value="<?php echo e($editing['id']); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="amount_litres" class="form-label">Amount (litres)</label>
                                <input type="number" step="0.01" min="0.01" max="50" name="amount_litres" id="amount_litres" class="form-control" value="<?php echo e($form['amount_litres']); ?>" placeholder="e.g. 0.5" required>
                            </div>

                            <div class="mb-4">
                                <label for="log_date" class="form-label">Date</label>
                                <input type="date" name="log_date" id="log_date" class="form-control" value="<?php echo e($form['log_date']); ?>" required>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $editing ? 'Update Water Intake' : 'Add Water Intake'; ?>
                                </button>
                                <?php if ($editing): ?>
                                    <a href="water_logs.php?date=<?php echo e($selectedDate); ?>" class="btn btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card log-card">
                    <div class="card-body p-4">
                        <form method="get" action="water_logs.php" class="row g-2 align-items-end mb-3">
                            <div class="col-8 col-sm-6">
                                <label for="filter_date" class="form-label mb-1">View intake for date</label>
                                <input type="date" name="date" id="filter_date" class="form-control" value="<?php echo e($selectedDate); ?>">
                            </div>
                            <div class="col-4 col-sm-6">
                                <button type="submit" class="btn btn-outline-success w-100">View</button>
                            </div>
                        </form>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h5 mb-0">Water on <?php echo e(date('M j, Y', strtotime($selectedDate))); ?></h2>
                            <span class="badge text-bg-info fs-6"><?php echo e(number_format($totalIntake, 2)); ?> L</span>
                        </div>

                        <p class="text-muted small mb-2">Daily water target: <?php echo e(number_format($dailyTarget, 2)); ?> litres</p>

                        <div class="progress mb-1" style="height: 22px;">
                            <div class="progress-bar bg-info" role="progressbar"
                                 style="width: <?php echo e($progress); ?>%;"
                                 aria-valuenow="<?php echo e($progress); ?>"
                                 aria-valuemin="0" aria-valuemax="100">
                                <?php echo e($progressRaw); ?>%
                            </div>
                        </div>
                        <div class="text-muted small mb-3"><?php echo e(number_format($totalIntake, 2)); ?> L of <?php echo e(number_format($dailyTarget, 2)); ?> L target</div>

                        <?php if (empty($logs)): ?>
                            <div class="alert alert-info mb-0">No water intake recorded for this date.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Amount (L)</th>
                                            <th>Date</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $log): ?>
                                            <tr>
                                                <td><?php echo e(number_format((float) $log['amount_litres'], 2)); ?> L</td>
                                                <td><?php echo e($log['log_date']); ?></td>
                                                <td class="text-end">
                                                    <a href="water_logs.php?edit=<?php echo e($log['id']); ?>&date=<?php echo e($selectedDate); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="post" action="water_logs.php" class="d-inline" onsubmit="return confirm('Delete this water log?');">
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
