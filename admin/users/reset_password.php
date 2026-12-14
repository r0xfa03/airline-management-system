<?php

$pageTitle = "Reset Password";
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


// Generate CSRF Token

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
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


// Prevent resetting own password through this page

$currentUserId = (int)$_SESSION["user_id"];

if ($id === $currentUserId) {

    http_response_code(403);
    exit("Please use the Change Password page.");

}


// Get selected user

$stmt = $conn->prepare(
    "SELECT user_id, full_name, username,
            role, is_active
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


$error = "";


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

    $password = $_POST["password"] ?? "";

    $confirmPassword = $_POST["confirm_password"] ?? "";


    // Validate input types

    if (
        !is_string($password) ||
        !is_string($confirmPassword)
    ) {

        http_response_code(400);
        exit("Invalid input.");

    }


    // Validate required fields

    if ($password === "" || $confirmPassword === "") {

        $error = "Please fill in all required fields.";

    }


    // Validate password length

    elseif (strlen($password) < 12) {

        $error = "Password must contain at least 12 bytes.";

    }

    elseif (strlen($password) > 72) {

        $error = "Password must not exceed 72 bytes.";

    }

    elseif (strpos($password, "\0") !== false) {

        $error = "Password contains an invalid character.";

    }


    // Confirm password

    elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    }


    else {

        try {

            // Hash the new password

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );


            // Update the password hash

            $stmt = $conn->prepare(
                "UPDATE users
                 SET password_hash = ?
                 WHERE user_id = ?"
            );

            $stmt->execute([
                $passwordHash,
                $id
            ]);


            // Check whether the account was updated

            if ($stmt->rowCount() === 0) {

                http_response_code(404);
                exit("User not found.");

            }


            // Redirect after successful reset

            header("Location: index.php?password_reset=1");
            exit;

        }

        catch (PDOException $exception) {

            error_log($exception->getMessage());

            $error = "Unable to reset password. Please try again.";

        }

    }

}

?>

<?php require "../../includes/header.php"; ?>
<?php require "../../includes/sidebar.php"; ?>


<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>


    <main class="content">


        <div class="mb-4">

            <a href="index.php"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left"></i>
                Back to Users

            </a>

        </div>


        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle"></i>

                <?= e($error) ?>

            </div>

        <?php endif; ?>


        <div class="section-card">


            <div class="section-header">

                <h2 class="section-title">

                    <i class="bi bi-key"></i>
                    Password Reset

                </h2>

            </div>


            <div class="section-body p-4">


                <!-- Employee Information -->

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="user-avatar">

                        <?= e(strtoupper(substr(
                            $user["full_name"],
                            0,
                            1
                        ))) ?>

                    </div>


                    <div>

                        <h5 class="mb-1">

                            <?= e($user["full_name"]) ?>

                        </h5>

                        <p class="text-muted mb-2">

                            <?= e($user["role"]) ?>

                        </p>


                        <?php if ((int)$user["is_active"] === 1): ?>

                            <span class="badge text-bg-success">
                                Active Account
                            </span>

                        <?php else: ?>

                            <span class="badge text-bg-danger">
                                Inactive Account
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <hr class="mb-4">


                <form method="POST">


                    <!-- CSRF Token -->

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">


                    <div class="row g-4">


                        <!-- New Password -->

                        <div class="col-md-6">

                            <label class="form-label">
                                New Password *
                            </label>

                            <input type="password"
                                   name="password"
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


                        <!-- Security Warning -->

                        <div class="col-12">

                            <div class="alert alert-warning">

                                <i class="bi bi-shield-exclamation"></i>

                                The employee's previous password
                                will no longer work after the reset.

                            </div>

                        </div>


                        <!-- Security Notice -->

                        <div class="col-12">

                            <div class="alert alert-light border">

                                <i class="bi bi-shield-check"></i>

                                The new password will be securely
                                hashed before storage.

                            </div>

                        </div>


                        <!-- Buttons -->

                        <div class="col-12">

                            <hr>

                            <div class="d-flex justify-content-end gap-2">

                                <a href="index.php"
                                   class="btn btn-outline-secondary">

                                    Cancel

                                </a>


                                <button type="submit"
                                        class="btn btn-gold">

                                    <i class="bi bi-key"></i>
                                    Reset Password

                                </button>

                            </div>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </main>

    <?php require "../../includes/footer.php"; ?>

</div>