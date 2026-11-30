<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(array $allowedRoles = []): void
{
    global $basePath;
    $base = $basePath ?? '';

    if (empty($_SESSION['user_id'])) {
        header("Location: {$base}login.php");
        exit;
    }

    if ($allowedRoles && !in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
        http_response_code(403);
        exit("Access denied.");
    }
}