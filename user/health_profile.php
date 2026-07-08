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

$genderOptions = ['Male', 'Female', 'Other'];
$activityLevels = ['Low', 'Moderate', 'High'];
$fitnessGoals = [
    'Lose weight',
    'Gain weight',
    'Maintain weight',
    'Build muscle',
    'Improve general fitness',
];

function calculate_bmi_status($bmi)
{
    if ($bmi < 18.5) {
        return 'Underweight';
    }

    if ($bmi <= 24.9) {
        return 'Normal';
    }

    if ($bmi <= 29.9) {
        return 'Overweight';
    }

    return 'Obese';
}

$profileStmt = $pdo->prepare(
    'SELECT id, age, gender, height_cm, weight_kg, activity_level, fitness_goal, bmi, bmi_status
     FROM health_profiles
     WHERE user_id = ?
     LIMIT 1'
);
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$form = [
    'age' => $profile['age'] ?? '',
    'gender' => $profile['gender'] ?? '',
    'height_cm' => $profile['height_cm'] ?? '',
    'weight_kg' => $profile['weight_kg'] ?? '',
    'activity_level' => $profile['activity_level'] ?? '',
    'fitness_goal' => $profile['fitness_goal'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $form['age'] = trim($_POST['age'] ?? '');
    $form['gender'] = trim($_POST['gender'] ?? '');
    $form['height_cm'] = trim($_POST['height_cm'] ?? '');
    $form['weight_kg'] = trim($_POST['weight_kg'] ?? '');
    $form['activity_level'] = trim($_POST['activity_level'] ?? '');
    $form['fitness_goal'] = trim($_POST['fitness_goal'] ?? '');

    if ($form['age'] === '' || filter_var($form['age'], FILTER_VALIDATE_INT) === false) {
        $errors[] = 'Age must be a whole number.';
    } elseif ((int) $form['age'] < 1 || (int) $form['age'] > 120) {
        $errors[] = 'Age must be between 1 and 120.';
    }

    if (!in_array($form['gender'], $genderOptions, true)) {
        $errors[] = 'Please select a valid gender.';
    }

    if ($form['height_cm'] === '' || !is_numeric($form['height_cm'])) {
        $errors[] = 'Height must be a number.';
    } elseif ((float) $form['height_cm'] < 50 || (float) $form['height_cm'] > 260) {
        $errors[] = 'Height must be between 50 cm and 260 cm.';
    }

    if ($form['weight_kg'] === '' || !is_numeric($form['weight_kg'])) {
        $errors[] = 'Weight must be a number.';
    } elseif ((float) $form['weight_kg'] < 10 || (float) $form['weight_kg'] > 400) {
        $errors[] = 'Weight must be between 10 kg and 400 kg.';
    }

    if (!in_array($form['activity_level'], $activityLevels, true)) {
        $errors[] = 'Please select a valid activity level.';
    }

    if (!in_array($form['fitness_goal'], $fitnessGoals, true)) {
        $errors[] = 'Please select a valid fitness goal.';
    }

    if (empty($errors)) {
        $age = (int) $form['age'];
        $heightCm = (float) $form['height_cm'];
        $weightKg = (float) $form['weight_kg'];
        $heightMetres = $heightCm / 100;
        $bmi = round($weightKg / ($heightMetres * $heightMetres), 2);
        $bmiStatus = calculate_bmi_status($bmi);

        if ($profile) {
            $stmt = $pdo->prepare(
                'UPDATE health_profiles
                 SET age = ?, gender = ?, height_cm = ?, weight_kg = ?, activity_level = ?,
                     fitness_goal = ?, bmi = ?, bmi_status = ?
                 WHERE user_id = ?'
            );
            $stmt->execute([
                $age,
                $form['gender'],
                $heightCm,
                $weightKg,
                $form['activity_level'],
                $form['fitness_goal'],
                $bmi,
                $bmiStatus,
                $userId,
            ]);
            $success = 'Health profile updated successfully.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO health_profiles
                    (user_id, age, gender, height_cm, weight_kg, activity_level, fitness_goal, bmi, bmi_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $age,
                $form['gender'],
                $heightCm,
                $weightKg,
                $form['activity_level'],
                $form['fitness_goal'],
                $bmi,
                $bmiStatus,
            ]);
            $success = 'Health profile created successfully.';
        }

        $profile = [
            'age' => $age,
            'gender' => $form['gender'],
            'height_cm' => $heightCm,
            'weight_kg' => $weightKg,
            'activity_level' => $form['activity_level'],
            'fitness_goal' => $form['fitness_goal'],
            'bmi' => $bmi,
            'bmi_status' => $bmiStatus,
        ];

        $form['age'] = $age;
        $form['height_cm'] = $heightCm;
        $form['weight_kg'] = $weightKg;
    }
}
?>
<?php
$pageTitle = 'Health Profile';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content d-flex flex-column flex-grow-1">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main class="content px-3 px-lg-4 py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Health Profile</h1>
                <p class="text-muted mb-0">Keep your personal health details current for better tracking.</p>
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
            <div class="col-12 col-lg-8">
                <div class="card profile-card">
                    <div class="card-body p-4">
                        <form method="post" action="health_profile.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="age" class="form-label">Age</label>
                                    <input type="number" name="age" id="age" class="form-control" min="1" max="120" value="<?php echo e($form['age']); ?>" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select name="gender" id="gender" class="form-select" required>
                                        <option value="">Select gender</option>
                                        <?php foreach ($genderOptions as $option): ?>
                                            <option value="<?php echo e($option); ?>" <?php echo $form['gender'] === $option ? 'selected' : ''; ?>>
                                                <?php echo e($option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="height_cm" class="form-label">Height in cm</label>
                                    <input type="number" step="0.01" name="height_cm" id="height_cm" class="form-control" min="50" max="260" value="<?php echo e($form['height_cm']); ?>" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="weight_kg" class="form-label">Weight in kg</label>
                                    <input type="number" step="0.01" name="weight_kg" id="weight_kg" class="form-control" min="10" max="400" value="<?php echo e($form['weight_kg']); ?>" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="activity_level" class="form-label">Activity level</label>
                                    <select name="activity_level" id="activity_level" class="form-select" required>
                                        <option value="">Select activity level</option>
                                        <?php foreach ($activityLevels as $option): ?>
                                            <option value="<?php echo e($option); ?>" <?php echo $form['activity_level'] === $option ? 'selected' : ''; ?>>
                                                <?php echo e($option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="fitness_goal" class="form-label">Fitness goal</label>
                                    <select name="fitness_goal" id="fitness_goal" class="form-select" required>
                                        <option value="">Select fitness goal</option>
                                        <?php foreach ($fitnessGoals as $option): ?>
                                            <option value="<?php echo e($option); ?>" <?php echo $form['fitness_goal'] === $option ? 'selected' : ''; ?>>
                                                <?php echo e($option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                                <button type="submit" class="btn btn-success">
                                    <?php echo $profile ? 'Update Profile' : 'Create Profile'; ?>
                                </button>
                                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card profile-card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">BMI Summary</h2>
                        <?php if ($profile): ?>
                            <div class="text-muted small">Current BMI</div>
                            <div class="summary-value"><?php echo e(number_format((float) $profile['bmi'], 2)); ?></div>
                            <div class="mb-3">
                                <span class="badge text-bg-success"><?php echo e($profile['bmi_status']); ?></span>
                            </div>
                            <p class="text-muted mb-0">
                                BMI is calculated from your weight and height using:
                                weight / (height in metres x height in metres).
                            </p>
                        <?php else: ?>
                            <p class="text-muted mb-0">Your BMI summary will appear after you create your health profile.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
