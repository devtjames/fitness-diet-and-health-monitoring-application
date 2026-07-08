# Design and Implementation of a Web-Based Fitness, Diet and Health Monitoring Application

This project is being built module by module using Core PHP, MySQL, PDO, HTML, CSS, JavaScript, and Chart.js.

## Features

- User registration and login with role-based access control
- User health profile with automatic BMI calculation and BMI status
- Daily meal logging with calorie tracking
- Daily exercise logging with calories burned tracking
- Daily water intake tracking with progress indicator
- Weight progress tracking with Chart.js chart
- Personalised recommendations based on BMI status and fitness goal
- User dashboard with summary cards and weekly Chart.js charts
- Admin dashboard with user statistics and activity charts
- Admin user management: view, search, block, activate, and delete users
- Admin food category management
- Admin exercise category management
- Admin health tips management
- Admin reports with most active users and daily activity summaries
- Fully responsive layout for mobile, tablet, and desktop
- CSRF protection on all forms
- PDO prepared statements on all database queries

## Technologies Used

- PHP 8 (Core PHP, no framework)
- MySQL
- PDO
- HTML5
- CSS3
- Bootstrap 5.3
- JavaScript
- Chart.js
- XAMPP (local development)

## Installation

1. Install [XAMPP](https://www.apachefriends.org/) and start Apache and MySQL.
2. Clone or copy the project folder into `C:\xampp\htdocs\fitness-health-app`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create a new database named `fitness_health`.
5. Import `database/fitness_health.sql` into the database.
6. Open `config/database.php` and update the credentials if needed.
7. Visit `http://localhost/fitness-health-app` in your browser.

## Default Admin Login

- Email: `admin@example.com`
- Password: `admin123`

## Database Setup

1. Create or open a MySQL server.
2. Create a database named `fitness_health`.
3. Import `database/fitness_health.sql`.
4. Update `config/database.php` if your MySQL username, password, or database name is different.

## Folder Structure

```
fitness-health-app/
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── food_categories.php
│   ├── exercise_categories.php
│   ├── health_tips.php
│   └── reports.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── user/
│   ├── dashboard.php
│   ├── health_profile.php
│   ├── meal_logs.php
│   ├── exercise_logs.php
│   ├── water_logs.php
│   ├── weight_logs.php
│   ├── recommendations.php
│   └── progress.php
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── sidebar.php
│   ├── sidebar_nav.php
│   ├── navbar.php
│   ├── footer.php
│   └── auth_check.php
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── database/
│   └── fitness_health.sql
├── index.php
└── README.md
```

## Modules Completed

| Module | Description |
|--------|-------------|
| 1 | Database and project setup |
| 2 | Authentication — register, login, logout |
| 3 | User dashboard with summary cards and charts |
| 4 | Health profile with BMI calculation |
| 5 | Diet tracking — meal logs |
| 6 | Exercise tracking — exercise logs |
| 7 | Water intake tracking |
| 8 | Weight progress tracking with chart |
| 9 | Recommendations based on BMI and fitness goal |
| 10 | Admin dashboard with charts |
| 11 | Admin user management |
| 12 | Food category management |
| 13 | Exercise category management |
| 14 | Health tips management |
| 15 | Reports module |
| 16 | Responsive UI design |
| 17 | Security — CSRF, prepared statements, role protection |
| 18 | Final touches and README |
