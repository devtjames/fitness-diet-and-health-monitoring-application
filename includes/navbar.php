<?php

$userName = $_SESSION['full_name'] ?? '';
?>
<nav class="topbar navbar navbar-expand-lg bg-white border-bottom">
    <div class="container-fluid px-3 px-lg-4">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas">
                <span aria-hidden="true">&#9776;</span> Menu
            </button>
            <span class="fw-semibold text-success d-lg-none">Fitness Health App</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <?php if ($userName !== ''): ?>
                <span class="text-muted small d-none d-sm-inline"><?php echo e($userName); ?></span>
            <?php endif; ?>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>
