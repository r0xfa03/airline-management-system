<?php

$pageTitle = "Change Password";
$basePath = "";

require "config/db.php";
require "includes/auth.php";

require_login([
    "Admin",
    "Operations Staff",
    "Maintenance Staff"
]);


// Escape HTML output

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// Generate CSRF Token

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}


// Get current logged-in user ID

$userId = (int)$_SESSION["user_id"];


// Determine dashboard based on role

$dashboards = [
    "Admin" => "admin/dashboard.php",
    "Operations Staff" => "operations/index.php",
    "Maintenance Staff" => "maintenance/index.php"
];

$dashboard = $dashboards[$_SESSION["role"]] ?? "index.php";


// Error message

$error = "";


// Success message

$success = $_SESSION["password_changed"] ?? "";

unset($_SESSION["password_changed"]);


// Handle form submission

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // Validate CSRF Token

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {

        http_response_code(403);
        exit("Invalid CSRF token.");

    }


    // Get submitted passwords

    $currentPassword = $_POST["current_password"] ?? "";

    $newPassword = $_POST["new_password"] ?? "";

    $confirmPassword = $_POST["confirm_password"] ?? "";


    // Validate input types

    if (
        !is_string($currentPassword) ||
        !is_string($newPassword) ||
        !is_string($confirmPassword)
    ) {

        http_response_code(400);
        exit("Invalid input.");

    }


    // Validate required fields

    if (
        $currentPassword === "" ||
        $newPassword === "" ||
        $confirmPassword === ""
    ) {

        $error = "Please fill in all required fields.";

    }


    // Validate password length

    elseif (strlen($newPassword) < 12) {

        $error = "New password must contain at least 12 bytes.";

    }

    elseif (strlen($newPassword) > 72) {

        $error = "New password must not exceed 72 bytes.";

    }


    // Reject invalid characters

    elseif (
        strpos($newPassword, "\0") !== false ||
        strpos($currentPassword, "\0") !== false
    ) {

        $error = "Password contains an invalid character.";

    }


    // Confirm new password

    elseif ($newPassword !== $confirmPassword) {

        $error = "New passwords do not match.";

    }


    else {

        try {

            // Retrieve current password hash

            $stmt = $conn->prepare(
                "SELECT password_hash
                 FROM users
                 WHERE user_id = ?
                 AND is_active = 1"
            );

            $stmt->execute([$userId]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);


            // Check if account exists and is active

            if (!$user) {

                http_response_code(403);
                exit("Account unavailable.");

            }


            // Verify current password

            if (!password_verify(
                $currentPassword,
                $user["password_hash"]
            )) {

                $error = "Current password is incorrect.";

            }


            // Prevent using the same password

            elseif (password_verify(
                $newPassword,
                $user["password_hash"]
            )) {

                $error = "New password must be different from the current password.";

            }


            else {

                // Hash the new password

                $newPasswordHash = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );


                // Update password securely

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET password_hash = ?
                     WHERE user_id = ?
                     AND password_hash = ?
                     AND is_active = 1"
                );

                $stmt->execute([
                    $newPasswordHash,
                    $userId,
                    $user["password_hash"]
                ]);


                // Check if password was updated

                if ($stmt->rowCount() !== 1) {

                    $error = "Password could not be updated. Please try again.";

                }

                else {

                    // Regenerate session ID

                    session_regenerate_id(true);

                    // Keep this session valid; invalidate other sessions.
                    $_SESSION['password_fingerprint'] = hash('sha256', $newPasswordHash);


                    // Generate a new CSRF Token

                    $_SESSION["csrf_token"] =
                        bin2hex(random_bytes(32));


                    // Store success message in session

                    $_SESSION["password_changed"] =
                        "Your password has been changed successfully.";


                    // Redirect after successful update

                    header("Location: change_password.php");
                    exit;

                }

            }

        }

        catch (PDOException $exception) {

            error_log($exception->getMessage());

            $error = "Unable to change password. Please try again.";

        }

    }

}

?>

<?php require "includes/header.php"; ?>
<?php require "includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>

    <main class="content">


        <!-- Back to Dashboard -->

        <div class="mb-4">

            <a href="<?= e($dashboard) ?>"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left"></i>
                Back to Dashboard

            </a>

        </div>


        <!-- Error Message -->

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle"></i>

                <?= e($error) ?>

            </div>

        <?php endif; ?>


        <!-- Success Message -->

        <?php if ($success !== ""): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle"></i>

                <?= e($success) ?>

            </div>

        <?php endif; ?>


        <div class="section-card">


            <div class="section-header">

                <h2 class="section-title">

                    <i class="bi bi-shield-lock"></i>
                    Account Security

                </h2>

            </div>


            <div class="section-body p-4">


                <!-- Account Information -->

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="user-avatar">

                        <?= e(strtoupper(substr(
                            $_SESSION["full_name"] ?? "U",
                            0,
                            1
                        ))) ?>

                    </div>

                    <div>

                        <h5 class="mb-1">

                            <?= e($_SESSION["full_name"]) ?>

                        </h5>

                        <p class="text-muted mb-0">

                            <?= e($_SESSION["role"]) ?>

                        </p>

                    </div>

                </div>


                <hr class="mb-4">


                <form method="POST">


                    <!-- CSRF Token -->

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">


                    <div class="row g-4">


                        <!-- Current Password -->

                        <div class="col-12">

                            <label class="form-label">
                                Current Password *
                            </label>

                            <input type="password"
                                   name="current_password"
                                   class="form-control"
                                   placeholder="Enter current password"
                                   autocomplete="current-password"
                                   required>

                        </div>


                        <!-- New Password -->

                        <div class="col-md-6">

                            <label class="form-label">
                                New Password *
                            </label>

                            <input type="password"
                                   name="new_password"
                                   class="form-control"
                                   placeholder="Enter new password"
                                   minlength="12"
                                   autocomplete="new-password"
                                   required>

                            <small class="text-muted">

                                Minimum 12 characters for ASCII passwords.

                            </small>

                        </div>


                        <!-- Confirm Password -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Confirm New Password *
                            </label>

                            <input type="password"
                                   name="confirm_password"
                                   class="form-control"
                                   placeholder="Confirm new password"
                                   autocomplete="new-password"
                                   required>

                        </div>


                        <!-- Security Notice -->

                        <div class="col-12">

                            <div class="alert alert-light border">

                                <i class="bi bi-shield-check"></i>

                                Your password is securely hashed
                                and never stored as plain text.

                            </div>

                        </div>


                        <!-- Buttons -->

                        <div class="col-12">

                            <hr>

                            <div class="d-flex justify-content-end gap-2">

                                <a href="<?= e($dashboard) ?>"
                                   class="btn btn-outline-secondary">

                                    Cancel

                                </a>


                                <button type="submit"
                                        class="btn btn-gold">

                                    <i class="bi bi-key"></i>
                                    Change Password

                                </button>

                            </div>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </main>

    <?php require "includes/footer.php"; ?>

</div>