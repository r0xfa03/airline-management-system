<?php

$pageTitle = "User Details";
$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(["Admin"]);


// Escape HTML output

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// Validate user ID

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    http_response_code(400);
    exit("Invalid user ID.");

}


// Get user information

$stmt = $conn->prepare(
    "SELECT user_id, full_name, username,
            email, role, is_active, created_at
     FROM users
     WHERE user_id = ?"
);

$stmt->execute([$id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);


// Check if user exists

if (!$user) {

    http_response_code(404);
    exit("User not found.");

}


// Account status

$isActive = (int)$user["is_active"] === 1;


// Check if viewing own account

$currentUserId = (int)$_SESSION["user_id"];

$isCurrentUser = $id === $currentUserId;

?>

<?php require "../../includes/header.php"; ?>
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>


    <main class="content">


        <!-- Back Button -->

        <div class="mb-4">

            <a href="index.php"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left"></i>
                Back to Users

            </a>

        </div>


        <div class="section-card">


            <div class="section-header">

                <h2 class="section-title">

                    <i class="bi bi-person-vcard"></i>
                    Employee Profile

                </h2>

            </div>


            <div class="section-body p-4">


                <!-- User Profile -->

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="user-avatar"
                         style="width:64px;height:64px;font-size:24px;">

                        <?= e(strtoupper(substr(
                            $user["full_name"],
                            0,
                            1
                        ))) ?>

                    </div>


                    <div>

                        <h4 class="mb-1">
                            <?= e($user["full_name"]) ?>
                        </h4>

                        <p class="text-muted mb-2">
                            <?= e($user["role"]) ?>
                        </p>


                        <?php if ($isActive): ?>

                            <span class="badge text-bg-success">
                                Active Account
                            </span>

                        <?php else: ?>

                            <span class="badge text-bg-danger">
                                Inactive Account
                            </span>

                        <?php endif; ?>


                        <?php if ($isCurrentUser): ?>

                            <span class="badge text-bg-secondary">
                                Your Account
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <hr class="mb-4">


                <!-- Account Information -->

                <h5 class="mb-4">
                    Account Information
                </h5>


                <div class="row g-4">


                    <div class="col-md-6">

                        <small class="text-muted">
                            User ID
                        </small>

                        <p class="fw-semibold mb-0">
                            #<?= (int)$user["user_id"] ?>
                        </p>

                    </div>


                    <div class="col-md-6">

                        <small class="text-muted">
                            Full Name
                        </small>

                        <p class="fw-semibold mb-0">
                            <?= e($user["full_name"]) ?>
                        </p>

                    </div>


                    <div class="col-md-6">

                        <small class="text-muted">
                            Username
                        </small>

                        <p class="fw-semibold mb-0">
                            <?= e($user["username"]) ?>
                        </p>

                    </div>


                    <div class="col-md-6">

                        <small class="text-muted">
                            Email Address
                        </small>

                        <p class="fw-semibold mb-0">
                            <?= e($user["email"]) ?>
                        </p>

                    </div>


                    <div class="col-md-6">

                        <small class="text-muted">
                            Role
                        </small>

                        <p class="fw-semibold mb-0">
                            <?= e($user["role"]) ?>
                        </p>

                    </div>


                    <div class="col-md-6">

                        <small class="text-muted">
                            Account Status
                        </small>

                        <p class="fw-semibold mb-0">

                            <?php if ($isActive): ?>

                                <span class="text-success">
                                    Active
                                </span>

                            <?php else: ?>

                                <span class="text-danger">
                                    Inactive
                                </span>

                            <?php endif; ?>

                        </p>

                    </div>


                    <div class="col-md-6">

                        <small class="text-muted">
                            Account Created
                        </small>

                        <p class="fw-semibold mb-0">

                            <?= e(date(
                                "d M Y, h:i A",
                                strtotime($user["created_at"])
                            )) ?>

                        </p>

                    </div>

                </div>


                <!-- Security Notice -->

                <div class="alert alert-light border mt-4">

                    <i class="bi bi-shield-lock"></i>

                    Passwords and password hashes are not
                    displayed for security reasons.

                </div>


                <hr class="my-4">


                <!-- Action Buttons -->

                <div class="d-flex justify-content-end gap-2 flex-wrap">

                    <a href="index.php"
                       class="btn btn-outline-secondary">

                        Back

                    </a>


                    <?php if (!$isCurrentUser): ?>

                        <a href="reset_password.php?id=<?= (int)$user["user_id"] ?>"
                           class="btn btn-outline-warning">

                            <i class="bi bi-key"></i>
                            Reset Password

                        </a>

                    <?php endif; ?>


                    <a href="edit.php?id=<?= (int)$user["user_id"] ?>"
                       class="btn btn-gold">

                        <i class="bi bi-pencil"></i>
                        Edit User

                    </a>

                </div>

            </div>

        </div>

    </main>

    <?php require "../../includes/footer.php"; ?>

</div>