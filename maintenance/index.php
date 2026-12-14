<?php
$pageTitle = "Maintenance";
$basePath = "../";
require "../config/db.php";
require "../includes/auth.php";
require_login();

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }

$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";
$priority = $_GET["priority"] ?? "";

$sql = "SELECT m.*, a.registration_number, u.full_name AS technician
        FROM maintenance m
        JOIN aircraft a ON m.aircraft_id = a.aircraft_id
        LEFT JOIN users u ON m.assigned_to = u.user_id
        WHERE 1=1";
$params = [];
if ($search !== "") { $sql .= " AND a.registration_number LIKE ?"; $params[] = "%".$search."%"; }
if ($status !== "") { $sql .= " AND m.status = ?"; $params[] = $status; }
if ($priority !== "") { $sql .= " AND m.priority = ?"; $params[] = $priority; }
$sql .= " ORDER BY m.reported_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>

<div class="main-wrapper">
    <nav class="top-navbar">
        <div>
            <h1 class="page-title">Maintenance</h1>
            <div class="page-subtitle">Aircraft Maintenance Records</div>
        </div>
        <div class="user-area">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION["full_name"] ?? "U", 0, 1)); ?></div>
            <div>
                <div class="user-name"><?php echo e($_SESSION["full_name"] ?? "User"); ?></div>
                <span class="user-role"><?php echo e($_SESSION["role"] ?? ""); ?></span>
            </div>
        </div>
    </nav>

    <main class="content">
        <?php if (isset($_GET["saved"])): ?><div class="alert alert-success">Record added successfully.</div><?php endif; ?>
        <?php if (isset($_GET["deleted"])): ?><div class="alert alert-success">Record deleted successfully.</div><?php endif; ?>

        <div class="section-card mb-4">
            <div class="section-header">
                <h2 class="section-title">Search and Filter</h2>
                <a href="create.php" class="btn btn-gold btn-sm"><i class="bi bi-plus-lg"></i> Report New Issue</a>
            </div>
            <div class="section-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Search by Aircraft Registration</label>
                        <input type="text" name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Aircraft registration">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Filter by Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <?php foreach (["Reported", "In Progress", "Completed"] as $item): ?>
                                <option value="<?php echo e($item); ?>" <?php echo $status === $item ? "selected" : ""; ?>><?php echo e($item); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Filter by Priority</label>
                        <select name="priority" class="form-select">
                            <option value="">All Priorities</option>
                            <?php foreach (["Low", "Medium", "High", "Critical"] as $item): ?>
                                <option value="<?php echo e($item); ?>" <?php echo $priority === $item ? "selected" : ""; ?>><?php echo e($item); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-navy" type="submit">Search</button>
                        <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <h2 class="section-title">Maintenance Table</h2>
                <span class="text-muted small"><?php echo count($records); ?> records</span>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr>
                        <th>ID</th><th>Aircraft</th><th>Issue Description</th><th>Priority</th>
                        <th>Assigned To</th><th>Reported At</th><th>Status</th><th>Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php if ($records): foreach ($records as $row): ?>
                        <tr>
                            <td><?php echo (int)$row["maintenance_id"]; ?></td>
                            <td><strong><?php echo e($row["registration_number"]); ?></strong></td>
                            <td><?php echo e($row["issue_description"]); ?></td>
                            <td><?php
                                $p = $row["priority"];
                                $badge = $p === "Critical" ? "danger" : ($p === "High" ? "warning" : ($p === "Medium" ? "info" : "secondary"));
                            ?><span class="badge text-bg-<?php echo $badge; ?>"><?php echo e($p); ?></span></td>
                            <td><?php echo e($row["technician"] ?? "Not assigned"); ?></td>
                            <td><?php echo e(date("Y-m-d", strtotime($row["reported_at"]))); ?></td>
                            <td><?php
                                $s = $row["status"];
                                $statusBadge = $s === "Completed" ? "success" : ($s === "In Progress" ? "primary" : "secondary");
                            ?><span class="badge text-bg-<?php echo $statusBadge; ?>"><?php echo e($s); ?></span></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?php echo (int)$row["maintenance_id"]; ?>" title="View"><i class="bi bi-eye"></i></a>
                                <a class="btn btn-sm btn-outline-secondary" href="edit.php?id=<?php echo (int)$row["maintenance_id"]; ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                                <a class="btn btn-sm btn-outline-danger" href="delete.php?id=<?php echo (int)$row["maintenance_id"]; ?>" onclick="return confirm('Delete this record?')" title="Delete"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No maintenance records found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <?php require "../includes/footer.php"; ?>
</div>
