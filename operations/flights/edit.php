
<?php

$pageTitle = "Edit Flight";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";
require "../../includes/notifications.php";

require_login(['Admin', 'Operations Staff']);

$csrfToken = csrf_token();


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
$oldStatus = $flight['status'];

// Update flight

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

       $flightNumber = $_POST['flight_number'] ?? '';
       $aircraftId = $_POST['aircraft_id'] ?? '';
       $departureAirport = $_POST['departure_airport'] ?? '';
       $arrivalAirport = $_POST['arrival_airport'] ?? '';
       $departureTime = $_POST['departure_time'] ?? '';
       $arrivalTime = $_POST['arrival_time'] ?? '';
       $status = $_POST['status'] ?? '';

       foreach (
        [
            $flightNumber,
            $aircraftId,
            $departureAirport,
            $arrivalAirport,
            $departureTime,
            $arrivalTime,
            $status
        ] as $value
       ) {
            if (!is_string($value)) {
                http_response_code(400);
                exit("Invalid input.");
            }
         }

     $flightNumber = trim($flightNumber);
     $aircraftId = trim($aircraftId);
     $departureAirport = strtoupper(trim($departureAirport));
     $arrivalAirport = strtoupper(trim($arrivalAirport));
     $departureTime = trim($departureTime);
     $arrivalTime = trim($arrivalTime);
     $status = trim($status);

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
        !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $departureTime) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $arrivalTime) ||
        !checkdate(
            (int) substr($departureTime, 5, 2),
            (int) substr($departureTime, 8, 2),
            (int) substr($departureTime, 0, 4)
        ) ||
        !checkdate(
            (int) substr($arrivalTime, 5, 2),
            (int) substr($arrivalTime, 8, 2),
            (int) substr($arrivalTime, 0, 4)
        ) ||
        (int) substr($departureTime, 11, 2) > 23 ||
        (int) substr($departureTime, 14, 2) > 59 ||
        (int) substr($arrivalTime, 11, 2) > 23 ||
        (int) substr($arrivalTime, 14, 2) > 59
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

                // Send notification about the flight update

                 if ($oldStatus !== 'Cancelled' && $status === 'Cancelled') {

                        send_notification_to_roles(
                             $conn,
                             ['Admin', 'Operations Staff'],
                            'Flight Cancelled',
                            "Flight $flightNumber from $departureAirport to $arrivalAirport has been cancelled."
                        );

                 } else {

                         send_notification_to_roles(
                              $conn,
                              ['Admin', 'Operations Staff'],
                              'Flight Updated',
                               "Flight $flightNumber from $departureAirport to $arrivalAirport has been updated."
                         );

                 }


                header("Location: details.php?id=" . $flightId);
                exit;

            }

        }

    }

}

?>

<?php require "../../includes/header.php"; ?>
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>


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
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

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
