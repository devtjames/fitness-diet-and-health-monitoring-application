<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('user');
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('-6 days'));

function fetch_total($pdo, $sql, $params)
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (float) ($stmt->fetchColumn() ?: 0);
}

$profileStmt = $pdo->prepare(
    'SELECT bmi, bmi_status, fitness_goal, weight_kg
     FROM health_profiles
     WHERE user_id = ?
     ORDER BY updated_at DESC, id DESC
     LIMIT 1'
);
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$caloriesToday = fetch_total(
    $pdo,
    'SELECT SUM(calories) FROM meal_logs WHERE user_id = ? AND log_date = ?',
    [$userId, $today]
);

$exerciseToday = fetch_total(
    $pdo,
    'SELECT SUM(calories_burned) FROM exercise_logs WHERE user_id = ? AND log_date = ?',
    [$userId, $today]
);

$waterToday = fetch_total(
    $pdo,
    'SELECT SUM(amount_litres) FROM water_logs WHERE user_id = ? AND log_date = ?',
    [$userId, $today]
);

$weightStmt = $pdo->prepare(
    'SELECT weight_kg
     FROM weight_logs
     WHERE user_id = ?
     ORDER BY log_date DESC, id DESC
     LIMIT 1'
);
$weightStmt->execute([$userId]);
$latestWeight = $weightStmt->fetchColumn();
$currentWeight = $latestWeight !== false ? (float) $latestWeight : ($profile ? (float) $profile['weight_kg'] : 0);

$tipStmt = $pdo->prepare('SELECT title, content, category FROM health_tips ORDER BY created_at DESC, id DESC LIMIT 1');
$tipStmt->execute();
$latestTip = $tipStmt->fetch();

$dateLabels = [];
$calorieData = [];
$exerciseData = [];
$weightData = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dateLabels[$date] = date('D', strtotime($date));
    $calorieData[$date] = 0;
    $exerciseData[$date] = 0;
    $weightData[$date] = null;
}

$weeklyCaloriesStmt = $pdo->prepare(
    'SELECT log_date, SUM(calories) AS total
     FROM meal_logs
     WHERE user_id = ? AND log_date BETWEEN ? AND ?
     GROUP BY log_date'
);
$weeklyCaloriesStmt->execute([$userId, $weekStart, $today]);
foreach ($weeklyCaloriesStmt->fetchAll() as $row) {
    $calorieData[$row['log_date']] = (float) $row['total'];
}

$weeklyExerciseStmt = $pdo->prepare(
    'SELECT log_date, SUM(calories_burned) AS total
     FROM exercise_logs
     WHERE user_id = ? AND log_date BETWEEN ? AND ?
     GROUP BY log_date'
);
$weeklyExerciseStmt->execute([$userId, $weekStart, $today]);
foreach ($weeklyExerciseStmt->fetchAll() as $row) {
    $exerciseData[$row['log_date']] = (float) $row['total'];
}

$weeklyWeightStmt = $pdo->prepare(
    'SELECT log_date, weight_kg
     FROM weight_logs
     WHERE user_id = ? AND log_date BETWEEN ? AND ?
     ORDER BY log_date ASC, id ASC'
);
$weeklyWeightStmt->execute([$userId, $weekStart, $today]);
foreach ($weeklyWeightStmt->fetchAll() as $row) {
    $weightData[$row['log_date']] = (float) $row['weight_kg'];
}

$chartLabels = array_values($dateLabels);
$weeklyCalories = array_values($calorieData);
$weeklyExercise = array_values($exerciseData);
$weeklyWeight = array_values($weightData);
?>
<?php
$pageTitle = 'User Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Dashboard</h1>
                <p class="text-muted mb-0">Your daily health summary and weekly progress.</p>
            </div>
            <div class="text-muted small"><?php echo e(date('l, F j, Y')); ?></div>
        </div>

        <?php if (!$profile): ?>
            <div class="alert alert-warning">
                Please complete your health profile to start tracking your progress.
                <a href="health_profile.php" class="alert-link">Create profile</a>
            </div>
        <?php endif; ?>

        <section class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Current BMI</div>
                        <div class="stat-value"><?php echo $profile ? e(number_format((float) $profile['bmi'], 2)) : 'N/A'; ?></div>
                        <div class="text-muted small"><?php echo $profile ? e($profile['bmi_status']) : 'Profile not completed'; ?></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Calories Consumed Today</div>
                        <div class="stat-value"><?php echo e(number_format($caloriesToday, 0)); ?></div>
                        <div class="text-muted small">kcal from meal logs</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Calories Burned Today</div>
                        <div class="stat-value"><?php echo e(number_format($exerciseToday, 0)); ?></div>
                        <div class="text-muted small">kcal from exercise logs</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Water Intake Today</div>
                        <div class="stat-value"><?php echo e(number_format($waterToday, 2)); ?> L</div>
                        <div class="text-muted small">Daily target: 2.5 L</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Current Weight</div>
                        <div class="stat-value"><?php echo $currentWeight > 0 ? e(number_format($currentWeight, 1)) . ' kg' : 'N/A'; ?></div>
                        <div class="text-muted small">Latest recorded weight</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Fitness Goal</div>
                        <div class="stat-value fs-5"><?php echo $profile ? e($profile['fitness_goal']) : 'N/A'; ?></div>
                        <div class="text-muted small">From health profile</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <div class="stat-label">Latest Health Tip</div>
                        <?php if ($latestTip): ?>
                            <h2 class="h5 mt-2"><?php echo e($latestTip['title']); ?></h2>
                            <p class="mb-2 text-muted"><?php echo e($latestTip['content']); ?></p>
                            <span class="badge text-bg-success"><?php echo e($latestTip['category']); ?></span>
                        <?php else: ?>
                            <h2 class="h5 mt-2">No health tip available</h2>
                            <p class="mb-0 text-muted">Health tips will appear here when the admin adds them.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3">
            <div class="col-12 col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Weekly Calories</h2>
                        <div class="chart-box">
                            <canvas id="weeklyCaloriesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Weekly Exercise</h2>
                        <div class="chart-box">
                            <canvas id="weeklyExerciseChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Weight Progress</h2>
                        <div class="chart-box">
                            <canvas id="weightProgressChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartLabels = <?php echo json_encode($chartLabels); ?>;
        const weeklyCalories = <?php echo json_encode($weeklyCalories); ?>;
        const weeklyExercise = <?php echo json_encode($weeklyExercise); ?>;
        const weeklyWeight = <?php echo json_encode($weeklyWeight); ?>;

        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        };

        new Chart(document.getElementById('weeklyCaloriesChart'), {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Calories',
                    data: weeklyCalories,
                    backgroundColor: '#22c55e'
                }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('weeklyExerciseChart'), {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Calories Burned',
                    data: weeklyExercise,
                    backgroundColor: '#0ea5e9'
                }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('weightProgressChart'), {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Weight',
                    data: weeklyWeight,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    fill: true,
                    tension: 0.35,
                    spanGaps: true
                }]
            },
            options: chartOptions
        });
    </script>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
