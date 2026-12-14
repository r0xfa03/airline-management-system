<?php
$pageTitle = "Edit Maintenance";
$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";

require_login();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$role = $_SESSION["role"] ?? "";
$userId = (int)($_SESSION["user_id"] ?? 0);

if (!in_array($role, ["Admin", "Maintenance Staff"], true)) {
    http_response_code(403);
    exit("Access denied.");
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$stmt = $conn->prepare(
    "SELECT * FROM maintenance WHERE maintenance_id = ?"
);
$stmt->execute([$id ?: 0]);

$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    http_response_code(404);
    exit("Maintenance record not found.");
}

// Maintenance Staff can edit only assigned records.
if ($role === "Maintenance Staff" &&
    (int)$record["assigned_to"] !== $userId) {

    http_response_code(403);
    exit("You can only edit maintenance records assigned to you.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $status = $_POST["status"] ?? "";

    if (!in_array($status, ["Reported", "In Progress", "Completed"], true)) {
        $error = "Invalid status.";
    } else {

        $resolutionNotes = trim($_POST["resolution_notes"] ?? "");

        if ($role === "Admin") {

            $aircraftId = $_POST["aircraft_id"] ?? "";
            $description = trim($_POST["issue_description"] ?? "");
            $priority = $_POST["priority"] ?? "";
            $assignedTo = $_POST["assigned_to"] ?? "";
            $scheduledDate = $_POST["scheduled_date"] ?? "";

            if (
                $aircraftId === "" ||
                $description === "" ||
                !in_array($priority, ["Low", "Medium", "High", "Critical"], true)
            ) {
                $error = "Please check the information and try again.";
            } else {

                $staffId = $assignedTo === "" ? null : (int)$assignedTo;

                $update = $conn->prepare("
                    UPDATE maintenance
                    SET aircraft_id = ?,
                        issue_description = ?,
                        priority = ?,
                        status = ?,
                        assigned_to = ?,
                        scheduled_date = ?,
                        resolution_notes = ?,
                        completed_at =
                            CASE
                                WHEN ? = 'Completed'
                                THEN COALESCE(completed_at, NOW())
                                ELSE NULL
                            END
                    WHERE maintenance_id = ?
                ");

                $update->execute([
                    $aircraftId,
                    $description,
                    $priority,
                    $status,
                    $staffId,
                    $scheduledDate !== "" ? $scheduledDate : null,
                    $resolutionNotes,
                    $status,
                    $id
                ]);

                header("Location: index.php?updated=1");
                    exit;
            }

        } else {

            // Maintenance Staff can update status and resolution only.
            $update = $conn->prepare("
                UPDATE maintenance
                SET status = ?,
                    resolution_notes = ?,
                    completed_at =
                        CASE
                            WHEN ? = 'Completed'
                            THEN COALESCE(completed_at, NOW())
                            ELSE NULL
                        END
                WHERE maintenance_id = ?
                AND assigned_to = ?
            ");

            $update->execute([
                $status,
                $resolutionNotes,
                $status,
                $id,
                $userId
            ]);

            header("Location: index.php?updated=1");
                exit;
        }
    }
}

// Load dropdown data for Admin only.
if ($role === "Admin") {

    $aircraftList = $conn->query("
        SELECT aircraft_id, registration_number
        FROM aircraft
        ORDER BY registration_number
    ")->fetchAll(PDO::FETCH_ASSOC);

    $staffList = $conn->query("
        SELECT user_id, full_name
        FROM users
        WHERE role = 'Maintenance Staff'
        AND is_active = 1
        ORDER BY full_name
    ")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>

<div class="main-wrapper">

    <nav class="top-navbar">
        <div>
            <h1 class="page-title">Edit Maintenance</h1>
            <div class="page-subtitle">Update maintenance record</div>
        </div>

        <div class="user-area">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION["full_name"] ?? "U", 0, 1)); ?>
            </div>

            <div>
                <div class="user-name">
                    <?php echo e($_SESSION["full_name"] ?? "User"); ?>
                </div>
                <span class="user-role">
                    <?php echo e($role); ?>
                </span>
            </div>
        </div>
    </nav>

    <main class="content">

        <div class="section-card">

            <div class="section-header">
                <h2 class="section-title">Record Information</h2>
                <a href="view.php?id=<?php echo (int)$id; ?>"
                   class="btn btn-outline-secondary btn-sm">
                    Back
                </a>
            </div>

            <div class="section-body">

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?php echo e($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row g-3">

                        <?php if ($role === "Admin"): ?>

                            <div class="col-md-6">
                                <label class="form-label">Aircraft</label>

                                <select name="aircraft_id" class="form-select" required>
                                    <?php foreach ($aircraftList as $a): ?>
                                        <option
                                            value="<?php echo (int)$a["aircraft_id"]; ?>"
                                            <?php echo (int)$record["aircraft_id"] === (int)$a["aircraft_id"] ? "selected" : ""; ?>>
                                            <?php echo e($a["registration_number"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Priority</label>

                                <select name="priority" class="form-select">
                                    <?php foreach (["Low", "Medium", "High", "Critical"] as $p): ?>
                                        <option
                                            value="<?php echo e($p); ?>"
                                            <?php echo $record["priority"] === $p ? "selected" : ""; ?>>
                                            <?php echo e($p); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Issue Description</label>

                                <textarea name="issue_description"
                                          class="form-control"
                                          rows="4"
                                          required><?php echo e($record["issue_description"]); ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Assigned To</label>

                                <select name="assigned_to" class="form-select">
                                    <option value="">Not assigned</option>

                                    <?php foreach ($staffList as $s): ?>
                                        <option
                                            value="<?php echo (int)$s["user_id"]; ?>"
                                            <?php echo (string)$record["assigned_to"] === (string)$s["user_id"] ? "selected" : ""; ?>>
                                            <?php echo e($s["full_name"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Scheduled Date</label>

                                <input type="date"
                                       name="scheduled_date"
                                       class="form-control"
                                       value="<?php echo e($record["scheduled_date"]); ?>">
                            </div>

                        <?php endif; ?>

                        <div class="col-md-6">
                            <label class="form-label">Status</label>

                            <select name="status" class="form-select" required>
                                <?php foreach (["Reported", "In Progress", "Completed"] as $s): ?>
                                    <option
                                        value="<?php echo e($s); ?>"
                                        <?php echo $record["status"] === $s ? "selected" : ""; ?>>
                                        <?php echo e($s); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Resolution Notes</label>

                            <textarea name="resolution_notes"
                                      class="form-control"
                                      rows="4"
                                      placeholder="Describe the maintenance work and how the issue was resolved..."><?php echo e($record["resolution_notes"] ?? ""); ?></textarea>
                        </div>

                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-gold">
                            Save Changes
                        </button>

                        <a href="view.php?id=<?php echo (int)$id; ?>"
                           class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>

                </form>

            </div>
        </div>

    </main>

    <?php require "../includes/footer.php"; ?>

</div>