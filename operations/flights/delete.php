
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
if ($_SERVER['REQUEST_METHOD'] !== 'GET' &&
    $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

   // Delete flight

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf_token();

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
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>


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
                    <input type="hidden" name="flight_id" value="<?php echo $flightId; ?>">

                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">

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
