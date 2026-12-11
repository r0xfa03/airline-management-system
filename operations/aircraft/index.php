
<?php

$pageTitle = "Aircraft Management";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);


// Check if the user can manage aircraft

$canManage = in_array($_SESSION['role'], ['Admin', 'Operations Staff']);


// Search and filter

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';


// Get aircraft records

$sql = "SELECT * FROM aircraft WHERE 1=1";
$params = [];

if ($search !== '') {

    $sql .= " AND (
        registration_number LIKE :search
        OR manufacturer LIKE :search
        OR model LIKE :search
    )";

    $params['search'] = "%$search%";
}


$allowedStatuses = ['Active', 'Inactive', 'Under Maintenance'];

if (in_array($status, $allowedStatuses, true)) {

    $sql .= " AND status = :status";
    $params['status'] = $status;

}


$sql .= " ORDER BY aircraft_id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$aircraftList = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                Aircraft Management
            </h1>

            <div class="page-subtitle">
                View and manage airline aircraft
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


        <!-- Page Header -->

        <div class="section-card mb-4">

            <div class="section-header">

                <h2 class="section-title">
                    Aircraft List
                </h2>

                <?php if ($canManage): ?>

                    <a href="create.php" class="btn btn-gold">
                        <i class="bi bi-plus-circle"></i>
                        Add Aircraft
                    </a>

                <?php endif; ?>

            </div>


            <!-- Search and Filter -->

            <div class="section-body">

                <form method="GET" action="index.php">

                    <div class="row g-3 align-items-end">

                        <div class="col-md-6">

                            <label class="form-label">
                                Search Aircraft
                            </label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Registration, manufacturer or model"
                                value="<?php echo htmlspecialchars($search); ?>"
                            >

                        </div>


                        <div class="col-md-4">

                            <label class="form-label">
                                Filter by Status
                            </label>

                            <select name="status" class="form-select">

                                <option value="">All Statuses</option>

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


                        <div class="col-md-2">

                            <button type="submit" class="btn btn-navy w-100">
                                <i class="bi bi-search"></i>
                                Search
                            </button>

                        </div>

                    </div>

                </form>

            </div>


            <!-- Aircraft Table -->

            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Registration</th>
                            <th>Manufacturer</th>
                            <th>Model</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (count($aircraftList) > 0): ?>

                            <?php foreach ($aircraftList as $aircraft): ?>

                                <tr>

                                    <td>
                                        <?php echo $aircraft['aircraft_id']; ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($aircraft['registration_number']); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($aircraft['manufacturer']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($aircraft['model']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($aircraft['capacity']); ?>
                                    </td>

                                    <td>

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

                                    </td>


                                    <td>

                                        <a
                                            href="details.php?id=<?php echo $aircraft['aircraft_id']; ?>"
                                            class="btn btn-sm btn-navy"
                                        >
                                            <i class="bi bi-eye"></i>
                                            View
                                        </a>


                                        <?php if ($canManage): ?>

                                             <a
                                                  href="edit.php?id=<?php echo $aircraft['aircraft_id']; ?>"
                                                  class="btn btn-sm btn-gold"
                                             >
                                                 <i class="bi bi-pencil"></i>
                                                   Edit
                                             </a>

                                             <a
                                                 href="delete.php?id=<?php echo $aircraft['aircraft_id']; ?>"
                                                  class="btn btn-sm btn-danger"
                                                onclick="return confirm('Are you sure you want to delete this aircraft?');"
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

                                <td colspan="7" class="text-center">
                                    No aircraft found.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <div class="section-body">

                <span class="text-muted">
                    Total Aircraft Found:
                    <strong><?php echo count($aircraftList); ?></strong>
                </span>

            </div>

        </div>


    </main>


    <?php require "../../includes/footer.php"; ?>

</div>
