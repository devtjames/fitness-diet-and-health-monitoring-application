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

$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false) {
    $editStmt = $pdo->prepare(
        'SELECT id, weight_kg, log_date
         FROM weight_logs
         WHERE id = ? AND user_id = ?'
    );
    $editStmt->execute([$editId, $userId]);
    $editing = $editStmt->fetch();
    if (!$editing) {
        $errors[] = 'The weight record you are trying to edit was not found.';
    }
}

$form = [
    'weight_kg' => ($editing && $editing['weight_kg'] !== null) ? rtrim(rtrim(number_format((float) $editing['weight_kg'], 2), '0'), '.') : '',
    'log_date' => $editing['log_date'] ?? date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $form['weight_kg'] = trim($_POST['weight_kg'] ?? '');
    $form['log_date'] = trim($_POST['log_date'] ?? '');

    $editPostId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($form['weight_kg'] === '' || !is_numeric($form['weight_kg'])) {
        $errors[] = 'Weight must be a number.';
    } elseif ((float) $form['weight_kg'] < 10 || (float) $form['weight_kg'] > 400) {
        $errors[] = 'Weight must be between 10 kg and 400 kg.';
    }

    if ($form['log_date'] === '' || DateTime::createFromFormat('Y-m-d', $form['log_date']) === false) {
        $errors[] = 'Please enter a valid date.';
    }

    if (empty($errors)) {
        $weight = round((float) $form['weight_kg'], 2);
        $logDate = $form['log_date'];

        if ($editPostId !== null && $editPostId !== false) {
            $stmt = $pdo->prepare(
                'UPDATE weight_logs
                 SET weight_kg = ?, log_date = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$weight, $logDate, $editPostId, $userId]);
            $success = 'Weight record updated successfully.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO weight_logs (user_id, weight_kg, log_date)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $weight, $logDate]);
            $success = 'Weight record added successfully.';
        }

        $form = [
            'weight_kg' => '',
            'log_date' => $logDate,
        ];
        $editing = null;
    }
}

if (isset($_POST['delete_id']) && empty($errors)) {
    $deleteId = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId !== null && $deleteId !== false) {
        $stmt = $pdo->prepare('DELETE FROM weight_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$deleteId, $userId]);
        $success = 'Weight record deleted successfully.';
    }
}

$historyStmt = $pdo->prepare(
    'SELECT id, weight_kg, log_date
     FROM weight_logs
     WHERE user_id = ?
     ORDER BY log_date ASC, id ASC'
);
$historyStmt->execute([$userId]);
$history = $historyStmt->fetchAll();

$chartLabels = [];
$chartWeights = [];
foreach ($history as $row) {
    $chartLabels[] = $row['log_date'];
    $chartWeights[] = (float) $row['weight_kg'];
}

$latestStmt = $pdo->prepare(
    'SELECT weight_kg
     FROM weight_logs
     WHERE user_id = ?
     ORDER BY log_date DESC, id DESC
     LIMIT 1'
);
$latestStmt->execute([$userId]);
$latestWeight = $latestStmt->fetchColumn();
$currentWeight = $latestWeight !== false ? (float) $latestWeight : 0;
?>
<?php
$pageTitle = 'Weight Progress';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Weight Progress</h1>
                <p class="text-muted mb-0">Track your weight history over time.</p>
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
                <div class="card log-card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><?php echo $editing ? 'Edit Weight Record' : 'Add Weight Record'; ?></h2>
                        <form method="post" action="weight_logs.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id" value="<?php echo e($editing['id']); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="weight_kg" class="form-label">Weight (kg)</label>
                                <input type="number" step="0.01" min="10" max="400" name="weight_kg" id="weight_kg" class="form-control" value="<?php echo e($form['weight_kg']); ?>" placeholder="e.g. 70.5" required>
                            </div>

                            <div class="mb-4">
                                <label for="log_date" class="form-label">Date</label>
                                <input type="date" name="log_date" id="log_date" class="form-control" value="<?php echo e($form['log_date']); ?>" required>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $editing ? 'Update Weight Record' : 'Add Weight Record'; ?>
                                </button>
                                <?php if ($editing): ?>
                                    <a href="weight_logs.php" class="btn btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>

                        <hr class="my-4">

                        <div class="text-muted small">Current Weight</div>
                        <div class="fs-4 fw-bold text-dark">
                            <?php echo $currentWeight > 0 ? e(number_format($currentWeight, 1)) . ' kg' : 'N/A'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card log-card mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Weight Progress Chart</h2>
                        <div class="chart-box">
                            <canvas id="weightProgressChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="card log-card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Weight History</h2>
                        <?php if (empty($history)): ?>
                            <div class="alert alert-info mb-0">No weight records found. Add your first record to see your progress.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Weight (kg)</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_reverse($history) as $row): ?>
                                            <tr>
                                                <td><?php echo e($row['log_date']); ?></td>
                                                <td><?php echo e(number_format((float) $row['weight_kg'], 2)); ?> kg</td>
                                                <td class="text-end">
                                                    <a href="weight_logs.php?edit=<?php echo e($row['id']); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="post" action="weight_logs.php" class="d-inline" onsubmit="return confirm('Delete this weight record?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="delete_id" value="<?php echo e($row['id']); ?>">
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const weightLabels = <?php echo json_encode($chartLabels); ?>;
        const weightData = <?php echo json_encode($chartWeights); ?>;

        new Chart(document.getElementById('weightProgressChart'), {
            type: 'line',
            data: {
                labels: weightLabels,
                datasets: [{
                    label: 'Weight (kg)',
                    data: weightData,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false
                    }
                }
            }
        });
    </script>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
