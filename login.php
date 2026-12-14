<?php
$pageTitle = "Login";
$basePath = "";
require "config/db.php";
require "includes/auth.php";
header('Cache-Control: no-store, private');

if (airvault_session_valid()) {
    header('Location: ' . airvault_dashboards()[$_SESSION['role']]);
    exit;
}
$notice = $_SESSION['login_notice'] ?? '';
unset($_SESSION['login_notice']);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $rawUsername = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid or expired form. Please try again.';
    } elseif (!is_string($rawUsername) || !is_string($password)) {
        $error = 'Invalid input.';
    } else {
        $username = trim($rawUsername);
        if ($username === '' || $password === '') {
            $error = 'Please enter your username and password.';
        } elseif (strpos($password, "\0") !== false) {
            $error = 'Invalid username or password.';
        } else {
            try {
                $stmt = $conn->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE username = ? AND is_active = 1');
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($user && password_verify($password, $user['password_hash']) && isset(airvault_dashboards()[$user['role']])) {
                    session_regenerate_id(true);
                    $_SESSION = [
                        'user_id' => $user['user_id'],
                        'full_name' => $user['full_name'],
                        'role' => $user['role'],
                        'login_time' => time(),
                        'last_activity' => time(),
                        'password_fingerprint' => hash('sha256', $user['password_hash']),
                        'csrf_token' => bin2hex(random_bytes(32))
                    ];
                    header('Location: ' . airvault_dashboards()[$user['role']]);
                    exit;
                }
                $error = 'Invalid username or password.';
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Unable to sign in. Please try again.';
            }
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

        <?php if ($notice !== ""): ?>
            <div class="alert alert-warning py-2"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger py-2">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text"
                       class="form-control"
                       id="username"
                       name="username" autocomplete="username"
                       value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                       required
                       autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label" for="password">Password</label>

                <div class="input-group">
                    <input type="password"
                        class="form-control"
                        id="password"
                        name="password" autocomplete="current-password"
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