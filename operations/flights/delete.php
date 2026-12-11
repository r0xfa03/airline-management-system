
<?php

$pageTitle = "Delete Flight";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff']);


// Get flight ID

$flightId = $_GET['id'] ?? '';

if (!filter_var($flightId, FILTER_VALIDATE_INT) || $flightId <= 0) {
    header("Location: index.php");
    exit;
}


// Get flight details

$stmt = $conn->prepare("
    SELECT
        flights.*,
        aircraft.registration_number
    FROM flights
    INNER JOIN aircraft
        ON flights.aircraft_id = aircraft.aircraft_id
    WHERE flights.flight_id = :flight_id
");

$stmt->execute([
    'flight_id' => $flightId
]);

$flight = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$flight) {
    header("Location: index.php");
    exit;
}


// Delete flight

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $conn->prepare("
        DELETE FROM flights
        WHERE flight_id = :flight_id
    ");

    $stmt->execute([
        'flight_id' => $flightId
    ]);

    header("Location: index.php");
    exit;

}

?>

<?php require "../../includes/header.php"; ?>


<aside class="sidebar">

    <div class="sidebar-brand">

        <div class="logo-icon">
            <i class="bi bi-airplane"></i>
        </div>

        <div>
            <div class="logo-text">AIRVAULT</div>
            <span class="logo-subtitle">AIRLINE SYSTEM</span>
        </div>

    </div>


    <div class="sidebar-menu">

        <div class="menu-title">Main</div>

        <a href="../index.php" class="sidebar-link">
            <i class="bi bi-grid-1x2-fill"></i>
            Dashboard
        </a>


        <div class="menu-title">Operations</div>

        <a href="../aircraft/index.php" class="sidebar-link">
            <i class="bi bi-airplane-engines"></i>
            Aircraft
        </a>

        <a href="index.php" class="sidebar-link active">
            <i class="bi bi-calendar3"></i>
            Flights
        </a>


        <div class="menu-title">Other</div>

        <a href="../../admin/dashboard.php" class="sidebar-link">
            <i class="bi bi-house"></i>
            Admin Dashboard
        </a>

        <a href="../../logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>

    </div>

</aside>


<div class="main-wrapper">

    <nav class="top-navbar">

        <div>

            <h1 class="page-title">
                Delete Flight
            </h1>

            <div class="page-subtitle">
                Remove a flight from the system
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
                    Confirm Flight Deletion
                </h2>

            </div>


            <div class="section-body">


                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-triangle"></i>

                    Are you sure you want to delete this flight?

                    This action cannot be undone.

                </div>


                <div class="row g-3">


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Flight Number
                        </label>

                        <h5>
                            <?php echo htmlspecialchars($flight['flight_number']); ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Aircraft
                        </label>

                        <h5>
                            <?php echo htmlspecialchars($flight['registration_number']); ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Departure
                        </label>

                        <h5>
                            <?php echo htmlspecialchars($flight['departure_airport']); ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Arrival
                        </label>

                        <h5>
                            <?php echo htmlspecialchars($flight['arrival_airport']); ?>
                        </h5>

                    </div>


                </div>


                <form method="POST" action="delete.php?id=<?php echo $flightId; ?>">

                    <div class="d-flex gap-2 mt-4">

                        <button
                            type="submit"
                            class="btn btn-danger"
                            onclick="return confirm('Are you sure you want to delete this flight?');"
                        >
                            <i class="bi bi-trash"></i>
                            Yes, Delete Flight
                        </button>


                        <a href="index.php" class="btn btn-navy">
                            Cancel
                        </a>

                    </div>

                </form>


            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
