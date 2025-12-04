<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'treasurer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/dashboard.php');
    exit;
}

$type = $_POST['type'] ?? '';
$id = $_POST['id'] ?? '';

if (empty($type) || empty($id)) {
    $_SESSION['error'] = 'Invalid request.';
    header('Location: ../public/dashboard.php');
    exit;
}

try {
    switch ($type) {
        case 'member':
            requireRole(['admin']);
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$id]);
            
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
            $logStmt->execute([getUserId(), "Deleted member with ID: $id"]);
            
            $_SESSION['success'] = 'Member deleted successfully.';
            header('Location: ../public/members.php');
            break;
            
        case 'saving':
            $stmt = $pdo->prepare("DELETE FROM savings WHERE savings_id = ?");
            $stmt->execute([$id]);
            
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
            $logStmt->execute([getUserId(), "Deleted saving record with ID: $id"]);
            
            $_SESSION['success'] = 'Saving record deleted successfully.';
            header('Location: ../public/savings.php');
            break;
            
        case 'loan':
            $stmt = $pdo->prepare("DELETE FROM loans WHERE loan_id = ?");
            $stmt->execute([$id]);
            
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
            $logStmt->execute([getUserId(), "Deleted loan with ID: $id"]);
            
            $_SESSION['success'] = 'Loan deleted successfully.';
            header('Location: ../public/loans.php');
            break;
            
        case 'repayment':
            $stmt = $pdo->prepare("DELETE FROM repayments WHERE repayment_id = ?");
            $stmt->execute([$id]);
            
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
            $logStmt->execute([getUserId(), "Deleted repayment with ID: $id"]);
            
            $_SESSION['success'] = 'Repayment deleted successfully.';
            header('Location: ../public/repayments.php');
            break;
            
        default:
            $_SESSION['error'] = 'Invalid delete type.';
            header('Location: ../public/dashboard.php');
            break;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to delete. Please try again.';
    header('Location: ../public/dashboard.php');
    exit;
}
