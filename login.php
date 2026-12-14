<?php

$pageTitle = "Login";
$basePath  = "";

require "config/db.php";
require "includes/auth.php";


if (!empty($_SESSION['user_id'])) {

    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin/dashboard.php");

    } elseif ($_SESSION['role'] === 'Operations Staff') {
        header("Location: operations/index.php");

    } elseif ($_SESSION['role'] === 'Maintenance Staff') {
        header("Location: maintenance/index.php");

    } else {
        header("Location: logout.php");
    }

    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = "Please enter your username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, password_hash, role
             FROM users
             WHERE username = ? AND is_active = 1"
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

          $_SESSION['user_id']   = $user['user_id'];
          $_SESSION['full_name'] = $user['full_name'];
          $_SESSION['role']      = $user['role'];

          if ($user['role'] === 'Admin') {

                 header("Location: admin/dashboard.php");

            } elseif ($user['role'] === 'Operations Staff') {

                  header("Location: operations/index.php");

            } elseif ($user['role'] === 'Maintenance Staff') {

                header("Location: maintenance/index.php");

            }

            exit;

        } else {

            
            $error = "Invalid username or password.";
        }
    }
}

require "includes/header.php";
?>

<link rel="stylesheet" href="assets/css/login.css">

<div class="login-page">

    <div class="login-card">

        <div class="login-brand">
            <div class="logo-icon">
                <i class="bi bi-airplane"></i>
            </div>
            <div>
                <div class="logo-text">AIRVAULT</div>
                <span class="logo-subtitle">AIRLINE SYSTEM</span>
            </div>
        </div>

        <h1 class="login-title">Welcome back</h1>
        <p class="login-subtitle">Sign in to your operations dashboard.</p>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger py-2">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">

            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text"
                       class="form-control"
                       id="username"
                       name="username"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                       required
                       autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label" for="password">Password</label>

                <div class="input-group">
                    <input type="password"
                        class="form-control"
                        id="password"
                        name="password"
                                        required>

        <button class="btn btn-outline-secondary"
                type="button"
                id="togglePassword"
                aria-label="Show password">

            <i class="bi bi-eye" id="eyeIcon"></i>

        </button>
    </div>
</div>

            <button type="submit" class="btn btn-gold w-100">
                Sign In
            </button>

        </form>

    </div>

</div>

</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const password = document.getElementById('password');
const eyeIcon = document.getElementById('eyeIcon');

togglePassword.addEventListener('click', function () {

    if (password.type === 'password') {
        password.type = 'text';
        eyeIcon.classList.replace('bi-eye', 'bi-eye-slash');
        togglePassword.setAttribute('aria-label', 'Hide password');

    } else {
        password.type = 'password';
        eyeIcon.classList.replace('bi-eye-slash', 'bi-eye');
        togglePassword.setAttribute('aria-label', 'Show password');
    }

});
</script>

</body>
</html>