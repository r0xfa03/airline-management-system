
<?php

$pageTitle = "Operations Dashboard";
$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";

require_login(['Admin', 'Operations Staff']);


// Get dashboard statistics

$stmt = $conn->query("SELECT COUNT(*) FROM aircraft");
$totalAircraft = $stmt->fetchColumn();


$stmt = $conn->query("SELECT COUNT(*) FROM flights");
$totalFlights = $stmt->fetchColumn();


$stmt = $conn->query("SELECT COUNT(*) FROM flights WHERE status = 'Delayed'");
$delayedFlights = $stmt->fetchColumn();


$stmt = $conn->query("SELECT COUNT(*) FROM aircraft WHERE status = 'Under Maintenance'");
$aircraftUnderMaintenance = $stmt->fetchColumn();


// Get upcoming flights

$stmt = $conn->prepare("
    SELECT
        flights.flight_number,
        aircraft.registration_number,
        flights.departure_airport,
        flights.arrival_airport,
        flights.departure_time,
        flights.status
    FROM flights
    INNER JOIN aircraft
        ON flights.aircraft_id = aircraft.aircraft_id
    WHERE flights.departure_time >= NOW()
    AND flights.status IN ('Scheduled', 'Delayed')
    ORDER BY flights.departure_time ASC
    LIMIT 5
");

$stmt->execute();
$upcomingFlights = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php require "../includes/header.php"; ?>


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

        <a href="index.php" class="sidebar-link active">
            <i class="bi bi-grid-1x2-fill"></i>
            Dashboard
        </a>


        <div class="menu-title">Operations</div>

        <a href="aircraft/index.php" class="sidebar-link">
            <i class="bi bi-airplane-engines"></i>
            Aircraft
        </a>

        <a href="flights/index.php" class="sidebar-link">
            <i class="bi bi-calendar3"></i>
            Flights
        </a>


        <div class="menu-title">Other</div>

        <a href="../admin/dashboard.php" class="sidebar-link">
            <i class="bi bi-house"></i>
            Admin Dashboard
        </a>

        <a href="../logout.php" class="sidebar-link">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>

    </div>

</aside>


<div class="main-wrapper">

    <nav class="top-navbar">

        <div>
            <h1 class="page-title">Operations Dashboard</h1>

            <div class="page-subtitle">
                Aircraft and Flight Management Overview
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


        <!-- Welcome -->

        <div class="welcome-card">

            <h2>
                Welcome to Operations Management ✈️
            </h2>

            <p>
                Manage aircraft and flights from one place.
                Here is your current operations overview.
            </p>

        </div>


        <!-- Statistics -->

        <div class="row g-4 mb-4">


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-airplane"></i>
                    </div>

                    <div class="stat-title">
                        Total Aircraft
                    </div>

                    <div class="stat-number">
                        <?php echo $totalAircraft; ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-calendar-event"></i>
                    </div>

                    <div class="stat-title">
                        Total Flights
                    </div>

                    <div class="stat-number">
                        <?php echo $totalFlights; ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>

                    <div class="stat-title">
                        Delayed Flights
                    </div>

                    <div class="stat-number">
                        <?php echo $delayedFlights; ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-tools"></i>
                    </div>

                    <div class="stat-title">
                        Aircraft Under Maintenance
                    </div>

                    <div class="stat-number">
                        <?php echo $aircraftUnderMaintenance; ?>
                    </div>

                </div>

            </div>


        </div>


        <!-- Quick Actions -->

        <div class="section-card mb-4">

            <div class="section-header">

                <h2 class="section-title">
                    Quick Actions
                </h2>

            </div>

            <div class="section-body">

                <div class="d-flex flex-wrap gap-3">

                    <a href="aircraft/create.php" class="btn btn-gold">
                        <i class="bi bi-plus-circle"></i>
                        Add Aircraft
                    </a>

                    <a href="flights/create.php" class="btn btn-navy">
                        <i class="bi bi-plus-circle"></i>
                        Schedule Flight
                    </a>

                </div>

            </div>

        </div>


        <!-- Upcoming Flights -->

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Upcoming Flights
                </h2>

                <a href="flights/index.php" class="btn btn-gold btn-sm">
                    View All
                </a>

            </div>


            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>
                            <th>Flight</th>
                            <th>Aircraft</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Departure</th>
                            <th>Status</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (count($upcomingFlights) > 0): ?>

                            <?php foreach ($upcomingFlights as $flight): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($flight['flight_number']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($flight['registration_number']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($flight['departure_airport']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($flight['arrival_airport']); ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo date(
                                            "M d, Y - H:i",
                                            strtotime($flight['departure_time'])
                                        );
                                        ?>
                                    </td>

                                    <td>

                                        <?php if ($flight['status'] === 'Delayed'): ?>

                                            <span class="status-badge status-warning">
                                                Delayed
                                            </span>

                                        <?php else: ?>

                                            <span class="status-badge status-active">
                                                Scheduled
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center">
                                    No upcoming flights found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


    </main>


    <?php require "../includes/footer.php"; ?>

</div>
