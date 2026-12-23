
<?php

$pageTitle = "Aircraft Management";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(['Admin', 'Operations Staff', 'Maintenance Staff']);
$csrfToken = csrf_token();


// Check if the user can manage aircraft

$canManage = in_array($_SESSION['role'], ['Admin', 'Operations Staff']);


// Search and filter

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

if (!is_string($search) || !is_string($status)) {
    http_response_code(400);
    exit("Invalid filter input.");
}

$search = trim($search);

$allowedStatuses = [
    'Active',
    'Inactive',
    'Under Maintenance'
];

if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    exit("Invalid filter value.");
}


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
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>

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

                                             <form method="POST" action="delete.php" style="display: inline;"
                                                     onsubmit="return confirm('Are you sure you want to delete this aircraft?');">

                                                     <input type="hidden" name="aircraft_id"
                                                               value="<?php echo $aircraft['aircraft_id']; ?>">

                                                     <input type="hidden" name="csrf_token"
                                                                 value="<?php echo htmlspecialchars($csrfToken); ?>">

                                                     <button type="submit" class="btn btn-sm btn-danger">
                                                                      <i class="bi bi-trash"></i>
                                                                               Delete
                                                     </button>

                                             </form>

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
