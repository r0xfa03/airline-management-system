<?php

$pageTitle = "Add New User";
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


// Allowed roles

$allowedRoles = [
    "Admin",
    "Operations Staff",
    "Maintenance Staff"
];


// Default values

$fullName = "";
$username = "";
$email = "";
$role = "";
$isActive = 1;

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


    // Get form data

    $fullName = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $role = $_POST["role"] ?? "";

    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    $isActive = isset($_POST["is_active"]) ? 1 : 0;


    // Validate required fields

    if (
        $fullName === "" ||
        $username === "" ||
        $email === "" ||
        $role === "" ||
        $password === "" ||
        $confirmPassword === ""
    ) {

        $error = "Please fill in all required fields.";

    }


    // Validate email

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    }


    // Validate username

    elseif (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {

        $error = "Username must contain 3-50 valid characters.";

    }


    // Validate role

    elseif (!in_array($role, $allowedRoles, true)) {

        $error = "Invalid user role.";

    }


    // Validate password length

    elseif (strlen($password) < 12) {

        $error = "Password must contain at least 12 characters.";

    }

    elseif (strlen($password) > 72) {

        $error = "Password must not exceed 72 bytes.";

    }


    // Confirm password

    elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    }


    else {

        // Check duplicate username or email

        $stmt = $conn->prepare(
            "SELECT user_id
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        $stmt->execute([$username, $email]);

        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);


        if ($existingUser) {

            $error = "Username or email already exists.";

        }

        else {

            // Hash password

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );


            // Insert new user

            $sql = "INSERT INTO users
                    (
                        full_name,
                        username,
                        email,
                        password_hash,
                        role,
                        is_active
                    )
                    VALUES (?, ?, ?, ?, ?, ?)";

            try {

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $fullName,
                    $username,
                    $email,
                    $passwordHash,
                    $role,
                    $isActive
                ]);


                // Redirect after successful insertion

                header("Location: index.php?saved=1");
                exit;

            }

            catch (PDOException $exception) {

                error_log($exception->getMessage());

                $error = "Unable to create user. Please try again.";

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

                    <i class="bi bi-person-plus"></i>

                    Employee Information

                </h2>

            </div>


            <div class="section-body p-4">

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
                                   placeholder="Enter full name"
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
                                   placeholder="Enter username"
                                   minlength="3"
                                   maxlength="50"
                                   autocomplete="off"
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
                                   placeholder="Enter email address"
                                   required>

                        </div>


                        <!-- Role -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Role *
                            </label>

                            <select name="role"
                                    class="form-select"
                                    required>

                                <option value="">
                                    Select Role
                                </option>

                                <?php foreach ($allowedRoles as $item): ?>

                                    <option value="<?= e($item) ?>"
                                        <?= $role === $item ? "selected" : "" ?>>

                                        <?= e($item) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- Password -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Password *
                            </label>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Enter password"
                                   minlength="12"
                                   autocomplete="new-password"
                                   required>

                            <small class="text-muted">
                                Minimum 12 characters.
                            </small>

                        </div>


                        <!-- Confirm Password -->

                        <div class="col-md-6">

                            <label class="form-label">
                                Confirm Password *
                            </label>

                            <input type="password"
                                   name="confirm_password"
                                   class="form-control"
                                   placeholder="Confirm password"
                                   autocomplete="new-password"
                                   required>

                        </div>


                        <!-- Account Status -->

                        <div class="col-12">

                            <div class="form-check form-switch">

                                <input type="checkbox"
                                       name="is_active"
                                       value="1"
                                       class="form-check-input"
                                       id="isActive"
                                       <?= $isActive ? "checked" : "" ?>>

                                <label class="form-check-label"
                                       for="isActive">

                                    Active Account

                                </label>

                            </div>

                            <small class="text-muted">

                                Inactive users cannot log in.

                            </small>

                        </div>


                        <!-- Security Notice -->

                        <div class="col-12">

                            <div class="alert alert-light border">

                                <i class="bi bi-shield-check"></i>

                                Passwords are securely hashed
                                before being stored in the database.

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

                                    <i class="bi bi-person-plus"></i>

                                    Create User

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