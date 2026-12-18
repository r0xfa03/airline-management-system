<?php

const AIRVAULT_IDLE_TIMEOUT = 900;
const AIRVAULT_ABSOLUTE_TIMEOUT = 28800;

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '28800');
    $cookie = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function airvault_dashboards(): array
{
    return [
        'Admin' => 'admin/dashboard.php',
        'Operations Staff' => 'operations/index.php',
        'Maintenance Staff' => 'maintenance/index.php'
    ];
}

// Clear authentication data and rotate the session ID.
function airvault_end_session(string $message): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['login_notice'] = $message;
}

// Validate the session against time limits and the current database record.
function airvault_session_valid(): bool
{
    global $conn;
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    $now = time();
    $started = $_SESSION['login_time'] ?? null;
    $last = $_SESSION['last_activity'] ?? null;
    $fingerprint = $_SESSION['password_fingerprint'] ?? null;

    if (!is_int($started) || !is_int($last) || !is_string($fingerprint)) {
        airvault_end_session('Please sign in again to continue.');
        return false;
    }
    if ($now - $started >= AIRVAULT_ABSOLUTE_TIMEOUT ||
        $now - $last >= AIRVAULT_IDLE_TIMEOUT) {
        airvault_end_session('Your session has expired. Please sign in again.');
        return false;
    }
    try {
        $stmt = $conn->prepare('SELECT full_name, role, is_active, password_hash FROM users WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        exit('Service temporarily unavailable.');
    }
    if (!$user || (int)$user['is_active'] !== 1 ||
        !isset(airvault_dashboards()[$user['role']]) ||
        !hash_equals($fingerprint, hash('sha256', $user['password_hash']))) {
        airvault_end_session('Your account or credentials have changed. Please sign in again.');
        return false;
    }
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = $now;
    return true;
}

function require_login(array $allowedRoles = []): void
{
    global $basePath;
    $base = $basePath ?? '';
    header('Cache-Control: no-store, private');
    if (!airvault_session_valid()) {
        header("Location: {$base}login.php");
        exit;
    }
    if ($allowedRoles && !in_array($_SESSION['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

// Generate or get CSRF token
function csrf_token(): string
{
    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


// Verify CSRF token
function verify_csrf_token(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !isset($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }
}