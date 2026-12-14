<?php

require "includes/auth.php";


// Allow POST requests only

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Allow: POST");

    http_response_code(405);

    exit("Method not allowed.");

}


// Validate CSRF token

$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {

    http_response_code(403);

    exit("Invalid CSRF token.");

}


// Clear session data

$_SESSION = [];


// Delete session cookie

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );

}


// Destroy session

session_destroy();


// Redirect to login page

header("Location: login.php");

exit;