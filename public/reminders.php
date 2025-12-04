<?php
$pageTitle = 'Reminders';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$remindersStmt = $pdo->prepare("
    SELECT r.*, u.full_name, u.phone, u.email
    FROM reminders r
    LEFT JOIN users u ON r.user_id = u.user_id
    ORDER BY r.reminder_date DESC
");
$remindersStmt->execute();
$reminders = $remindersStmt->fetchAll();
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>All Reminders</h2>
    </div>
    
    <?php if (count($reminders) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Phone</th>
                    <th>Type</th>
                    <th>Message</th>
                    <th>Reminder Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reminders as $reminder): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($reminder['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($reminder['phone']); ?></td>
                        <td>
                            <?php if ($reminder['reminder_type'] === 'loan'): ?>
                                <span class="badge badge-warning">Loan</span>
                            <?php else: ?>
                                <span class="badge badge-info">Saving</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($reminder['message']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($reminder['reminder_date'])); ?></td>
                        <td>
                            <?php if ($reminder['status'] === 'sent'): ?>
                                <span class="badge badge-success">Sent</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($reminder['status'] === 'pending'): ?>
                                <form method="POST" action="../actions/send_reminder.php" style="display: inline;">
                                    <input type="hidden" name="reminder_id" value="<?php echo $reminder['reminder_id']; ?>">
                                    <button type="submit" class="btn btn-success btn-small">Send</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No reminders found.</div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
