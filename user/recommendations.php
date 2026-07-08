<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_role('user');
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];

$profileStmt = $pdo->prepare(
    'SELECT bmi, bmi_status, fitness_goal
     FROM health_profiles
     WHERE user_id = ?
     ORDER BY updated_at DESC, id DESC
     LIMIT 1'
);
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$recommendations = [];

if ($profile) {
    $exactStmt = $pdo->prepare(
        'SELECT recommendation_text
         FROM recommendations
         WHERE bmi_status = ? AND fitness_goal = ?
         ORDER BY id ASC'
    );
    $exactStmt->execute([$profile['bmi_status'], $profile['fitness_goal']]);
    $recommendations = $exactStmt->fetchAll();

    if (empty($recommendations)) {
        $bmiStmt = $pdo->prepare(
            'SELECT recommendation_text
             FROM recommendations
             WHERE bmi_status = ?
             ORDER BY id ASC'
        );
        $bmiStmt->execute([$profile['bmi_status']]);
        $recommendations = $bmiStmt->fetchAll();
    }
}
?>
<?php
$pageTitle = 'Recommendations';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Recommendations</h1>
                <p class="text-muted mb-0">Simple, educational guidance based on your profile.</p>
            </div>
        </div>

        <?php if (!$profile): ?>
            <div class="alert alert-warning">
                Please complete your health profile to see personalised recommendations.
                <a href="health_profile.php" class="alert-link">Create profile</a>
            </div>
        <?php elseif (empty($recommendations)): ?>
            <div class="alert alert-info">
                No specific recommendations are available for your current BMI status
                (<?php echo e($profile['bmi_status']); ?>) and goal
                (<?php echo e($profile['fitness_goal']); ?>) yet. Keep tracking your progress and check back later.
            </div>
        <?php else: ?>
            <div class="alert alert-secondary">
                Based on your BMI status
                <span class="badge text-bg-success"><?php echo e($profile['bmi_status']); ?></span>
                and fitness goal
                <span class="badge text-bg-success"><?php echo e($profile['fitness_goal']); ?></span>.
            </div>

            <div class="row g-3">
                <?php foreach ($recommendations as $rec): ?>
                    <div class="col-12 col-md-6">
                        <div class="card log-card h-100">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="badge text-bg-success rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; flex: 0 0 auto;">&#10003;</span>
                                    <p class="mb-0"><?php echo e($rec['recommendation_text']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
