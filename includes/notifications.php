
<?php

function send_notification_to_roles(
    PDO $conn,
    array $roles,
    string $title,
    string $message
): void {

    if (empty($roles)) {
        return;
    }

    $placeholders = implode(',', array_fill(0, count($roles), '?'));

    $sql = "
        SELECT user_id
        FROM users
        WHERE is_active = 1
        AND role IN ($placeholders)
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($roles);

    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $insert = $conn->prepare("
        INSERT INTO notifications (user_id, title, message)
        VALUES (?, ?, ?)
    ");

    foreach ($users as $userId) {
        $insert->execute([$userId, $title, $message]);
    }
}
