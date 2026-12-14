<?php
$pageTitle = "Edit Maintenance";
$basePath = "../";
require "../config/db.php";
require "../includes/auth.php";
require_login();
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT * FROM maintenance WHERE maintenance_id = ?");
$stmt->execute([$id ?: 0]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$record) { http_response_code(404); exit("Maintenance record not found."); }

$aircraftList = $conn->query("SELECT aircraft_id, registration_number FROM aircraft ORDER BY registration_number")->fetchAll(PDO::FETCH_ASSOC);
$staffList = $conn->query("SELECT user_id, full_name FROM users WHERE role = 'Maintenance Staff' AND is_active = 1 ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aircraft_id = $_POST["aircraft_id"] ?? "";
    $description = trim($_POST["issue_description"] ?? "");
    $priority = $_POST["priority"] ?? "";
    $status = $_POST["status"] ?? "";
    $assigned_to = $_POST["assigned_to"] ?? "";
    $scheduled_date = $_POST["scheduled_date"] ?? "";

    if ($aircraft_id === "" || $description === "" ||
        !in_array($priority, ["Low", "Medium", "High", "Critical"], true) ||
        !in_array($status, ["Reported", "In Progress", "Completed"], true)) {
        $error = "Please check the information and try again.";
    } else {
        $staffId = $assigned_to === "" ? null : $assigned_to;
        $update = $conn->prepare("UPDATE maintenance SET aircraft_id=?, issue_description=?, priority=?, status=?, assigned_to=?, scheduled_date=? WHERE maintenance_id=?");
        $update->execute([$aircraft_id, $description, $priority, $status, $staffId, $scheduled_date !== "" ? $scheduled_date : null, $id]);
        header("Location: view.php?id=".$id);
        exit;
    }
}
?>
<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>
<div class="main-wrapper">
    <nav class="top-navbar"><div><h1 class="page-title">Edit Maintenance</h1><div class="page-subtitle">Update maintenance record</div></div>
        <div class="user-area"><div class="user-avatar"><?php echo strtoupper(substr($_SESSION["full_name"] ?? "U", 0, 1)); ?></div><div><div class="user-name"><?php echo e($_SESSION["full_name"] ?? "User"); ?></div><span class="user-role"><?php echo e($_SESSION["role"] ?? ""); ?></span></div></div>
    </nav>
    <main class="content">
        <div class="section-card">
            <div class="section-header"><h2 class="section-title">Record Information</h2><a href="index.php" class="btn btn-outline-secondary btn-sm">Back</a></div>
            <div class="section-body">
                <?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                <form method="POST"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Aircraft</label><select name="aircraft_id" class="form-select" required>
                        <?php foreach ($aircraftList as $a): ?><option value="<?php echo (int)$a["aircraft_id"]; ?>" <?php echo (int)$record["aircraft_id"] === (int)$a["aircraft_id"] ? "selected" : ""; ?>><?php echo e($a["registration_number"]); ?></option><?php endforeach; ?>
                    </select></div>
                    <div class="col-md-6"><label class="form-label">Priority</label><select name="priority" class="form-select">
                        <?php foreach (["Low","Medium","High","Critical"] as $p): ?><option value="<?php echo e($p); ?>" <?php echo $record["priority"] === $p ? "selected" : ""; ?>><?php echo e($p); ?></option><?php endforeach; ?>
                    </select></div>
                    <div class="col-12"><label class="form-label">Issue Description</label><textarea name="issue_description" class="form-control" rows="4" required><?php echo e($record["issue_description"]); ?></textarea></div>
                    <div class="col-md-6"><label class="form-label">Assigned To</label><select name="assigned_to" class="form-select"><option value="">Not assigned</option>
                        <?php foreach ($staffList as $s): ?><option value="<?php echo (int)$s["user_id"]; ?>" <?php echo (string)$record["assigned_to"] === (string)$s["user_id"] ? "selected" : ""; ?>><?php echo e($s["full_name"]); ?></option><?php endforeach; ?>
                    </select></div>
                    <div class="col-md-6"><label class="form-label">Scheduled Date</label><input type="date" name="scheduled_date" class="form-control" value="<?php echo e($record["scheduled_date"]); ?>"></div>
                    <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select">
                        <?php foreach (["Reported","In Progress","Completed"] as $s): ?><option value="<?php echo e($s); ?>" <?php echo $record["status"] === $s ? "selected" : ""; ?>><?php echo e($s); ?></option><?php endforeach; ?>
                    </select></div>
                </div><div class="mt-4 d-flex gap-2"><button type="submit" class="btn btn-gold">Save Changes</button><a href="index.php" class="btn btn-outline-secondary">Cancel</a></div></form>
            </div>
        </div>
    </main>
    <?php require "../includes/footer.php"; ?>
</div>
