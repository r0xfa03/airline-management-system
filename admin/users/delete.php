<?php

$basePath = "../../";

require "../../config/db.php";
require "../../includes/auth.php";

require_login(["Admin"]);


// Validate request method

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


// Prevent self-deletion

if ($id === (int)$_SESSION["user_id"]) {
    http_response_code(403);
    exit("You cannot delete your own account.");
}


try {

    // Get employee information

    $stmt = $conn->prepare(
        "SELECT full_name FROM users WHERE user_id = ?"
    );

    $stmt->execute([$id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        $_SESSION["user_error"] = "User not found.";

        header("Location: index.php");
        exit;
    }


    // Count related flights

    $stmt = $conn->prepare(
        "SELECT COUNT(*)
         FROM flights
         WHERE created_by = ?"
    );

    $stmt->execute([$id]);

    $flightCount = (int)$stmt->fetchColumn();


    // Count related maintenance records

    $stmt = $conn->prepare(
        "SELECT COUNT(*)
         FROM maintenance
         WHERE reported_by = ?
         OR assigned_to = ?"
    );

    $stmt->execute([$id, $id]);

    $maintenanceCount = (int)$stmt->fetchColumn();


    // Block deletion when related records exist

    if ($flightCount > 0 || $maintenanceCount > 0) {

        $_SESSION["user_error"] =
            "Cannot delete " . $user["full_name"] .
            ". Related flights: " . $flightCount .
            ". Related maintenance records: " .
            $maintenanceCount .
            ". Please deactivate this account instead.";

        header("Location: index.php");
        exit;
    }


    // Delete employee

    $stmt = $conn->prepare(
        "DELETE FROM users WHERE user_id = ?"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {

        $_SESSION["user_error"] = "User not found.";

    } else {

        $_SESSION["user_success"] =
            $user["full_name"] .
            " has been deleted successfully.";
    }


    header("Location: index.php");
    exit;

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $_SESSION["user_error"] =
        "Unable to delete this user. The account may have related records.";

    header("Location: index.php");
    exit;
}