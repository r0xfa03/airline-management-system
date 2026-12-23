
<?php

$pageTitle = "Add Aircraft";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";
require "../../includes/notifications.php";
require_login(['Admin', 'Operations Staff']);
$csrfToken = csrf_token();


// Variables

$registrationNumber = '';
$manufacturer = '';
$model = '';
$capacity = '';
$status = 'Active';

$error = '';


// Save aircraft

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf_token();

    $registrationNumber = $_POST['registration_number'] ?? '';
    $manufacturer = $_POST['manufacturer'] ?? '';
    $model = $_POST['model'] ?? '';
    $capacity = $_POST['capacity'] ?? '';
    $status = $_POST['status'] ?? '';

    foreach (
    [$registrationNumber, $manufacturer, $model, $capacity, $status]
    as $value
     ) {
        if (!is_string($value)) {
            http_response_code(400);
             exit("Invalid input.");
        }
    }

$registrationNumber = trim($registrationNumber);
$manufacturer = trim($manufacturer);
$model = trim($model);
$capacity = trim($capacity);
$status = trim($status);


    // Validate required fields

    if (
        $registrationNumber === '' ||
        $manufacturer === '' ||
        $model === '' ||
        $capacity === '' ||
        $status === ''
    ) {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($capacity, FILTER_VALIDATE_INT) || $capacity <= 0) {

        $error = "Capacity must be a positive whole number.";

    } elseif (!in_array($status, ['Active', 'Inactive', 'Under Maintenance'], true)) {

        $error = "Invalid aircraft status.";

    } else {

        // Check registration number

        $stmt = $conn->prepare("
            SELECT COUNT(*)
            FROM aircraft
            WHERE registration_number = :registration_number
        ");

        $stmt->execute([
            'registration_number' => $registrationNumber
        ]);

        $exists = $stmt->fetchColumn();


        if ($exists > 0) {

            $error = "This registration number already exists.";

        } else {

            // Insert aircraft

            $stmt = $conn->prepare("
                INSERT INTO aircraft
                (registration_number, manufacturer, model, capacity, status)
                VALUES
                (:registration_number, :manufacturer, :model, :capacity, :status)
            ");

            $stmt->execute([
                'registration_number' => $registrationNumber,
                'manufacturer' => $manufacturer,
                'model' => $model,
                'capacity' => $capacity,
                'status' => $status
            ]);
            // Send notification about the new aircraft

            send_notification_to_roles(
                $conn,
                ['Admin', 'Operations Staff'],
               'New Aircraft Added',
                "Aircraft $registrationNumber has been added."
             );


            header("Location: index.php");
            exit;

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
                    Aircraft Information
                </h2>

                <a href="index.php" class="btn btn-navy">
                    <i class="bi bi-arrow-left"></i>
                    Back to Aircraft
                </a>

            </div>


            <div class="section-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="create.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">


                    <div class="row g-3">


                        <div class="col-md-6">

                            <label class="form-label">
                                Registration Number
                            </label>

                            <input
                                type="text"
                                name="registration_number"
                                class="form-control"
                                placeholder="Example: JY-AVG"
                                value="<?php echo htmlspecialchars($registrationNumber); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Manufacturer
                            </label>

                            <input
                                type="text"
                                name="manufacturer"
                                class="form-control"
                                placeholder="Example: Airbus"
                                value="<?php echo htmlspecialchars($manufacturer); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Model
                            </label>

                            <input
                                type="text"
                                name="model"
                                class="form-control"
                                placeholder="Example: A320"
                                value="<?php echo htmlspecialchars($model); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Capacity
                            </label>

                            <input
                                type="number"
                                name="capacity"
                                class="form-control"
                                placeholder="Example: 180"
                                min="1"
                                step="1"
                                value="<?php echo htmlspecialchars($capacity); ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Status
                            </label>

                            <select name="status" class="form-select" required>

                                <option value="Active"
                                    <?php echo $status === 'Active' ? 'selected' : ''; ?>>
                                    Active
                                </option>

                                <option value="Inactive"
                                    <?php echo $status === 'Inactive' ? 'selected' : ''; ?>>
                                    Inactive
                                </option>

                                <option value="Under Maintenance"
                                    <?php echo $status === 'Under Maintenance' ? 'selected' : ''; ?>>
                                    Under Maintenance
                                </option>

                            </select>

                        </div>


                    </div>


                    <div class="d-flex gap-2 mt-4">

                        <button type="submit" class="btn btn-gold">
                            <i class="bi bi-check-circle"></i>
                            Save Aircraft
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
