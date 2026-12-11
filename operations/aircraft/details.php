
<?php

$pageTitle = "Aircraft Details";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);


// Get aircraft ID

$aircraftId = $_GET['id'] ?? '';


// Validate ID

if (!filter_var($aircraftId, FILTER_VALIDATE_INT) || $aircraftId <= 0) {
    header("Location: index.php");
    exit;
}


// Get aircraft information

$stmt = $conn->prepare("
    SELECT *
    FROM aircraft
    WHERE aircraft_id = :aircraft_id
");

$stmt->execute([
    'aircraft_id' => $aircraftId
]);

$aircraft = $stmt->fetch(PDO::FETCH_ASSOC);


// Check if aircraft exists

if (!$aircraft) {
    header("Location: index.php");
    exit;
}


// Check user permission

$canManage = in_array($_SESSION['role'], ['Admin', 'Operations Staff']);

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
                Aircraft Details
            </h1>

            <div class="page-subtitle">
                View complete aircraft information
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


                <div class="row g-4">


                    <div class="col-md-6">

                        <label class="form-label">
                            Aircraft ID
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['aircraft_id']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Registration Number
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['registration_number']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Manufacturer
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['manufacturer']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Model
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['model']); ?>
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Capacity
                        </label>

                        <div class="form-control bg-light">
                            <?php echo htmlspecialchars($aircraft['capacity']); ?> Passengers
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Status
                        </label>

                        <div class="mt-2">

                            <?php if ($aircraft['status'] === 'Active'): ?>

                                <span class="status-badge status-active">
                                    Active
                                </span>

                            <?php elseif ($aircraft['status'] === 'Under Maintenance'): ?>

                                <span class="status-badge status-warning">
                                    Under Maintenance
                                </span>

                            <?php else: ?>

                                <span class="status-badge status-danger">
                                    Inactive
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Created At
                        </label>

                        <div class="form-control bg-light">
                            <?php
                            echo htmlspecialchars(
                                date("M d, Y - H:i", strtotime($aircraft['created_at']))
                            );
                            ?>
                        </div>

                    </div>


                </div>


                <div class="d-flex gap-2 mt-4">

                    <?php if ($canManage): ?>

                        <a
                            href="edit.php?id=<?php echo $aircraft['aircraft_id']; ?>"
                            class="btn btn-gold"
                        >
                            <i class="bi bi-pencil"></i>
                            Edit Aircraft
                        </a>

                    <?php endif; ?>


                    <a href="index.php" class="btn btn-navy">
                        Back to List
                    </a>

                </div>


            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
