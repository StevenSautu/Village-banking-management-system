<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'treasurer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/savings.php');
    exit;
}

$user_id = $_POST['user_id'] ?? '';
$group_id = $_POST['group_id'] ?? '';
$amount = $_POST['amount'] ?? '';
$savings_date = $_POST['savings_date'] ?? '';

if (empty($user_id) || empty($group_id) || empty($amount) || empty($savings_date)) {
    $_SESSION['error'] = 'Please fill all required fields.';
    header('Location: ../public/savings.php');
    exit;
}

if ($amount <= 0) {
    $_SESSION['error'] = 'Amount must be greater than zero.';
    header('Location: ../public/savings.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO savings (user_id, group_id, amount, savings_date, recorded_by) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $group_id, $amount, $savings_date, getUserId()]);
    
    $userStmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
    $userStmt->execute([$user_id]);
    $userName = $userStmt->fetchColumn();
    
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
    $logStmt->execute([getUserId(), "Recorded saving of K$amount for $userName"]);
    
    $_SESSION['success'] = 'Saving recorded successfully.';
    header('Location: ../public/savings.php');
    exit;
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to record saving. Please try again.';
    header('Location: ../public/savings.php');
    exit;
}
