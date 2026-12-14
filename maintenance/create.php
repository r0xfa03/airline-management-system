<?php
$pageTitle = "Report Maintenance Issue";
$basePath = "../";
require "../config/db.php";
require "../includes/auth.php";
require_login();

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }

$aircraftList = $conn->query("SELECT aircraft_id, registration_number FROM aircraft ORDER BY registration_number")->fetchAll(PDO::FETCH_ASSOC);
$staffList = $conn->query("SELECT user_id, full_name FROM users WHERE role = 'Maintenance Staff' AND is_active = 1 ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

$error = "";
$aircraft_id = "";
$issue_description = "";
$priority = "Medium";
$assigned_to = "";
$scheduled_date = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aircraft_id = $_POST["aircraft_id"] ?? "";
    $issue_description = trim($_POST["issue_description"] ?? "");
    $priority = $_POST["priority"] ?? "Medium";
    $assigned_to = $_POST["assigned_to"] ?? "";
    $scheduled_date = $_POST["scheduled_date"] ?? "";

    if ($aircraft_id === "" || $issue_description === "") {
        $error = "Please select an aircraft and write the issue description.";
    } elseif (!in_array($priority, ["Low", "Medium", "High", "Critical"], true)) {
        $error = "Please choose a valid priority.";
    } else {
        $check = $conn->prepare("SELECT COUNT(*) FROM aircraft WHERE aircraft_id = ?");
        $check->execute([$aircraft_id]);
        if (!$check->fetchColumn()) {
            $error = "Aircraft not found.";
        } else {
            $staffId = null;
            if ($assigned_to !== "") {
                $checkStaff = $conn->prepare("SELECT COUNT(*) FROM users WHERE user_id = ? AND role = 'Maintenance Staff' AND is_active = 1");
                $checkStaff->execute([$assigned_to]);
                if ($checkStaff->fetchColumn()) { $staffId = $assigned_to; }
                else { $error = "Please select a valid staff member."; }
            }

            if ($error === "") {
                $sql = "INSERT INTO maintenance
                    (aircraft_id, issue_description, priority, assigned_to, reported_by, scheduled_date)
                    VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $aircraft_id, $issue_description, $priority, $staffId,
                    $_SESSION["user_id"], $scheduled_date !== "" ? $scheduled_date : null
                ]);
                header("Location: index.php?saved=1");
                exit;
            }
        }
    }
}
?>
<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>

<div class="main-wrapper">
    <nav class="top-navbar">
        <div>
            <h1 class="page-title">Report Maintenance Issue</h1>
            <div class="page-subtitle">Add a new aircraft maintenance record</div>
        </div>
        <div class="user-area">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION["full_name"] ?? "U", 0, 1)); ?></div>
            <div><div class="user-name"><?php echo e($_SESSION["full_name"] ?? "User"); ?></div><span class="user-role"><?php echo e($_SESSION["role"] ?? ""); ?></span></div>
        </div>
    </nav>

    <main class="content">
        <div class="section-card">
            <div class="section-header">
                <h2 class="section-title">Issue Information</h2>
                <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            </div>
            <div class="section-body">
                <?php if ($error !== ""): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Aircraft</label>
                            <select name="aircraft_id" class="form-select" required>
                                <option value="">Select Aircraft</option>
                                <?php foreach ($aircraftList as $aircraft): ?>
                                    <option value="<?php echo (int)$aircraft["aircraft_id"]; ?>" <?php echo (string)$aircraft_id === (string)$aircraft["aircraft_id"] ? "selected" : ""; ?>><?php echo e($aircraft["registration_number"]); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select" required>
                                <?php foreach (["Low", "Medium", "High", "Critical"] as $item): ?>
                                    <option value="<?php echo e($item); ?>" <?php echo $priority === $item ? "selected" : ""; ?>><?php echo e($item); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Issue Description</label>
                            <textarea name="issue_description" class="form-control" rows="4" required><?php echo e($issue_description); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Assigned To</label>
                            <select name="assigned_to" class="form-select">
                                <option value="">Not assigned</option>
                                <?php foreach ($staffList as $staff): ?>
                                    <option value="<?php echo (int)$staff["user_id"]; ?>" <?php echo (string)$assigned_to === (string)$staff["user_id"] ? "selected" : ""; ?>><?php echo e($staff["full_name"]); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$staffList): ?><small class="text-muted">No active maintenance staff found.</small><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Scheduled Date</label>
                            <input type="date" name="scheduled_date" class="form-control" value="<?php echo e($scheduled_date); ?>">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-gold"><i class="bi bi-check-lg"></i> Save Record</button>
                        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <?php require "../includes/footer.php"; ?>
</div>
