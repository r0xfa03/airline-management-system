
<?php

$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";

require_login([
    'Admin',
    'Operations Staff',
    'Maintenance Staff'
]);

// Allow POST requests only

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Verify CSRF token

verify_csrf_token();

$userId = $_SESSION['user_id'];

// Mark all notifications as read

if (isset($_POST['mark_all'])) {

    $stmt = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE user_id = ?
    ");

    $stmt->execute([$userId]);

} else {

    // Mark one notification as read

    $notificationId = filter_input(
        INPUT_POST,
        'notification_id',
        FILTER_VALIDATE_INT
    );

    if ($notificationId) {

        $stmt = $conn->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE notification_id = ?
            AND user_id = ?
        ");

        $stmt->execute([$notificationId, $userId]);
    }
}

header("Location: index.php");
exit;
