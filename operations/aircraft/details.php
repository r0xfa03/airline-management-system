
<?php

$pageTitle = "Aircraft Details";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);


// Get aircraft ID

$aircraftId = $_GET['id'] ?? '';


// Validate ID

if (!filter_var($aircraftId, FILTER_VALIDATE_INT) || $aircraftId <= 0) {
    header("Location: index.php");
    exit;
}


// Get aircraft information

$stmt = $conn->prepare("
    SELECT *
    FROM aircraft
    WHERE aircraft_id = :aircraft_id
");

$stmt->execute([
    'aircraft_id' => $aircraftId
]);

$aircraft = $stmt->fetch(PDO::FETCH_ASSOC);


// Check if aircraft exists

if (!$aircraft) {
    header("Location: index.php");
    exit;
}


// Check user permission

$canManage = in_array($_SESSION['role'], ['Admin', 'Operations Staff']);

?>

<?php require "../../includes/header.php"; ?>
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

   <?php require $basePath . "includes/navbar.php"; ?>

    <main class="content">


        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Aircraft Information
                </h2>

                <a href="index.php" class="btn btn-navy">
                    <i class="bi bi-arrow-left"></i>
                    Back to Aircraft
                </a>

            </div>


            <div class="section-body">


                <div class="row g-4">


                    <div class="col-md-6">

                        <label class="form-label">
                            Aircraft ID
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['aircraft_id']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Registration Number
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['registration_number']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Manufacturer
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['manufacturer']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Model
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['model']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Capacity
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['capacity']); ?> Passengers
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Status
                        </label>

                        <div class="mt-2">

                            <?php if ($aircraft['status'] === 'Active'): ?>

                                <span class="status-badge status-active">
                                    Active
                                </span>

                            <?php elseif ($aircraft['status'] === 'Under Maintenance'): ?>

                                <span class="status-badge status-warning">
                                    Under Maintenance
                                </span>

                            <?php else: ?>

                                <span class="status-badge status-danger">
                                    Inactive
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Created At
                        </label>

                        <div class="form-control bg-light">
                            <?php
                            echo htmlspecialchars(
                                date("M d, Y - H:i", strtotime($aircraft['created_at']))
                            );
                            ?>
                        </div>

                    </div>


                </div>


                <div class="d-flex gap-2 mt-4">

                    <?php if ($canManage): ?>

                        <a
                            href="edit.php?id=<?php echo $aircraft['aircraft_id']; ?>"
                            class="btn btn-gold"
                        >
                            <i class="bi bi-pencil"></i>
                            Edit Aircraft
                        </a>

                    <?php endif; ?>


                    <a href="index.php" class="btn btn-navy">
                        Back to List
                    </a>

                </div>


            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
