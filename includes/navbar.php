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


// Generate CSRF token

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

}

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
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit"
                            class="dropdown-item text-danger">

                        <i class="bi bi-box-arrow-right me-2"></i>

                        Logout

                    </button>

                </form>

            </li>

        </ul>

    </div>

</nav>