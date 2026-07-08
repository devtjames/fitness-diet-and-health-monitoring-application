<?php

$currentPage = basename($_SERVER['PHP_SELF']);
$userRole = $_SESSION['user_role'] ?? 'user';

if ($userRole === 'admin') {
    $navLinks = [
        'dashboard.php' => 'Dashboard',
        'users.php' => 'Users',
        'food_categories.php' => 'Food Categories',
        'exercise_categories.php' => 'Exercise Categories',
        'health_tips.php' => 'Health Tips',
        'reports.php' => 'Reports',
    ];
} else {
    $navLinks = [
        'dashboard.php' => 'Dashboard',
        'meal_logs.php' => 'Meal Logs',
        'exercise_logs.php' => 'Exercise Logs',
        'water_logs.php' => 'Water Intake',
        'weight_logs.php' => 'Weight Progress',
        'recommendations.php' => 'Recommendations',
        'health_profile.php' => 'Health Profile',
    ];
}
?>
<?php foreach ($navLinks as $href => $label): ?>
    <a class="nav-link <?php echo $currentPage === $href ? 'active' : ''; ?>" href="<?php echo e($href); ?>"><?php echo e($label); ?></a>
<?php endforeach; ?>
