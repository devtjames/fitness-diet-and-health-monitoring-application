<?php

$pageTitle = $pageTitle ?? 'Fitness Health App';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> | Fitness Health App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fb;
        }

        .app-layout {
            min-height: 100vh;
        }

        .sidebar {
            flex: 0 0 240px;
            width: 240px;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            padding: 1.25rem 1rem;
        }

        .sidebar-brand {
            font-size: 1.1rem;
        }

        .sidebar .nav-link,
        .sidebar-offcanvas .nav-link {
            color: #475569;
            border-radius: 8px;
            padding: 0.6rem 0.85rem;
            margin-bottom: 0.25rem;
        }

        .sidebar .nav-link:hover,
        .sidebar-offcanvas .nav-link:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .sidebar .nav-link.active,
        .sidebar-offcanvas .nav-link.active {
            background: #dcfce7;
            color: #15803d;
            font-weight: 600;
        }

        .main-content {
            min-width: 0;
        }

        .sidebar-offcanvas {
            width: 260px;
        }

        .log-card,
        .dashboard-card,
        .profile-card {
            border: 0;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        .stat-value {
            color: #0f172a;
            font-size: 1.7rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .summary-value {
            color: #0f172a;
            font-size: 1.6rem;
            font-weight: 700;
        }

        .chart-box {
            height: 300px;
        }
    </style>
</head>
<body>
    <div class="app-layout d-flex">
