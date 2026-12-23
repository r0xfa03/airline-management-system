<?php
$pageTitle = "Edit Maintenance";
$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";
require "../includes/notifications.php";
require_login(['Admin', 'Maintenance Staff']);
$csrfToken = csrf_token();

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
$oldStatus = $record["status"];
$oldAssignedTo = $record["assigned_to"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf_token();

    $status = $_POST["status"] ?? "";
    $resolutionNotes = $_POST["resolution_notes"] ?? "";

    if (!is_string($status) || !is_string($resolutionNotes)) {
        http_response_code(400);
        exit("Invalid input.");
    }

    $resolutionNotes = trim($resolutionNotes);

    if (!in_array($status, ["Reported", "In Progress", "Completed"], true)) {

        $error = "Invalid status.";

    } else {

        if ($role === "Admin") {

            $aircraftId = $_POST["aircraft_id"] ?? "";
            $description = $_POST["issue_description"] ?? "";
            $priority = $_POST["priority"] ?? "";
            $assignedTo = $_POST["assigned_to"] ?? "";
            $scheduledDate = $_POST["scheduled_date"] ?? "";

            foreach (
                [$aircraftId, $description, $priority, $assignedTo, $scheduledDate]
                as $value
            ) {
                if (!is_string($value)) {
                    http_response_code(400);
                    exit("Invalid input.");
                }
            }

            $description = trim($description);

            if ($aircraftId === "" || $description === "") {

                $error = "Please complete all required information.";

            } elseif (
                filter_var($aircraftId, FILTER_VALIDATE_INT) === false ||
                (int)$aircraftId < 1
            ) {

                $error = "Please select a valid aircraft.";

            } elseif (
                !in_array($priority, ["Low", "Medium", "High", "Critical"], true)
            ) {

                $error = "Invalid priority.";

            } elseif (
                $assignedTo !== "" &&
                (
                    filter_var($assignedTo, FILTER_VALIDATE_INT) === false ||
                    (int)$assignedTo < 1
                )
            ) {

                $error = "Please select a valid staff member.";

            } elseif ($scheduledDate !== "") {

                $date = DateTime::createFromFormat('!Y-m-d', $scheduledDate);

                if (!$date || $date->format('Y-m-d') !== $scheduledDate) {
                    $error = "Please enter a valid scheduled date.";
                }

            }


            if ($error === "") {

                $checkAircraft = $conn->prepare(
                    "SELECT COUNT(*) FROM aircraft WHERE aircraft_id = ?"
                );

                $checkAircraft->execute([$aircraftId]);

                if (!$checkAircraft->fetchColumn()) {

                    $error = "Aircraft not found.";

                }

            }


            $staffId = $assignedTo === "" ? null : (int)$assignedTo;

            if ($error === "" && $staffId !== null) {

                $checkStaff = $conn->prepare("
                    SELECT COUNT(*)
                    FROM users
                    WHERE user_id = ?
                    AND role = 'Maintenance Staff'
                    AND is_active = 1
                ");

                $checkStaff->execute([$staffId]);

                if (!$checkStaff->fetchColumn()) {
                    $error = "Please select a valid staff member.";
                }

            }


            if ($error === "") {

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


                if ($status === "Completed" && $oldStatus !== "Completed") {

                    $title = "Maintenance Completed";

                } elseif ((string)$oldAssignedTo !== (string)$staffId) {

                    $title = "Maintenance Task Assigned";

                } else {

                    $title = "Maintenance Updated";

                }


                send_notification_to_roles(
                    $conn,
                    ['Admin', 'Maintenance Staff'],
                    $title,
                    "Maintenance record #$id for aircraft ID $aircraftId has been updated. Status: $status."
                );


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


            $title = (
                $status === "Completed" && $oldStatus !== "Completed"
            ) ? "Maintenance Completed" : "Maintenance Status Updated";


            send_notification_to_roles(
                $conn,
                ['Admin', 'Maintenance Staff'],
                $title,
                "Maintenance record #$id status has been changed to $status."
            );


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

    <?php require $basePath . "includes/navbar.php"; ?>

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
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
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