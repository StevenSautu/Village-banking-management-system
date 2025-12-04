<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/reminders.php');
    exit;
}

$reminder_id = $_POST['reminder_id'] ?? '';

if (empty($reminder_id)) {
    $_SESSION['error'] = 'Invalid reminder ID.';
    header('Location: ../public/reminders.php');
    exit;
}

try {
    $reminderStmt = $pdo->prepare("
        SELECT r.*, u.full_name, u.phone, u.email 
        FROM reminders r
        LEFT JOIN users u ON r.user_id = u.user_id
        WHERE r.reminder_id = ?
    ");
    $reminderStmt->execute([$reminder_id]);
    $reminder = $reminderStmt->fetch();
    
    if (!$reminder) {
        $_SESSION['error'] = 'Reminder not found.';
        header('Location: ../public/reminders.php');
        exit;
    }
    
    $updateStmt = $pdo->prepare("UPDATE reminders SET status = 'sent' WHERE reminder_id = ?");
    $updateStmt->execute([$reminder_id]);
    
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
    $logStmt->execute([getUserId(), "Sent {$reminder['reminder_type']} reminder to {$reminder['full_name']}"]);
    
    $_SESSION['success'] = 'Reminder sent successfully to ' . htmlspecialchars($reminder['full_name']) . ' at ' . htmlspecialchars($reminder['phone']);
    header('Location: ../public/reminders.php');
    exit;
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to send reminder. Please try again.';
    header('Location: ../public/reminders.php');
    exit;
}
