
<?php

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff']);


// Get aircraft ID

$aircraftId = $_GET['id'] ?? '';

if (!filter_var($aircraftId, FILTER_VALIDATE_INT) || $aircraftId <= 0) {
    header("Location: index.php");
    exit;
}


// Check if aircraft exists

$stmt = $conn->prepare("
    SELECT *
    FROM aircraft
    WHERE aircraft_id = :aircraft_id
");

$stmt->execute([
    'aircraft_id' => $aircraftId
]);

$aircraft = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$aircraft) {
    header("Location: index.php");
    exit;
}


// Check related flights

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM flights
    WHERE aircraft_id = :aircraft_id
");

$stmt->execute([
    'aircraft_id' => $aircraftId
]);

$flightCount = $stmt->fetchColumn();


// Check related maintenance records

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM maintenance
    WHERE aircraft_id = :aircraft_id
");

$stmt->execute([
    'aircraft_id' => $aircraftId
]);

$maintenanceCount = $stmt->fetchColumn();


// Delete aircraft if it has no related records

if ($flightCount > 0 || $maintenanceCount > 0) {

    $error = "This aircraft cannot be deleted because it has related flight or maintenance records.";

} else {

    $stmt = $conn->prepare("
        DELETE FROM aircraft
        WHERE aircraft_id = :aircraft_id
    ");

    $stmt->execute([
        'aircraft_id' => $aircraftId
    ]);

    header("Location: index.php");
    exit;

}

?>

<?php

$pageTitle = "Delete Aircraft";
$basePath = "../../";

require "../../includes/header.php";

?>
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <nav class="top-navbar">

        <div>

            <h1 class="page-title">
                Delete Aircraft
            </h1>

            <div class="page-subtitle">
                Aircraft deletion confirmation
            </div>

        </div>


        <div class="user-area">

            <div class="user-avatar">
                <?php
                $nameParts = explode(" ", $_SESSION['full_name'] ?? "User");
                echo strtoupper(substr($nameParts[0], 0, 1));
                ?>
            </div>

            <div>

                <div class="user-name">
                    <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>
                </div>

                <span class="user-role">
                    <?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?>
                </span>

            </div>

        </div>

    </nav>


    <main class="content">

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Aircraft Deletion
                </h2>

                <a href="index.php" class="btn btn-navy">
                    <i class="bi bi-arrow-left"></i>
                    Back to Aircraft
                </a>

            </div>


            <div class="section-body">


                <?php if (isset($error)): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle"></i>

                        <?php echo htmlspecialchars($error); ?>

                    </div>


                    <a href="index.php" class="btn btn-navy">
                        Return to Aircraft List
                    </a>


                <?php endif; ?>


            </div>

        </div>

    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
