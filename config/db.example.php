<?php

$host = "localhost";
$dbname = "airline_management_system";
$username = "YOUR_DB_USERNAME";
$password = "YOUR_DB_PASSWORD";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Database connection failed.");
}
