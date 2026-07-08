<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';

$withProfileStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM users u
     INNER JOIN health_profiles hp ON hp.user_id = u.id'
);
$withProfileStmt->execute();
$usersWithProfile = (int) $withProfileStmt->fetchColumn();

$withoutProfileStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM users u
     LEFT JOIN health_profiles hp ON hp.user_id = u.id
     WHERE hp.id IS NULL'
);
$withoutProfileStmt->execute();
$usersWithoutProfile = (int) $withoutProfileStmt->fetchColumn();

$activeStmt = $pdo->prepare(
    'SELECT u.id, u.full_name, u.email,
        (SELECT COUNT(*) FROM meal_logs m WHERE m.user_id = u.id) AS meals,
        (SELECT COUNT(*) FROM exercise_logs e WHERE e.user_id = u.id) AS exercises,
        (SELECT COUNT(*) FROM water_logs w WHERE w.user_id = u.id) AS waters,
        (SELECT COUNT(*) FROM weight_logs wt WHERE wt.user_id = u.id) AS weights
     FROM users u
     ORDER BY (meals + exercises + waters + weights) DESC, u.full_name ASC
     LIMIT 10'
);
$activeStmt->execute();
$activeUsers = $activeStmt->fetchAll();

$days = 7;
$dayLabels = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dayLabels[$date] = date('D', strtotime($date));
}

$mealCounts = array_fill_keys(array_keys($dayLabels), 0);
$mealStmt = $pdo->prepare(
    'SELECT log_date, COUNT(*) AS total
     FROM meal_logs
     WHERE log_date BETWEEN ? AND ?
     GROUP BY log_date'
);
$mealStmt->execute([date('Y-m-d', strtotime("-" . ($days - 1) . " days")), date('Y-m-d')]);
foreach ($mealStmt->fetchAll() as $row) {
    if (isset($mealCounts[$row['log_date']])) {
        $mealCounts[$row['log_date']] = (int) $row['total'];
    }
}

$exerciseCounts = array_fill_keys(array_keys($dayLabels), 0);
$exerciseStmt = $pdo->prepare(
    'SELECT log_date, COUNT(*) AS total
     FROM exercise_logs
     WHERE log_date BETWEEN ? AND ?
     GROUP BY log_date'
);
$exerciseStmt->execute([date('Y-m-d', strtotime("-" . ($days - 1) . " days")), date('Y-m-d')]);
foreach ($exerciseStmt->fetchAll() as $row) {
    if (isset($exerciseCounts[$row['log_date']])) {
        $exerciseCounts[$row['log_date']] = (int) $row['total'];
    }
}

$weightStmt = $pdo->prepare('SELECT COUNT(*) FROM weight_logs');
$weightStmt->execute();
$weightRecords = (int) $weightStmt->fetchColumn();

$reportLabels = array_values($dayLabels);
$reportMeals = array_values($mealCounts);
$reportExercises = array_values($exerciseCounts);
?>
<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Reports</h1>
                <p class="text-muted mb-0">Basic summaries of user activity and tracking.</p>
            </div>
        </div>

        <section class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Users With Profile</div>
                        <div class="stat-value text-success"><?php echo e($usersWithProfile); ?></div>
                        <div class="text-muted small">Completed health profile</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Users Without Profile</div>
                        <div class="stat-value text-warning"><?php echo e($usersWithoutProfile); ?></div>
                        <div class="text-muted small">No health profile yet</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Weight Records</div>
                        <div class="stat-value"><?php echo e($weightRecords); ?></div>
                        <div class="text-muted small">Total weight logs</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Most Active (Top)</div>
                        <div class="stat-value"><?php echo e(count($activeUsers) > 0 ? (int) ($activeUsers[0]['meals'] + $activeUsers[0]['exercises'] + $activeUsers[0]['waters'] + $activeUsers[0]['weights']) : 0); ?></div>
                        <div class="text-muted small">Logs by top user</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3 mb-4">
            <div class="col-12 col-xl-6">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Most Active Users</h2>
                        <?php if (empty($activeUsers)): ?>
                            <div class="alert alert-info mb-0">No user activity recorded yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Meals</th>
                                            <th>Exercises</th>
                                            <th>Water</th>
                                            <th>Weight</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($activeUsers as $user): ?>
                                            <?php $total = (int) ($user['meals'] + $user['exercises'] + $user['waters'] + $user['weights']); ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?php echo e($user['full_name']); ?></div>
                                                    <div class="text-muted small"><?php echo e($user['email']); ?></div>
                                                </td>
                                                <td><?php echo e($user['meals']); ?></td>
                                                <td><?php echo e($user['exercises']); ?></td>
                                                <td><?php echo e($user['waters']); ?></td>
                                                <td><?php echo e($user['weights']); ?></td>
                                                <td><span class="badge text-bg-success"><?php echo e($total); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Daily Activity (last 7 days)</h2>
                        <div class="chart-box">
                            <canvas id="dailyActivityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3">
            <div class="col-12 col-md-6">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Daily Meal Log Count</h2>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th class="text-end">Meals</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportLabels as $i => $label): ?>
                                        <tr>
                                            <td><?php echo e($label); ?></td>
                                            <td class="text-end"><?php echo e($reportMeals[$i]); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Daily Exercise Log Count</h2>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th class="text-end">Exercises</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportLabels as $i => $label): ?>
                                        <tr>
                                            <td><?php echo e($label); ?></td>
                                            <td class="text-end"><?php echo e($reportExercises[$i]); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const reportLabels = <?php echo json_encode($reportLabels); ?>;
        const reportMeals = <?php echo json_encode($reportMeals); ?>;
        const reportExercises = <?php echo json_encode($reportExercises); ?>;

        new Chart(document.getElementById('dailyActivityChart'), {
            type: 'bar',
            data: {
                labels: reportLabels,
                datasets: [
                    {
                        label: 'Meal Logs',
                        data: reportMeals,
                        backgroundColor: '#22c55e'
                    },
                    {
                        label: 'Exercise Logs',
                        data: reportExercises,
                        backgroundColor: '#0ea5e9'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    </script>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
