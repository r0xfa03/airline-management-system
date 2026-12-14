<?php
$pageTitle = "Maintenance Details";
$basePath = "../";
require "../config/db.php";
require "../includes/auth.php";
require_login();
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT m.*, a.registration_number, u.full_name AS technician
    FROM maintenance m JOIN aircraft a ON m.aircraft_id = a.aircraft_id
    LEFT JOIN users u ON m.assigned_to = u.user_id WHERE m.maintenance_id = ?");
$stmt->execute([$id ?: 0]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$record) { http_response_code(404); exit("Maintenance record not found."); }
$role = $_SESSION["role"] ?? "";
$userId = (int)($_SESSION["user_id"] ?? 0);

$canEdit = $role === "Admin" || (
    $role === "Maintenance Staff" &&
    (int)$record["assigned_to"] === $userId
);
?>
<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>
<div class="main-wrapper">
    <nav class="top-navbar"><div><h1 class="page-title">Maintenance Details</h1><div class="page-subtitle">View issue information</div></div>
        <div class="user-area"><div class="user-avatar"><?php echo strtoupper(substr($_SESSION["full_name"] ?? "U", 0, 1)); ?></div><div><div class="user-name"><?php echo e($_SESSION["full_name"] ?? "User"); ?></div><span class="user-role"><?php echo e($_SESSION["role"] ?? ""); ?></span></div></div>
    </nav>
    <main class="content">
        <div class="section-card">
            <div class="section-header"><h2 class="section-title">Record #<?php echo (int)$record["maintenance_id"]; ?></h2><a href="index.php" class="btn btn-outline-secondary btn-sm">Back</a></div>
            <div class="section-body">
                <div class="row g-4">
                    <div class="col-md-6"><strong>Aircraft:</strong><p><?php echo e($record["registration_number"]); ?></p></div>
                    <div class="col-md-6"><strong>Priority:</strong><p><?php echo e($record["priority"]); ?></p></div>
                    <div class="col-12"><strong>Issue Description:</strong><p><?php echo nl2br(e($record["issue_description"])); ?></p></div>
                    <div class="col-md-6"><strong>Assigned To:</strong><p><?php echo e($record["technician"] ?? "Not assigned"); ?></p></div>
                    <div class="col-md-6"><strong>Reported At:</strong><p><?php echo e($record["reported_at"]); ?></p></div>
                    <div class="col-md-6"><strong>Scheduled Date:</strong><p><?php echo e($record["scheduled_date"] ?? "Not scheduled"); ?></p></div>
                    <div class="col-md-6"><strong>Status:</strong><p><?php echo e($record["status"]); ?></p></div>
                </div>
                <?php if ($canEdit): ?>

                    <a href="edit.php?id=<?php echo (int)$record["maintenance_id"]; ?>" class="btn btn-gold mt-3">
                             Edit Record
                                </a>

                                <?php endif; ?>            </div>
        </div>
    </main>
    <?php require "../includes/footer.php"; ?>
</div>
