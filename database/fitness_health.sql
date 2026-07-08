CREATE DATABASE IF NOT EXISTS fitness_health_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE fitness_health_db;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    status ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    age INT UNSIGNED NOT NULL,
    gender VARCHAR(20) NOT NULL,
    height_cm DECIMAL(5,2) NOT NULL,
    weight_kg DECIMAL(5,2) NOT NULL,
    activity_level VARCHAR(30) NOT NULL,
    fitness_goal VARCHAR(50) NOT NULL,
    bmi DECIMAL(5,2) NOT NULL,
    bmi_status VARCHAR(30) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_health_profiles_user (user_id),
    CONSTRAINT fk_health_profiles_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meal_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    meal_type VARCHAR(30) NOT NULL,
    food_name VARCHAR(150) NOT NULL,
    quantity VARCHAR(100) NOT NULL,
    calories DECIMAL(8,2) NOT NULL,
    log_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_meal_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exercise_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    exercise_name VARCHAR(150) NOT NULL,
    duration_minutes INT UNSIGNED NOT NULL,
    calories_burned DECIMAL(8,2) NOT NULL,
    log_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exercise_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS water_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    amount_litres DECIMAL(5,2) NOT NULL,
    log_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_water_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS weight_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    weight_kg DECIMAL(5,2) NOT NULL,
    log_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_weight_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS food_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exercise_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_tips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recommendations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bmi_status VARCHAR(30) NOT NULL,
    fitness_goal VARCHAR(50) NOT NULL,
    recommendation_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (full_name, email, password, role, status)
VALUES (
    'System Administrator',
    'admin@example.com',
    '$2y$10$GLCmkU7ix6OJJNub/Ws6X.EVRIJiT9./a0iq3IadTVnt4yb6lbGOy',
    'admin',
    'active'
)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    role = VALUES(role),
    status = VALUES(status);

INSERT INTO recommendations (bmi_status, fitness_goal, recommendation_text) VALUES
    ('Underweight', 'Gain weight', 'Increase your daily intake of healthy calories from nuts, whole grains, and healthy fats.'),
    ('Underweight', 'Gain weight', 'Eat protein-rich foods such as eggs, lean meat, beans, and dairy to support muscle growth.'),
    ('Underweight', 'Gain weight', 'Add strength training exercises 3 to 4 times per week to build muscle.'),
    ('Underweight', 'Build muscle', 'Consume enough protein (around 1.6 to 2.0 g per kg of body weight) to support muscle gain.'),
    ('Underweight', 'Build muscle', 'Combine resistance training with a small calorie surplus for steady muscle growth.'),
    ('Underweight', 'Improve general fitness', 'Focus on balanced meals and gradually increase your physical activity.'),
    ('Underweight', 'Maintain weight', 'Keep a balanced diet and eat regular meals to stay at a healthy weight.'),
    ('Underweight', 'Lose weight', 'Aim for nutrient-dense foods and light activity; avoid extreme calorie restriction.'),
    ('Normal', 'Maintain weight', 'Follow a balanced diet with plenty of vegetables, fruits, and whole grains.'),
    ('Normal', 'Maintain weight', 'Exercise regularly with a mix of cardio and strength training for overall health.'),
    ('Normal', 'Maintain weight', 'Track your meals, water, and weight consistently to stay on course.'),
    ('Normal', 'Lose weight', 'Create a small calorie deficit through diet and daily activity.'),
    ('Normal', 'Gain weight', 'Add healthy, calorie-dense foods and strength training to build lean mass.'),
    ('Normal', 'Build muscle', 'Train with progressive overload and eat enough protein to grow muscle.'),
    ('Normal', 'Improve general fitness', 'Stay active most days and keep a varied, balanced diet.'),
    ('Overweight', 'Lose weight', 'Control your calorie intake by choosing smaller portions and whole foods.'),
    ('Overweight', 'Lose weight', 'Exercise regularly with both cardio and strength training to burn calories.'),
    ('Overweight', 'Lose weight', 'Drink enough water and reduce sugary drinks and processed snacks.'),
    ('Overweight', 'Maintain weight', 'Keep a consistent routine of balanced eating and regular movement.'),
    ('Overweight', 'Gain weight', 'Prefer lean protein and nutrient-rich foods rather than high-sugar options.'),
    ('Overweight', 'Build muscle', 'Combine strength training with a moderate calorie intake and plenty of protein.'),
    ('Overweight', 'Improve general fitness', 'Start with daily walking and gradually add structured workouts.'),
    ('Obese', 'Lose weight', 'Set a realistic calorie target and plan meals ahead to avoid overeating.'),
    ('Obese', 'Lose weight', 'Aim for at least 150 minutes of moderate activity each week, such as brisk walking.'),
    ('Obese', 'Lose weight', 'Increase water intake and limit sugary and fried foods.'),
    ('Obese', 'Maintain weight', 'Keep regular meal times and track your progress to prevent weight gain.'),
    ('Obese', 'Build muscle', 'Begin with low-impact strength training and a protein-rich diet.'),
    ('Obese', 'Gain weight', 'Choose nourishing, nutrient-dense foods and consult a professional if needed.'),
    ('Obese', 'Improve general fitness', 'Build habits slowly with daily movement and healthier food choices.');
