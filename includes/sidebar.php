<?php

$role = $_SESSION['role'] ?? '';
$base = $basePath ?? '';

$currentPath = str_replace('\\', '/', $_SERVER['PHP_SELF']);

function sidebarActive($path, $currentPath) {
    return strpos($currentPath, $path) !== false ? 'active' : '';
}

?>

<aside class="sidebar">

    <div class="sidebar-brand">

        <div class="logo-icon">
            <i class="bi bi-airplane"></i>
        </div>

        <div>
            <div class="logo-text">AIRVAULT</div>
            <span class="logo-subtitle">AIRLINE SYSTEM</span>
        </div>

    </div>

    <div class="sidebar-menu">

        <div class="menu-title">Main</div>

        <?php if ($role === 'Admin'): ?>

            <a href="<?= $base ?>admin/dashboard.php"
               class="sidebar-link <?= sidebarActive('/admin/dashboard.php', $currentPath) ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                Dashboard
            </a>

        <?php elseif ($role === 'Operations Staff'): ?>

            <a href="<?= $base ?>operations/index.php"
               class="sidebar-link <?= sidebarActive('/operations/index.php', $currentPath) ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                Dashboard
            </a>

        <?php elseif ($role === 'Maintenance Staff'): ?>

            <a href="<?= $base ?>maintenance/index.php"
               class="sidebar-link <?= sidebarActive('/maintenance/index.php', $currentPath) ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                Maintenance Dashboard
            </a>

        <?php endif; ?>


        <?php if (in_array($role, ['Admin', 'Operations Staff', 'Maintenance Staff'], true)): ?>

            <div class="menu-title">Operations</div>

            <a href="<?= $base ?>operations/aircraft/index.php"
               class="sidebar-link <?= sidebarActive('/operations/aircraft/', $currentPath) ?>">
                <i class="bi bi-airplane-engines"></i>
                Aircraft
            </a>

            <a href="<?= $base ?>operations/flights/index.php"
               class="sidebar-link <?= sidebarActive('/operations/flights/', $currentPath) ?>">
                <i class="bi bi-calendar3"></i>
                Flights
            </a>

        <?php endif; ?>


        <?php if (in_array($role, ['Admin', 'Operations Staff'], true)): ?>

            <div class="menu-title">Maintenance</div>

            <a href="<?= $base ?>maintenance/index.php"
               class="sidebar-link <?= sidebarActive('/maintenance/', $currentPath) ?>">
                <i class="bi bi-tools"></i>
                Maintenance
            </a>

        <?php endif; ?>


        <?php if ($role === 'Admin'): ?>

            <div class="menu-title">Administration</div>

            <!-- Users link will be added after creating User Management pages -->

        <?php endif; ?>


        <div class="menu-title">Account</div>

        <a href="<?= $base ?>logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>

    </div>

</aside>