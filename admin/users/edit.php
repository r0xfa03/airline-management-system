<?php

$pageTitle = "Edit User";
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


// CSRF Protection

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}


// Current logged-in user

$currentUserId = (int)$_SESSION["user_id"];


// Allowed roles

$allowedRoles = [
    "Admin",
    "Operations Staff",
    "Maintenance Staff"
];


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


// Get selected user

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


// Check if editing own account

$isCurrentUser = $id === $currentUserId;


// Existing user information

$fullName = $user["full_name"];
$username = $user["username"];
$email = $user["email"];
$role = $user["role"];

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


    // Validate input types

    foreach (["full_name", "username", "email", "role"] as $field) {

        if (
            isset($_POST[$field]) &&
            !is_string($_POST[$field])
        ) {
            http_response_code(400);
            exit("Invalid input.");
        }

    }


    // Get submitted information

    $fullName = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $role = $_POST["role"] ?? $user["role"];


    // Prevent changing own role

    if ($isCurrentUser) {
        $role = $user["role"];
    }


    // Validate required fields

    if (
        $fullName === "" ||
        $username === "" ||
        $email === "" ||
        $role === ""
    ) {

        $error = "Please fill in all required fields.";

    }


    // Validate email

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    }


    // Validate username

    elseif (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/D', $username)) {

        $error = "Username must contain 3-50 valid characters.";

    }


    // Validate role

    elseif (!in_array($role, $allowedRoles, true)) {

        $error = "Invalid user role.";

    }


    else {

        // Check duplicate username or email

        $stmt = $conn->prepare(
            "SELECT user_id
             FROM users
             WHERE (username = ? OR email = ?)
             AND user_id != ?
             LIMIT 1"
        );

        $stmt->execute([
            $username,
            $email,
            $id
        ]);

        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);


        if ($existingUser) {

            $error = "Username or email already exists.";

        }

        else {

            // Update user information

            $sql = "UPDATE users
                    SET full_name = ?,
                        username = ?,
                        email = ?,
                        role = ?
                    WHERE user_id = ?";

            try {

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $fullName,
                    $username,
                    $email,
                    $role,
                    $id
                ]);


                // Update session when editing own account

                if ($isCurrentUser) {

                    $_SESSION["full_name"] = $fullName;

                }


                // Redirect after successful update

                header("Location: index.php?updated=1");
                exit;

            }

            catch (PDOException $exception) {

                error_log($exception->getMessage());

                $error = "Unable to update user. Please try again.";

            }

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

                    <i class="bi bi-person-gear"></i>

                    Employee Information

                </h2>

            </div>


            <div class="section-body p-4">


                <!-- User Summary -->

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="user-avatar">

                        <?= e(strtoupper(substr(
                            $user["full_name"], 0, 1
                        ))) ?>

                    </div>

                    <div>

                        <h5 class="mb-1">
                            <?= e($user["full_name"]) ?>
                        </h5>

                        <?php if ((int)$user["is_active"] === 1): ?>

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


                <form method="POST">


                    <!-- CSRF Token -->

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">


                    <div class="row g-4">


                        <!-- Full Name -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Full Name *
                            </label>

                            <input type="text"
                                   name="full_name"
                                   class="form-control"
                                   value="<?= e($fullName) ?>"
                                   required>

                        </div>


                        <!-- Username -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Username *
                            </label>

                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   value="<?= e($username) ?>"
                                   minlength="3"
                                   maxlength="50"
                                   required>

                        </div>


                        <!-- Email -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Email Address *
                            </label>

                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   value="<?= e($email) ?>"
                                   required>

                        </div>


                        <!-- Role -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Role *
                            </label>

                            <select name="role"
                                    class="form-select"
                                    <?= $isCurrentUser ? "disabled" : "" ?>
                                    required>

                                <?php foreach ($allowedRoles as $item): ?>

                                    <option value="<?= e($item) ?>"
                                        <?= $role === $item ? "selected" : "" ?>>

                                        <?= e($item) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>


                            <?php if ($isCurrentUser): ?>

                                <small class="text-muted">

                                    You cannot change your own role.

                                </small>

                            <?php endif; ?>

                        </div>


                        <!-- Account Information -->

                        <div class="col-md-6">

                            <label class="form-label">
                                User ID
                            </label>

                            <input type="text"
                                   class="form-control"
                                   value="<?= (int)$user["user_id"] ?>"
                                   readonly>

                        </div>


                        <div class="col-md-6">

                            <label class="form-label">
                                Account Created
                            </label>

                            <input type="text"
                                   class="form-control"
                                   value="<?= e($user["created_at"]) ?>"
                                   readonly>

                        </div>


                        <!-- Security Notice -->

                        <div class="col-12">

                            <div class="alert alert-light border">

                                <i class="bi bi-shield-check"></i>

                                Only authorized administrators can
                                modify employee information.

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

                                    <i class="bi bi-save"></i>

                                    Save Changes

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