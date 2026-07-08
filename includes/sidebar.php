<?php

$sidebarNavFile = __DIR__ . '/sidebar_nav.php';
?>
<aside class="sidebar d-none d-lg-flex flex-column">
    <div class="sidebar-brand">
        <a href="dashboard.php" class="fw-semibold text-success text-decoration-none">Fitness Health App</a>
    </div>
    <nav class="sidebar-nav mt-3">
        <?php require $sidebarNavFile; ?>
    </nav>
</aside>

<div class="offcanvas offcanvas-start sidebar-offcanvas d-lg-none" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sidebarOffcanvasLabel">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <?php require $sidebarNavFile; ?>
    </div>
</div>
