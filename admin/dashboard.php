<?php

$pageTitle = "Dashboard";

$pageSubtitle = "Airline Operations Overview";

$basePath = "../";

require "../config/db.php";

require "../includes/auth.php";
require_login(["Admin"]);
// Dashboard statistics

$totalAircraft = $conn->query(
    "SELECT COUNT(*) FROM aircraft"
)->fetchColumn();


$totalFlights = $conn->query(
    "SELECT COUNT(*) FROM flights"
)->fetchColumn();


$totalMaintenance = $conn->query(
    "SELECT COUNT(*) FROM maintenance"
)->fetchColumn();


$totalUsers = $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();


// Get current employee name

$fullName = $_SESSION["full_name"] ?? "Admin";

$firstName = explode(" ", trim($fullName))[0];


// Get upcoming flights

$stmt = $conn->query(
    "SELECT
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

     LIMIT 5"
);

$upcomingFlights = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php require "../includes/header.php"; ?>

<?php require "../includes/sidebar.php"; ?>


<div class="main-wrapper">

   <?php require "../includes/navbar.php"; ?>

    <main class="content">


        <!-- Welcome -->

        <div class="welcome-card">

            <h2>
                Welcome back,
                <?= htmlspecialchars($firstName, ENT_QUOTES, "UTF-8") ?>
                            ✈️
            </h2>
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
                       <?= (int)$totalAircraft ?>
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
                        <?= (int)$totalFlights ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-tools"></i>

                    </div>

                    <div class="stat-title">
                        Maintenance Issues
                    </div>

                    <div class="stat-number">
                        <?= (int)$totalMaintenance ?>
                    </div>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-people"></i>

                    </div>

                    <div class="stat-title">
                        System Users
                    </div>

                    <div class="stat-number">
                        <?= (int)$totalUsers ?>
                    </div>

                </div>

            </div>


        </div>


        <!-- Upcoming Flights -->

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    Upcoming Flights
                </h2>

                <a href="../operations/flights/index.php"
                   class="btn btn-gold btn-sm">

                    View All

                </a>

            </div>


            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>

                            <th>
                                Flight
                            </th>

                            <th>
                                Aircraft
                            </th>

                            <th>
                                From
                            </th>

                            <th>
                                To
                            </th>

                            <th>
                                Departure
                            </th>

                            <th>
                                Status
                            </th>

                        </tr>

                    </thead>


                                                    <tbody>

                                    <?php foreach ($upcomingFlights as $flight): ?>

                                        <tr>

                                            <td>
                                                <strong>
                                                    <?= htmlspecialchars($flight["flight_number"]) ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($flight["registration_number"]) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($flight["departure_airport"]) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($flight["arrival_airport"]) ?>
                                            </td>

                                            <td>
                                                <?= date(
                                                    "d M Y, H:i",
                                                    strtotime($flight["departure_time"])
                                                ) ?>
                                            </td>

                                            <td>

                                                <span class="status-badge <?= 
                                                    $flight["status"] === "Delayed"
                                                    ? "status-warning"
                                                    : "status-active"
                                                ?>">

                                                    <?= htmlspecialchars($flight["status"]) ?>

                                                </span>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>


                                    <?php if (empty($upcomingFlights)): ?>

                                        <tr>

                                            <td colspan="6" class="text-center text-muted py-4">

                                                No upcoming flights found.

                                            </td>

                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                </table>

            </div>

        </div>


    </main>
</div>

    <?php require "../includes/footer.php"; ?>

