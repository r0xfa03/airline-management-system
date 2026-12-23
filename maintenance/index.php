<?php
$pageTitle = "Maintenance";
$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);
// CSRF Protection
$csrfToken = csrf_token();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}


// User role and permissions

$role = $_SESSION["role"] ?? "";
$userId = (int)($_SESSION["user_id"] ?? 0);

$isAdmin = $role === "Admin";
$isMaintenance = $role === "Maintenance Staff";


// Search and filter

$search = $_GET["search"] ?? "";
$status = $_GET["status"] ?? "";
$priority = $_GET["priority"] ?? "";

if (!is_string($search) ||!is_string($status) || !is_string($priority)) {
    http_response_code(400);
    exit("Invalid filter input.");
}

$search = trim($search);
$allowedStatuses = ["Reported","In Progress","Completed"];
$allowedPriorities = ["Low","Medium","High","Critical"];

if (
    ($status !== "" && !in_array($status, $allowedStatuses, true)) ||
    ($priority !== "" && !in_array($priority, $allowedPriorities, true))
) {
    http_response_code(400);
    exit("Invalid filter value.");
}

$sql = "SELECT m.*, a.registration_number, u.full_name AS technician
        FROM maintenance m
        JOIN aircraft a ON m.aircraft_id = a.aircraft_id
        LEFT JOIN users u ON m.assigned_to = u.user_id
        WHERE 1=1";

$params = [];

if ($search !== "") {
    $sql .= " AND a.registration_number LIKE ?";
    $params[] = "%".$search."%";
}

if ($status !== "") {
    $sql .= " AND m.status = ?";
    $params[] = $status;
}

if ($priority !== "") {
    $sql .= " AND m.priority = ?";
    $params[] = $priority;
}

$sql .= " ORDER BY m.reported_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>

<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>


    <main class="content">

        <?php if (isset($_GET["saved"])): ?>
            <div class="alert alert-success">
                Record added successfully.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET["deleted"])): ?>
            <div class="alert alert-success">
                Record deleted successfully.
            </div>
        <?php endif; ?>
        <?php if (isset($_GET["updated"])): ?>
            <div class="alert alert-success">
        Record updated successfully.
            </div>
        <?php endif; ?>


        <!-- Search and Filter -->

        <div class="section-card mb-4">

            <div class="section-header">

                <h2 class="section-title">
                    Search and Filter
                </h2>

                <?php if ($isAdmin || $isMaintenance): ?>

                   <a href="create.php" class="btn btn-gold btn-sm">
                     <i class="bi bi-plus-lg"></i>
                             Report New Issue
                   </a>

    <?php endif; ?>

            </div>

            <div class="section-body">

                <form method="GET" class="row g-3 align-items-end">

                    <div class="col-md-4">

                        <label class="form-label">
                            Search by Aircraft Registration
                        </label>

                        <input type="text"
                               name="search"
                               class="form-control"
                               value="<?php echo e($search); ?>"
                               placeholder="Aircraft registration">

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Filter by Status
                        </label>

                        <select name="status" class="form-select">

                            <option value="">All Statuses</option>

                            <?php foreach (["Reported", "In Progress", "Completed"] as $item): ?>

                                <option value="<?php echo e($item); ?>"
                                    <?php echo $status === $item ? "selected" : ""; ?>>

                                    <?php echo e($item); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            Filter by Priority
                        </label>

                        <select name="priority" class="form-select">

                            <option value="">All Priorities</option>

                            <?php foreach (["Low", "Medium", "High", "Critical"] as $item): ?>

                                <option value="<?php echo e($item); ?>"
                                    <?php echo $priority === $item ? "selected" : ""; ?>>

                                    <?php echo e($item); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-2 d-flex gap-2">

                        <button class="btn btn-navy" type="submit">
                            Search
                        </button>

                        <a href="index.php" class="btn btn-outline-secondary">
                            Reset
                        </a>

                    </div>

                </form>

            </div>

        </div>


        <!-- Maintenance Table -->

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Maintenance Table
                </h2>

                <span class="text-muted small">
                    <?php echo count($records); ?> records
                </span>

            </div>


            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Aircraft</th>
                            <th>Issue Description</th>
                            <th>Priority</th>
                            <th>Assigned To</th>
                            <th>Reported At</th>
                            <th>Scheduled Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if ($records): ?>

                        <?php foreach ($records as $row): ?>

                            <?php

                            // Admin can edit all records.
                            // Maintenance Staff can edit assigned records only.

                            $canEdit = $isAdmin || (
                                $isMaintenance &&
                                (int)$row["assigned_to"] === $userId
                            );

                            $canDelete = $isAdmin;

                            ?>

                            <tr>

                                <td>
                                    <?php echo (int)$row["maintenance_id"]; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo e($row["registration_number"]); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo e($row["issue_description"]); ?>
                                </td>

                                <td>

                                    <?php
                                    $p = $row["priority"];

                                    $badge = $p === "Critical" ? "danger" :
                                        ($p === "High" ? "warning" :
                                        ($p === "Medium" ? "info" : "secondary"));
                                    ?>

                                    <span class="badge text-bg-<?php echo $badge; ?>">
                                        <?php echo e($p); ?>
                                    </span>

                                </td>

                                <td>
                                    <?php echo e($row["technician"] ?? "Not assigned"); ?>
                                </td>

                                <td>
                                    <?php echo e(date("Y-m-d", strtotime($row["reported_at"]))); ?>
                                </td>
                                <td>
                                      <?php
                                             echo $row["scheduled_date"]
                                              ? e(date("Y-m-d", strtotime($row["scheduled_date"])))
                                              : "Not scheduled";
                                       ?>
                                </td>

                                <td>

                                    <?php
                                    $s = $row["status"];

                                    $statusBadge = $s === "Completed" ? "success" :
                                        ($s === "In Progress" ? "primary" : "secondary");
                                    ?>

                                    <span class="badge text-bg-<?php echo $statusBadge; ?>">
                                        <?php echo e($s); ?>
                                    </span>

                                </td>


                                <td class="text-nowrap">

                                    <!-- View: All Roles -->

                                    <a class="btn btn-sm btn-outline-primary"
                                       href="view.php?id=<?php echo (int)$row["maintenance_id"]; ?>"
                                       title="View">

                                        <i class="bi bi-eye"></i>

                                    </a>


                                    <!-- Edit: Admin and Assigned Maintenance Staff -->

                                    <?php if ($canEdit): ?>

                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="edit.php?id=<?php echo (int)$row["maintenance_id"]; ?>"
                                           title="Edit">

                                            <i class="bi bi-pencil"></i>

                                        </a>

                                    <?php endif; ?>


                                    <!-- Delete: Admin Only -->

                                    <?php if ($canDelete): ?>

    <form method="POST"
          action="delete.php"
          class="d-inline"
          onsubmit="return confirm('Delete this record?')">

        <input type="hidden"
               name="id"
               value="<?php echo (int)$row["maintenance_id"]; ?>">

        <input type="hidden"
               name="csrf_token"
               value="<?php echo e($csrfToken); ?>">

        <button type="submit"
                class="btn btn-sm btn-outline-danger"
                title="Delete">

            <i class="bi bi-trash"></i>

        </button>

    </form>

<?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="text-center text-muted py-4">
                                No maintenance records found.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

    <?php require "../includes/footer.php"; ?>

</div>
