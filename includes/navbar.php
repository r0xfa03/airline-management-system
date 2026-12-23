<?php

$navBase = $basePath ?? '';

$navTitle = $pageTitle ?? 'Dashboard';

$navSubtitle = $pageSubtitle ?? 'Airline Management System';

$navName = $_SESSION['full_name'] ?? 'User';

$navRole = $_SESSION['role'] ?? '';


// Generate initials from the employee name

$nameParts = preg_split('/\s+/', trim($navName));

$initials = '';

foreach (array_slice($nameParts, 0, 2) as $part) {

    $initials .= strtoupper(substr($part, 0, 1));

}


// Display role

$navDisplayRole = $navRole === 'Admin'
    ? 'Administrator'
    : $navRole;
// Get unread notifications count

$unreadCount = 0;

if (isset($conn) && isset($_SESSION['user_id'])) {

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE user_id = ?
        AND is_read = 0
    ");

    $stmt->execute([$_SESSION['user_id']]);

    $unreadCount = (int) $stmt->fetchColumn();
}



// Get CSRF token

$navCsrfToken = csrf_token();

?>

<nav class="top-navbar">

    <div>

        <h1 class="page-title">

            <?= htmlspecialchars($navTitle, ENT_QUOTES, 'UTF-8') ?>

        </h1>

        <div class="page-subtitle">

            <?= htmlspecialchars($navSubtitle, ENT_QUOTES, 'UTF-8') ?>

        </div>

    </div>
    
    <div class="navbar-actions" style="display: flex; flex-direction: row; align-items: center; gap: 18px; flex-wrap: nowrap;">

        <!-- Notifications Bell -->

        <a href="<?= $navBase ?>notifications/index.php"
           class="btn btn-light position-relative"
           aria-label="Notifications"
           title="Notifications">

            <i class="bi bi-bell fs-5"></i>

            <?php if ($unreadCount > 0): ?>

                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                </span>

            <?php endif; ?>

        </a>

        

    <div class="dropdown">

        <button type="button"
            class="user-area account-toggle d-flex align-items-center gap-2 border-0 bg-transparent p-0" aria-label="Account settings"
            data-bs-toggle="dropdown"
            aria-expanded="false">

            <span class="user-avatar">

                <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>

            </span>

            <span class="text-start">

                <span class="user-name d-block">

                    <?= htmlspecialchars($navName, ENT_QUOTES, 'UTF-8') ?>

                </span>

                <span class="user-role">

                    <?= htmlspecialchars($navDisplayRole, ENT_QUOTES, 'UTF-8') ?>

                </span>

            </span>

            <i class="bi bi-chevron-down account-chevron"></i>

        </button>


        <ul class="dropdown-menu dropdown-menu-end account-menu">

            <li class="dropdown-header">

                Account Settings

            </li>

            <li>

                <a class="dropdown-item"
                   href="<?= $navBase ?>change_password.php">

                    <i class="bi bi-key me-2"></i>

                    Change Password

                </a>

            </li>

            <li>

                <hr class="dropdown-divider">

            </li>

            <li>

                <form method="POST"
                      action="<?= $navBase ?>logout.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($navCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit"
                            class="dropdown-item text-danger">

                        <i class="bi bi-box-arrow-right me-2"></i>

                        Logout

                    </button>

                </form>

            </li>

        </ul>

    </div>
    </div>

</nav>