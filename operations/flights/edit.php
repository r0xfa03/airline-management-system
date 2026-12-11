
<?php

$pageTitle = "Edit Flight";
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


// Get current flight

$stmt = $conn->prepare("
    SELECT *
    FROM flights
    WHERE flight_id = :flight_id
");

$stmt->execute([
    'flight_id' => $flightId
]);

$flight = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$flight) {
    header("Location: index.php");
    exit;
}


// Get aircraft list

$stmt = $conn->prepare("
    SELECT aircraft_id, registration_number, manufacturer, model, status
    FROM aircraft
    WHERE status = 'Active' OR aircraft_id = :current_aircraft
    ORDER BY registration_number ASC
");

$stmt->execute([
    'current_aircraft' => $flight['aircraft_id']
]);

$aircraftList = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Form values

$flightNumber = $flight['flight_number'];
$aircraftId = $flight['aircraft_id'];
$departureAirport = $flight['departure_airport'];
$arrivalAirport = $flight['arrival_airport'];
$departureTime = date('Y-m-d\TH:i', strtotime($flight['departure_time']));
$arrivalTime = date('Y-m-d\TH:i', strtotime($flight['arrival_time']));
$status = $flight['status'];

$error = '';


// Update flight

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $flightNumber = trim($_POST['flight_number'] ?? '');
    $aircraftId = $_POST['aircraft_id'] ?? '';
    $departureAirport = strtoupper(trim($_POST['departure_airport'] ?? ''));
    $arrivalAirport = strtoupper(trim($_POST['arrival_airport'] ?? ''));
    $departureTime = $_POST['departure_time'] ?? '';
    $arrivalTime = $_POST['arrival_time'] ?? '';
    $status = $_POST['status'] ?? '';


    if (
        $flightNumber === '' ||
        $aircraftId === '' ||
        $departureAirport === '' ||
        $arrivalAirport === '' ||
        $departureTime === '' ||
        $arrivalTime === '' ||
        $status === ''
    ) {

        $error = "Please fill in all fields.";

    } elseif (
        !filter_var($aircraftId, FILTER_VALIDATE_INT) ||
        $aircraftId <= 0
    ) {

        $error = "Please select a valid aircraft.";

    } elseif (!in_array($status, ['Scheduled', 'Delayed', 'Cancelled', 'Completed'], true)) {

        $error = "Invalid flight status.";

    } elseif (!preg_match('/^[A-Za-z0-9-]+$/', $flightNumber)) {

        $error = "Flight number can contain only letters, numbers and hyphens.";

    } elseif (
        !preg_match('/^[A-Z]{3}$/', $departureAirport) ||
        !preg_match('/^[A-Z]{3}$/', $arrivalAirport)
    ) {

        $error = "Airport codes must contain exactly three letters.";

    } elseif ($departureAirport === $arrivalAirport) {

        $error = "Departure and arrival airports must be different.";

    } elseif (
        strtotime($departureTime) === false ||
        strtotime($arrivalTime) === false
    ) {

        $error = "Please enter valid departure and arrival times.";

    } elseif (strtotime($arrivalTime) <= strtotime($departureTime)) {

        $error = "Arrival time must be after departure time.";

    } else {

        // Check aircraft availability

        $stmt = $conn->prepare("
            SELECT status
            FROM aircraft
            WHERE aircraft_id = :aircraft_id
        ");

        $stmt->execute([
            'aircraft_id' => $aircraftId
        ]);

        $selectedAircraftStatus = $stmt->fetchColumn();


        if ($selectedAircraftStatus === false) {

            $error = "Selected aircraft does not exist.";

        } elseif (
            $selectedAircraftStatus !== 'Active' &&
            (int) $aircraftId !== (int) $flight['aircraft_id']
        ) {

            $error = "Please select an active aircraft.";

        } else {

            // Check duplicate flight number

            $stmt = $conn->prepare("
                SELECT COUNT(*)
                FROM flights
                WHERE flight_number = :flight_number
                AND flight_id != :flight_id
            ");

            $stmt->execute([
                'flight_number' => $flightNumber,
                'flight_id' => $flightId
            ]);

            $flightExists = $stmt->fetchColumn();


            if ($flightExists > 0) {

                $error = "This flight number already exists.";

            } else {

                // Update flight

                $stmt = $conn->prepare("
                    UPDATE flights
                    SET
                        flight_number = :flight_number,
                        aircraft_id = :aircraft_id,
                        departure_airport = :departure_airport,
                        arrival_airport = :arrival_airport,
                        departure_time = :departure_time,
                        arrival_time = :arrival_time,
                        status = :status
                    WHERE flight_id = :flight_id
                ");

                $stmt->execute([
                    'flight_number' => $flightNumber,
                    'aircraft_id' => $aircraftId,
                    'departure_airport' => $departureAirport,
                    'arrival_airport' => $arrivalAirport,
                    'departure_time' => str_replace('T', ' ', $departureTime),
                    'arrival_time' => str_replace('T', ' ', $arrivalTime),
                    'status' => $status,
                    'flight_id' => $flightId
                ]);


                header("Location: details.php?id=" . $flightId);
                exit;

            }

        }

    }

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
                Edit Flight
            </h1>

            <div class="page-subtitle">
                Update flight information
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
                    Edit Flight Information
                </h2>

                <a href="details.php?id=<?php echo $flightId; ?>" class="btn btn-navy">
                    <i class="bi bi-arrow-left"></i>
                    Back to Details
                </a>

            </div>


            <div class="section-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="edit.php?id=<?php echo $flightId; ?>">

                    <div class="row g-3">


                        <div class="col-md-6">

                            <label class="form-label">
                                Flight Number
                            </label>

                            <input
                                type="text"
                                name="flight_number"
                                class="form-control"
                                value="<?php echo htmlspecialchars($flightNumber); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Aircraft
                            </label>

                            <select name="aircraft_id" class="form-select" required>

                                <?php foreach ($aircraftList as $aircraft): ?>

                                    <option
                                        value="<?php echo $aircraft['aircraft_id']; ?>"
                                        <?php echo (string) $aircraftId === (string) $aircraft['aircraft_id'] ? 'selected' : ''; ?>
                                    >
                                        <?php
                                        echo htmlspecialchars(
                                            $aircraft['registration_number'] . ' - ' .
                                            $aircraft['manufacturer'] . ' ' .
                                            $aircraft['model'] .
                                            ($aircraft['status'] !== 'Active' ? ' (Not Active)' : '')
                                        );
                                        ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Departure Airport
                            </label>

                            <input
                                type="text"
                                name="departure_airport"
                                class="form-control"
                                maxlength="3"
                                value="<?php echo htmlspecialchars($departureAirport); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Arrival Airport
                            </label>

                            <input
                                type="text"
                                name="arrival_airport"
                                class="form-control"
                                maxlength="3"
                                value="<?php echo htmlspecialchars($arrivalAirport); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Departure Time
                            </label>

                            <input
                                type="datetime-local"
                                name="departure_time"
                                class="form-control"
                                value="<?php echo htmlspecialchars($departureTime); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Arrival Time
                            </label>

                            <input
                                type="datetime-local"
                                name="arrival_time"
                                class="form-control"
                                value="<?php echo htmlspecialchars($arrivalTime); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Flight Status
                            </label>

                            <select name="status" class="form-select" required>

                                <option value="Scheduled"
                                    <?php echo $status === 'Scheduled' ? 'selected' : ''; ?>>
                                    Scheduled
                                </option>

                                <option value="Delayed"
                                    <?php echo $status === 'Delayed' ? 'selected' : ''; ?>>
                                    Delayed
                                </option>

                                <option value="Cancelled"
                                    <?php echo $status === 'Cancelled' ? 'selected' : ''; ?>>
                                    Cancelled
                                </option>

                                <option value="Completed"
                                    <?php echo $status === 'Completed' ? 'selected' : ''; ?>>
                                    Completed
                                </option>

                            </select>

                        </div>


                    </div>


                    <div class="d-flex gap-2 mt-4">

                        <button type="submit" class="btn btn-gold">
                            <i class="bi bi-check-circle"></i>
                            Update Flight
                        </button>

                        <a href="details.php?id=<?php echo $flightId; ?>" class="btn btn-navy">
                            Cancel
                        </a>

                    </div>


                </form>


            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
