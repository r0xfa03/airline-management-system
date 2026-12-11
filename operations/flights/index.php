
<?php

$pageTitle = "Flight Management";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);


// Check user permissions

$canManage = in_array($_SESSION['role'], ['Admin', 'Operations Staff']);


// Search and filters

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$aircraftId = $_GET['aircraft_id'] ?? '';
$date = $_GET['date'] ?? '';


// Get aircraft for filter

$stmt = $conn->query("
    SELECT aircraft_id, registration_number
    FROM aircraft
    ORDER BY registration_number ASC
");

$aircraftList = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Get flights

$sql = "
    SELECT
        flights.*,
        aircraft.registration_number
    FROM flights
    INNER JOIN aircraft
        ON flights.aircraft_id = aircraft.aircraft_id
    WHERE 1=1
";

$params = [];


// Search by flight number or airports

if ($search !== '') {

    $sql .= "
        AND (
            flights.flight_number LIKE :search
            OR flights.departure_airport LIKE :search
            OR flights.arrival_airport LIKE :search
            OR aircraft.registration_number LIKE :search
        )
    ";

    $params['search'] = "%$search%";

}


// Filter by status

$allowedStatuses = ['Scheduled', 'Delayed', 'Cancelled', 'Completed'];

if (in_array($status, $allowedStatuses, true)) {

    $sql .= " AND flights.status = :status";
    $params['status'] = $status;

}


// Filter by aircraft

if (
    filter_var($aircraftId, FILTER_VALIDATE_INT) &&
    $aircraftId > 0
) {

    $sql .= " AND flights.aircraft_id = :aircraft_id";
    $params['aircraft_id'] = $aircraftId;

}


// Filter by departure date

if (
    $date !== '' &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) &&
    checkdate(
        (int) substr($date, 5, 2),
        (int) substr($date, 8, 2),
        (int) substr($date, 0, 4)
    )
) {

    $sql .= " AND DATE(flights.departure_time) = :date";
    $params['date'] = $date;

}


$sql .= " ORDER BY flights.departure_time DESC";


$stmt = $conn->prepare($sql);
$stmt->execute($params);

$flightsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                Flight Management
            </h1>

            <div class="page-subtitle">
                View and manage airline flights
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


        <div class="section-card mb-4">

            <div class="section-header">

                <h2 class="section-title">
                    Flights List
                </h2>

                <?php if ($canManage): ?>

                    <a href="create.php" class="btn btn-gold">
                        <i class="bi bi-plus-circle"></i>
                        Schedule Flight
                    </a>

                <?php endif; ?>

            </div>


            <!-- Search and Filters -->

            <div class="section-body">

                <form method="GET" action="index.php">

                    <div class="row g-3 align-items-end">


                        <div class="col-md-6">

                            <label class="form-label">
                                Search Flight
                            </label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Flight number, airport or aircraft"
                                value="<?php echo htmlspecialchars($search); ?>"
                            >

                        </div>


                        <div class="col-md-3">

                            <label class="form-label">
                                Flight Status
                            </label>

                            <select name="status" class="form-select">

                                <option value="">All Statuses</option>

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


                        <div class="col-md-3">

                            <label class="form-label">
                                Aircraft
                            </label>

                            <select name="aircraft_id" class="form-select">

                                <option value="">All Aircraft</option>

                                <?php foreach ($aircraftList as $aircraft): ?>

                                    <option
                                        value="<?php echo $aircraft['aircraft_id']; ?>"
                                        <?php echo (string) $aircraftId === (string) $aircraft['aircraft_id'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($aircraft['registration_number']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-3">

                            <label class="form-label">
                                Departure Date
                            </label>

                            <input
                                type="date"
                                name="date"
                                class="form-control"
                                value="<?php echo htmlspecialchars($date); ?>"
                            >

                        </div>


                        <div class="col-md-3">

                            <button type="submit" class="btn btn-navy w-100">
                                <i class="bi bi-search"></i>
                                Search
                            </button>

                        </div>


                        <div class="col-md-3">

                            <a href="index.php" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                Reset Filters
                            </a>

                        </div>


                    </div>

                </form>

            </div>


            <!-- Flights Table -->

            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Flight Number</th>
                            <th>Aircraft</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Departure</th>
                            <th>Arrival</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (count($flightsList) > 0): ?>

                            <?php foreach ($flightsList as $flight): ?>

                                <tr>

                                    <td>
                                        <?php echo $flight['flight_id']; ?>
                                    </td>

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
                                        <?php
                                        echo date(
                                            "M d, Y - H:i",
                                            strtotime($flight['arrival_time'])
                                        );
                                        ?>
                                    </td>


                                    <td>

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

                                    </td>


                                    
                                    <td style="white-space: nowrap;">

                                         <a
                                              href="details.php?id=<?php echo $flight['flight_id']; ?>"
                                              class="btn btn-sm btn-navy"
                                         >
                                              <i class="bi bi-eye"></i>
                                                     View
                                         </a>

                                         <?php if ($canManage): ?>

                                             <a
                                                   href="edit.php?id=<?php echo $flight['flight_id']; ?>"
                                                   class="btn btn-sm btn-gold"
                                             >
                                                   <i class="bi bi-pencil"></i>
                                                       Edit
                                             </a>

                                             <a
                                                    href="delete.php?id=<?php echo $flight['flight_id']; ?>"
                                                    class="btn btn-sm btn-danger"
                                             >
                                                   <i class="bi bi-trash"></i>
                                                       Delete
                                             </a>

                                         <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="9" class="text-center">
                                    No flights found.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <div class="section-body">

                <span class="text-muted">
                    Total Flights Found:
                    <strong><?php echo count($flightsList); ?></strong>
                </span>

            </div>


        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
