<?php
$basePath = "../";
require "../config/db.php";
require "../includes/auth.php";
require_login(["Admin"]);

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if ($id) {
    $stmt = $conn->prepare("DELETE FROM maintenance WHERE maintenance_id = ?");
    $stmt->execute([$id]);
}
header("Location: index.php?deleted=1");
exit;