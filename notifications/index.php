
<?php

$pageTitle = "Notifications";
$pageSubtitle = "View and manage your notifications";
$basePath = "../";

require "../config/db.php";
require "../includes/auth.php";

require_login([
    'Admin',
    'Operations Staff',
    'Maintenance Staff'
]);

$csrfToken = csrf_token();

$stmt = $conn->prepare("
    SELECT
        notification_id,
        title,
        message,
        is_read,
        created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->execute([$_SESSION['user_id']]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php require "../includes/header.php"; ?>
<?php require "../includes/sidebar.php"; ?>

<div class="main-wrapper">

    <?php require $basePath . "includes/navbar.php"; ?>

    <main class="content">

        <div class="section-card">

            <div class="section-header">

                <h2 class="section-title">
                    My Notifications
                </h2>

                <form method="POST" action="mark_read.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="mark_all" value="1">

                    <button type="submit" class="btn btn-gold btn-sm">
                        Mark All as Read
                    </button>

                </form>

            </div>

            <div class="table-responsive">

                <table class="table">

                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($notifications) > 0): ?>

                            <?php foreach ($notifications as $notification): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= date("M d, Y - H:i", strtotime($notification['created_at'])) ?>
                                    </td>

                                    <td>

                                        <?php if ($notification['is_read']): ?>

                                            <span class="status-badge status-active">
                                                Read
                                            </span>

                                        <?php else: ?>

                                            <span class="status-badge status-warning">
                                                Unread
                                            </span>

                                            <form method="POST"
                                                  action="mark_read.php"
                                                  class="mt-2">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                                                <input type="hidden"
                                                       name="notification_id"
                                                       value="<?= (int)$notification['notification_id'] ?>">

                                                <button type="submit"
                                                        class="btn btn-navy btn-sm">
                                                    Mark as Read
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="text-center">
                                    No notifications found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

    <?php require "../includes/footer.php"; ?>

</div>

