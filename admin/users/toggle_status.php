<?php

$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(["Admin"]);


// Allow POST requests only

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");

}


// Validate CSRF Token

$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {

    http_response_code(403);
    exit("Invalid CSRF token.");

}


// Validate user ID

$id = filter_input(
    INPUT_POST,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    http_response_code(400);
    exit("Invalid user ID.");

}


// Prevent administrators from disabling their own account

$currentUserId = (int)$_SESSION["user_id"];

if ($id === $currentUserId) {

    http_response_code(403);
    exit("You cannot change your own account status.");

}


// Update account status

try {

    $stmt = $conn->prepare(
        "UPDATE users
         SET is_active = CASE
             WHEN is_active = 1 THEN 0
             ELSE 1
         END
         WHERE user_id = ?"
    );

    $stmt->execute([$id]);


    // Check whether the account exists

    if ($stmt->rowCount() === 0) {

        http_response_code(404);
        exit("User not found.");

    }


    // Redirect after successful update

    header("Location: index.php?status_changed=1");
    exit;

}

catch (PDOException $exception) {

    error_log($exception->getMessage());

    http_response_code(500);
    exit("Unable to update account status.");

}