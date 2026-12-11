
<?php

$pageTitle = "Add Aircraft";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff']);


// Variables

$registrationNumber = '';
$manufacturer = '';
$model = '';
$capacity = '';
$status = 'Active';

$error = '';


// Save aircraft

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $registrationNumber = trim($_POST['registration_number'] ?? '');
    $manufacturer = trim($_POST['manufacturer'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $capacity = trim($_POST['capacity'] ?? '');
    $status = $_POST['status'] ?? '';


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


            header("Location: index.php");
            exit;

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

        <a href="index.php" class="sidebar-link active">
            <i class="bi bi-airplane-engines"></i>
            Aircraft
        </a>

        <a href="../flights/index.php" class="sidebar-link">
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
                Add Aircraft
            </h1>

            <div class="page-subtitle">
                Register a new aircraft in the system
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
