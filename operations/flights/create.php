
<?php

$pageTitle = "Schedule Flight";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff']);


// Form values

$flightNumber = '';
$aircraftId = '';
$departureAirport = '';
$arrivalAirport = '';
$departureTime = '';
$arrivalTime = '';
$status = 'Scheduled';

$error = '';


// Get active aircraft only

$stmt = $conn->query("
    SELECT aircraft_id, registration_number, manufacturer, model
    FROM aircraft
    WHERE status = 'Active'
    ORDER BY registration_number ASC
");

$aircraftList = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Save flight

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $flightNumber = trim($_POST['flight_number'] ?? '');
    $aircraftId = $_POST['aircraft_id'] ?? '';
    $departureAirport = strtoupper(trim($_POST['departure_airport'] ?? ''));
    $arrivalAirport = strtoupper(trim($_POST['arrival_airport'] ?? ''));
    $departureTime = $_POST['departure_time'] ?? '';
    $arrivalTime = $_POST['arrival_time'] ?? '';
    $status = $_POST['status'] ?? '';


    // Validate required fields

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

        // Check if aircraft exists and is active

        $stmt = $conn->prepare("
            SELECT COUNT(*)
            FROM aircraft
            WHERE aircraft_id = :aircraft_id
            AND status = 'Active'
        ");

        $stmt->execute([
            'aircraft_id' => $aircraftId
        ]);

        $aircraftExists = $stmt->fetchColumn();


        if ($aircraftExists == 0) {

            $error = "Selected aircraft is not available.";

        } else {

            // Check duplicate flight number

            $stmt = $conn->prepare("
                SELECT COUNT(*)
                FROM flights
                WHERE flight_number = :flight_number
            ");

            $stmt->execute([
                'flight_number' => $flightNumber
            ]);

            $flightExists = $stmt->fetchColumn();


            if ($flightExists > 0) {

                $error = "This flight number already exists.";

            } else {

                // Insert new flight

                $stmt = $conn->prepare("
                    INSERT INTO flights
                    (
                        flight_number,
                        aircraft_id,
                        departure_airport,
                        arrival_airport,
                        departure_time,
                        arrival_time,
                        status,
                        created_by
                    )
                    VALUES
                    (
                        :flight_number,
                        :aircraft_id,
                        :departure_airport,
                        :arrival_airport,
                        :departure_time,
                        :arrival_time,
                        :status,
                        :created_by
                    )
                ");

                $stmt->execute([
                    'flight_number' => $flightNumber,
                    'aircraft_id' => $aircraftId,
                    'departure_airport' => $departureAirport,
                    'arrival_airport' => $arrivalAirport,
                    'departure_time' => str_replace('T', ' ', $departureTime),
                    'arrival_time' => str_replace('T', ' ', $arrivalTime),
                    'status' => $status,
                    'created_by' => $_SESSION['user_id']
                ]);


                header("Location: index.php");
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
                Schedule New Flight
            </h1>

            <div class="page-subtitle">
                Create and schedule a new airline flight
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


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>

                <?php endif; ?>


                <?php if (count($aircraftList) === 0): ?>

                    <div class="alert alert-warning">
                        No active aircraft are available for scheduling.
                    </div>

                <?php else: ?>


                    <form method="POST" action="create.php">


                        <div class="row g-3">


                            <div class="col-md-6">

                                <label class="form-label">
                                    Flight Number
                                </label>

                                <input
                                    type="text"
                                    name="flight_number"
                                    class="form-control"
                                    placeholder="Example: AV701"
                                    value="<?php echo htmlspecialchars($flightNumber); ?>"
                                    required
                                >

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Aircraft
                                </label>

                                <select name="aircraft_id" class="form-select" required>

                                    <option value="">
                                        Select Aircraft
                                    </option>

                                    <?php foreach ($aircraftList as $aircraft): ?>

                                        <option
                                            value="<?php echo $aircraft['aircraft_id']; ?>"
                                            <?php echo (string) $aircraftId === (string) $aircraft['aircraft_id'] ? 'selected' : ''; ?>
                                        >
                                            <?php
                                            echo htmlspecialchars(
                                                $aircraft['registration_number'] . ' - ' .
                                                $aircraft['manufacturer'] . ' ' .
                                                $aircraft['model']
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
                                    placeholder="Example: AMM"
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
                                    placeholder="Example: DXB"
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
                                Save Flight
                            </button>

                            <a href="index.php" class="btn btn-navy">
                                Cancel
                            </a>

                        </div>


                    </form>

                <?php endif; ?>


            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
