<?php

$pageTitle = "User Management";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(["Admin"]);


// Escape HTML output

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}


// CSRF Protection

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}


// Current user

$currentUserId = (int)$_SESSION["user_id"];


// Dashboard statistics

$totalUsers = $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$activeUsers = $conn->query(
    "SELECT COUNT(*) FROM users WHERE is_active = 1"
)->fetchColumn();

$inactiveUsers = $conn->query(
    "SELECT COUNT(*) FROM users WHERE is_active = 0"
)->fetchColumn();

$totalAdmins = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'Admin'"
)->fetchColumn();


// Search and filter

$search = trim($_GET["search"] ?? "");
$roleFilter = $_GET["role"] ?? "";
$statusFilter = $_GET["status"] ?? "";

$allowedRoles = [
    "Admin",
    "Operations Staff",
    "Maintenance Staff"
];


// Get users

$sql = "SELECT user_id, full_name, username,
               email, role, is_active, created_at
        FROM users
        WHERE 1=1";

$params = [];


if ($search !== "") {

    $sql .= " AND (
        full_name LIKE ?
        OR username LIKE ?
        OR email LIKE ?
    )";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}


if (in_array($roleFilter, $allowedRoles, true)) {

    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}


if (in_array($statusFilter, ["0", "1"], true)) {

    $sql .= " AND is_active = ?";
    $params[] = (int)$statusFilter;
}


$sql .= " ORDER BY created_at DESC, user_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php require "../../includes/header.php"; ?>
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>


    <main class="content">

        <!-- Success Flash Message -->

<?php if (!empty($_SESSION["user_success"])): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        <?= htmlspecialchars(
            $_SESSION["user_success"],
            ENT_QUOTES,
            "UTF-8"
        ) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

    <?php unset($_SESSION["user_success"]); ?>

<?php endif; ?>


<!-- Error Flash Message -->

<?php if (!empty($_SESSION["user_error"])): ?>

    <div class="alert alert-danger alert-dismissible fade show"
         role="alert">

        <i class="bi bi-exclamation-triangle-fill me-2"></i>

        <?= htmlspecialchars(
            $_SESSION["user_error"],
            ENT_QUOTES,
            "UTF-8"
        ) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

    <?php unset($_SESSION["user_error"]); ?>

<?php endif; ?>


<!-- Add User -->

<?php if (isset($_GET["saved"])): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        User added successfully.

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>


<!-- Edit User -->

<?php if (isset($_GET["updated"])): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        User updated successfully.

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>


<!-- Activate / Deactivate User -->

<?php if (isset($_GET["status_changed"])): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        Account status updated successfully.

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>


<!-- Reset Password -->

<?php if (isset($_GET["password_reset"])): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        Password reset successfully.

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>


        <!-- Statistics -->

        <div class="row g-4 mb-4">

            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-people"></i>
                    </div>

                    <div class="stat-title">
                        Total Users
                    </div>

                    <div class="stat-number">
                        <?php echo (int)$totalUsers; ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-person-check"></i>
                    </div>

                    <div class="stat-title">
                        Active Users
                    </div>

                    <div class="stat-number">
                        <?php echo (int)$activeUsers; ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-person-x"></i>
                    </div>

                    <div class="stat-title">
                        Inactive Users
                    </div>

                    <div class="stat-number">
                        <?php echo (int)$inactiveUsers; ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>

                    <div class="stat-title">
                        Administrators
                    </div>

                    <div class="stat-number">
                        <?php echo (int)$totalAdmins; ?>
                    </div>

                </div>

            </div>

        </div>


        <!-- Search and Filter -->

        <div class="section-card mb-4">

            <div class="section-header">

                <h2 class="section-title">
                    Search and Filter
                </h2>

                <a href="create.php" class="btn btn-gold btn-sm">
                    <i class="bi bi-person-plus"></i>
                    Add User
                </a>

            </div>


            <div class="section-body">

                <form method="GET"
                      class="row g-3 align-items-end">

                    <div class="col-md-4">

                        <label class="form-label">
                            Search Users
                        </label>

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Name, username or email"
                               value="<?php echo e($search); ?>">

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Role
                        </label>

                        <select name="role" class="form-select">

                            <option value="">All Roles</option>

                            <?php foreach ($allowedRoles as $item): ?>

                                <option value="<?php echo e($item); ?>"
                                    <?php echo $roleFilter === $item ? "selected" : ""; ?>>

                                    <?php echo e($item); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Account Status
                        </label>

                        <select name="status" class="form-select">

                            <option value="">All Statuses</option>

                            <option value="1"
                                <?php echo $statusFilter === "1" ? "selected" : ""; ?>>
                                Active
                            </option>

                            <option value="0"
                                <?php echo $statusFilter === "0" ? "selected" : ""; ?>>
                                Inactive
                            </option>

                        </select>

                    </div>


                    <div class="col-md-2 d-flex gap-2">

                        <button type="submit" class="btn btn-navy">
                            Search
                        </button>

                        <a href="index.php" class="btn btn-outline-secondary">
                            Reset
                        </a>

                    </div>

                </form>

            </div>

        </div>


        <!-- Users Table -->

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Employee Accounts
                </h2>

                <span class="text-muted small">
                    <?php echo count($users); ?> users
                </span>

            </div>


            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if ($users): ?>

                        <?php foreach ($users as $user): ?>

                            <?php

                            $isActive = (int)$user["is_active"] === 1;

                            $isCurrentUser =
                                (int)$user["user_id"] === $currentUserId;

                            ?>

                            <tr>

                                <td>
                                    <?php echo (int)$user["user_id"]; ?>
                                </td>

                                <td>

                                    <strong>
                                        <?php echo e($user["full_name"]); ?>
                                    </strong>

                                    <?php if ($isCurrentUser): ?>

                                        <span class="badge text-bg-secondary">
                                            You
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?php echo e($user["username"]); ?>
                                </td>

                                <td>
                                    <?php echo e($user["email"]); ?>
                                </td>

                                <td>

                                    <span class="badge text-bg-<?php
                                        echo $user["role"] === "Admin"
                                            ? "dark" : "secondary";
                                    ?>">

                                        <?php echo e($user["role"]); ?>

                                    </span>

                                </td>


                                <td>

                                    <?php if ($isActive): ?>

                                        <span class="badge text-bg-success">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="badge text-bg-danger">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <?php
                                    echo e(date(
                                        "Y-m-d",
                                        strtotime($user["created_at"])
                                    ));
                                    ?>
                                </td>


                                <td class="text-nowrap">

                                    <!-- View User -->

                                    <a href="view.php?id=<?php echo (int)$user["user_id"]; ?>"
                                       class="btn btn-sm btn-outline-primary"
                                       title="View User">

                                        <i class="bi bi-eye"></i>

                                    </a>


                                    <!-- Edit User -->

                                    <a href="edit.php?id=<?php echo (int)$user["user_id"]; ?>"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="Edit User">

                                        <i class="bi bi-pencil"></i>

                                    </a>


                                    <?php if (!$isCurrentUser): ?>

                                        <!-- Reset Password -->

                                        <a href="reset_password.php?id=<?php echo (int)$user["user_id"]; ?>"
                                           class="btn btn-sm btn-outline-warning"
                                           title="Reset Password">

                                            <i class="bi bi-key"></i>

                                        </a>


                                        <!-- Activate / Deactivate -->

                                        <form method="POST"
                                              action="toggle_status.php"
                                              class="d-inline"
                                              onsubmit="return confirm('Change this account status?')">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?php echo (int)$user["user_id"]; ?>">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-<?php echo $isActive ? "danger" : "success"; ?>"
                                                    title="<?php echo $isActive ? "Deactivate Account" : "Activate Account"; ?>">

                                                <i class="bi bi-power"></i>

                                            </button>

                                        </form>

                                    <?php endif; ?>
                                    <?php if (!$isCurrentUser): ?>

                                        <form method="POST"
                                            action="delete.php"
                                            class="d-inline"
                                            onsubmit="return confirm('Are you sure you want to permanently delete this user?');">

                                            <input type="hidden"
                                                name="id"
                                                value="<?= (int)$user["user_id"] ?>">

                                            <input type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION["csrf_token"]) ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Delete User">

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </form>

                                        <?php endif; ?>

                                </td>

                            </tr>


                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8"
                                class="text-center text-muted py-4">

                                No users found.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

    <?php require "../../includes/footer.php"; ?>

</div>