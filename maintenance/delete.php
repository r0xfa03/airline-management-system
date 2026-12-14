<?php
$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";

require_login(["Admin"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")
) {
    http_response_code(403);
    exit("Invalid CSRF token.");
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("Invalid record ID.");
}

$stmt = $conn->prepare("DELETE FROM maintenance WHERE maintenance_id = ?");
$stmt->execute([$id]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    exit("Maintenance record not found.");
}

header("Location: index.php?deleted=1");
exit;