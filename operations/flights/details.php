
<?php

$pageTitle = "Flight Details";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);


// Check permissions

$canManage = in_array($_SESSION['role'], ['Admin', 'Operations Staff']);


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
        aircraft.registration_number,
        aircraft.manufacturer,
        aircraft.model,
        users.full_name AS created_by_name
    FROM flights
    INNER JOIN aircraft
        ON flights.aircraft_id = aircraft.aircraft_id
    LEFT JOIN users
        ON flights.created_by = users.user_id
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
                Flight Details
            </h1>

            <div class="page-subtitle">
                View complete flight information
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
                    Flight Information
                </h2>

                <a href="index.php" class="btn btn-navy">
                    <i class="bi bi-arrow-left"></i>
                    Back to Flights
                </a>

            </div>


            <div class="section-body">


                <div class="row g-4">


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
                            <?php
                            echo htmlspecialchars(
                                $flight['registration_number'] . ' - ' .
                                $flight['manufacturer'] . ' ' .
                                $flight['model']
                            );
                            ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Departure Airport
                        </label>

                        <h5>
                            <?php echo htmlspecialchars($flight['departure_airport']); ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Arrival Airport
                        </label>

                        <h5>
                            <?php echo htmlspecialchars($flight['arrival_airport']); ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Departure Time
                        </label>

                        <h5>
                            <?php
                            echo date(
                                "M d, Y - H:i",
                                strtotime($flight['departure_time'])
                            );
                            ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Arrival Time
                        </label>

                        <h5>
                            <?php
                            echo date(
                                "M d, Y - H:i",
                                strtotime($flight['arrival_time'])
                            );
                            ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Flight Status
                        </label>

                        <div>

                            <?php if ($flight['status'] === 'Scheduled'): ?>

                                <span class="status-badge status-active">
                                    Scheduled
                                </span>

                            <?php elseif ($flight['status'] === 'Delayed'): ?>

                                <span class="status-badge status-warning">
                                    Delayed
                                </span>

                            <?php elseif ($flight['status'] === 'Cancelled'): ?>

                                <span class="status-badge status-danger">
                                    Cancelled
                                </span>

                            <?php else: ?>

                                <span class="status-badge status-info">
                                    Completed
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Created By
                        </label>

                        <h5>
                            <?php
                            echo htmlspecialchars(
                                $flight['created_by_name'] ?? 'Unknown'
                            );
                            ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Created At
                        </label>

                        <h5>
                            <?php
                            echo date(
                                "M d, Y - H:i",
                                strtotime($flight['created_at'])
                            );
                            ?>
                        </h5>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label text-muted">
                            Flight ID
                        </label>

                        <h5>
                            <?php echo $flight['flight_id']; ?>
                        </h5>

                    </div>


                </div>


                <div class="d-flex gap-2 mt-4">

                    <a href="index.php" class="btn btn-navy">
                        <i class="bi bi-arrow-left"></i>
                        Back to Flights
                    </a>


                    <?php if ($canManage): ?>

                        <a
                            href="edit.php?id=<?php echo $flight['flight_id']; ?>"
                            class="btn btn-gold"
                        >
                            <i class="bi bi-pencil"></i>
                            Edit Flight
                        </a>

                    <?php endif; ?>

                </div>


            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
