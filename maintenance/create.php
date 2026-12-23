<?php
$pageTitle = "Report Maintenance Issue";
$basePath = "../";
require "../config/db.php";
require "../includes/auth.php";
require "../includes/notifications.php";
require_login(['Admin', 'Maintenance Staff']);
$csrfToken = csrf_token();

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
    verify_csrf_token();
    $aircraft_id = $_POST["aircraft_id"] ?? "";
    $issue_description = $_POST["issue_description"] ?? "";
    $priority = $_POST["priority"] ?? "Medium";
    $assigned_to = $_POST["assigned_to"] ?? "";
   $scheduled_date = $_POST["scheduled_date"] ?? "";

   foreach (
     [$aircraft_id, $issue_description, $priority, $assigned_to, $scheduled_date]
     as $value
      ) {
     if (!is_string($value)) {
        http_response_code(400);
        exit("Invalid input.");
     }
    }

$issue_description = trim($issue_description);

if ($aircraft_id === "" || $issue_description === "") {

    $error = "Please select an aircraft and write the issue description.";

} elseif (!in_array($priority, ["Low", "Medium", "High", "Critical"], true)) {

    $error = "Please choose a valid priority.";

} elseif (
    filter_var($aircraft_id, FILTER_VALIDATE_INT) === false ||
    (int)$aircraft_id < 1
) {

    $error = "Please select a valid aircraft.";

} elseif (
    $assigned_to !== "" &&
    (
        filter_var($assigned_to, FILTER_VALIDATE_INT) === false ||
        (int)$assigned_to < 1
    )
) {

    $error = "Please select a valid staff member.";

} elseif ($scheduled_date !== "") {

    $date = DateTime::createFromFormat('!Y-m-d', $scheduled_date);

    if (!$date || $date->format('Y-m-d') !== $scheduled_date) {
        $error = "Please enter a valid scheduled date.";
    }

}


// Continue only if validation passed

if ($error === "") {

    $check = $conn->prepare(
        "SELECT COUNT(*) FROM aircraft WHERE aircraft_id = ?"
    );

    $check->execute([$aircraft_id]);

    if (!$check->fetchColumn()) {

        $error = "Aircraft not found.";

    } else {

        $staffId = null;

        if ($assigned_to !== "") {

            $checkStaff = $conn->prepare(
                "SELECT COUNT(*) FROM users
                 WHERE user_id = ?
                 AND role = 'Maintenance Staff'
                 AND is_active = 1"
            );

            $checkStaff->execute([$assigned_to]);

            if ($checkStaff->fetchColumn()) {
                $staffId = $assigned_to;
            } else {
                $error = "Please select a valid staff member.";
            }

        }


        if ($error === "") {

            $sql = "INSERT INTO maintenance
                (aircraft_id, issue_description, priority,
                 assigned_to, reported_by, scheduled_date)
                VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $aircraft_id,
                $issue_description,
                $priority,
                $staffId,
                $_SESSION["user_id"],
                $scheduled_date !== "" ? $scheduled_date : null
            ]);


            // Send notification

            send_notification_to_roles(
                $conn,
                ['Admin', 'Maintenance Staff'],
                'New Maintenance Issue',
                "A new maintenance issue has been reported for aircraft ID $aircraft_id. Priority: $priority."
            );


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
   <?php require $basePath . "includes/navbar.php"; ?>

    <main class="content">
        <div class="section-card">
            <div class="section-header">
                <h2 class="section-title">Issue Information</h2>
                <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            </div>
            <div class="section-body">
                <?php if ($error !== ""): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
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
