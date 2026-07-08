<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';

function count_query($pdo, $sql)
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

$totalUsers = count_query($pdo, 'SELECT COUNT(*) FROM users');
$totalMealLogs = count_query($pdo, 'SELECT COUNT(*) FROM meal_logs');
$totalExerciseLogs = count_query($pdo, 'SELECT COUNT(*) FROM exercise_logs');
$totalHealthTips = count_query($pdo, 'SELECT COUNT(*) FROM health_tips');
$activeUsers = count_query($pdo, "SELECT COUNT(*) FROM users WHERE status = 'active'");
$blockedUsers = count_query($pdo, "SELECT COUNT(*) FROM users WHERE status = 'blocked'");

$regDays = 14;
$regLabels = [];
$regCounts = [];
for ($i = $regDays - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $regLabels[$date] = date('M j', strtotime($date));
    $regCounts[$date] = 0;
}
$regStmt = $pdo->prepare(
    'SELECT DATE(created_at) AS reg_date, COUNT(*) AS total
     FROM users
     WHERE created_at >= ?
     GROUP BY DATE(created_at)'
);
$regStmt->execute([date('Y-m-d', strtotime("-" . ($regDays - 1) . " days"))]);
foreach ($regStmt->fetchAll() as $row) {
    if (isset($regCounts[$row['reg_date']])) {
        $regCounts[$row['reg_date']] = (int) $row['total'];
    }
}

$actDays = 7;
$actLabels = [];
$mealSeries = [];
$exerciseSeries = [];
for ($i = $actDays - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $actLabels[$date] = date('D', strtotime($date));
    $mealSeries[$date] = 0;
    $exerciseSeries[$date] = 0;
}
$mealStmt = $pdo->prepare(
    'SELECT log_date, COUNT(*) AS total
     FROM meal_logs
     WHERE log_date BETWEEN ? AND ?
     GROUP BY log_date'
);
$mealStmt->execute([date('Y-m-d', strtotime("-" . ($actDays - 1) . " days")), date('Y-m-d')]);
foreach ($mealStmt->fetchAll() as $row) {
    if (isset($mealSeries[$row['log_date']])) {
        $mealSeries[$row['log_date']] = (int) $row['total'];
    }
}
$exerciseStmt = $pdo->prepare(
    'SELECT log_date, COUNT(*) AS total
     FROM exercise_logs
     WHERE log_date BETWEEN ? AND ?
     GROUP BY log_date'
);
$exerciseStmt->execute([date('Y-m-d', strtotime("-" . ($actDays - 1) . " days")), date('Y-m-d')]);
foreach ($exerciseStmt->fetchAll() as $row) {
    if (isset($exerciseSeries[$row['log_date']])) {
        $exerciseSeries[$row['log_date']] = (int) $row['total'];
    }
}

$registrationLabels = array_values($regLabels);
$registrationData = array_values($regCounts);
$activityLabels = array_values($actLabels);
$activityMeals = array_values($mealSeries);
$activityExercises = array_values($exerciseSeries);
?>
<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Admin Dashboard</h1>
                <p class="text-muted mb-0">Summary of users and platform activity.</p>
            </div>
            <div class="text-muted small"><?php echo e(date('l, F j, Y')); ?></div>
        </div>

        <section class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Total Users</div>
                        <div class="stat-value"><?php echo e($totalUsers); ?></div>
                        <div class="text-muted small">Registered accounts</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Active Users</div>
                        <div class="stat-value text-success"><?php echo e($activeUsers); ?></div>
                        <div class="text-muted small">Can login</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Blocked Users</div>
                        <div class="stat-value text-danger"><?php echo e($blockedUsers); ?></div>
                        <div class="text-muted small">Cannot login</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Total Meal Logs</div>
                        <div class="stat-value"><?php echo e($totalMealLogs); ?></div>
                        <div class="text-muted small">All-time entries</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Total Exercise Logs</div>
                        <div class="stat-value"><?php echo e($totalExerciseLogs); ?></div>
                        <div class="text-muted small">All-time entries</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Total Health Tips</div>
                        <div class="stat-value"><?php echo e($totalHealthTips); ?></div>
                        <div class="text-muted small">Published tips</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3">
            <div class="col-12 col-xl-6">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">User Registrations (last 14 days)</h2>
                        <div class="chart-box">
                            <canvas id="registrationChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card log-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Daily Activity (last 7 days)</h2>
                        <div class="chart-box">
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const registrationLabels = <?php echo json_encode($registrationLabels); ?>;
        const registrationData = <?php echo json_encode($registrationData); ?>;

        const activityLabels = <?php echo json_encode($activityLabels); ?>;
        const activityMeals = <?php echo json_encode($activityMeals); ?>;
        const activityExercises = <?php echo json_encode($activityExercises); ?>;

        const baseOptions = {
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
        };

        new Chart(document.getElementById('registrationChart'), {
            type: 'line',
            data: {
                labels: registrationLabels,
                datasets: [{
                    label: 'Registrations',
                    data: registrationData,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34, 197, 94, 0.15)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: baseOptions
        });

        new Chart(document.getElementById('activityChart'), {
            type: 'bar',
            data: {
                labels: activityLabels,
                datasets: [
                    {
                        label: 'Meal Logs',
                        data: activityMeals,
                        backgroundColor: '#22c55e'
                    },
                    {
                        label: 'Exercise Logs',
                        data: activityExercises,
                        backgroundColor: '#0ea5e9'
                    }
                ]
            },
            options: baseOptions
        });
    </script>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
