<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'treasurer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/loans.php');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $user_id = $_POST['user_id'] ?? '';
    $group_id = $_POST['group_id'] ?? '';
    $principal = $_POST['principal'] ?? '';
    $interest_rate = $_POST['interest_rate'] ?? '';
    $loan_term = $_POST['loan_term'] ?? '';
    $disbursement_date = $_POST['disbursement_date'] ?? '';
    
    if (empty($user_id) || empty($group_id) || empty($principal) || empty($interest_rate) || empty($loan_term) || empty($disbursement_date)) {
        $_SESSION['error'] = 'Please fill all required fields.';
        header('Location: ../public/loans.php');
        exit;
    }
    
    if ($principal <= 0) {
        $_SESSION['error'] = 'Principal amount must be greater than zero.';
        header('Location: ../public/loans.php');
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO loans (user_id, group_id, principal, interest_rate, loan_term, disbursement_date, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'active')
        ");
        $stmt->execute([$user_id, $group_id, $principal, $interest_rate, $loan_term, $disbursement_date]);
        
        $userStmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
        $userStmt->execute([$user_id]);
        $userName = $userStmt->fetchColumn();
        
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
        $logStmt->execute([getUserId(), "Assigned loan of K$principal to $userName"]);
        
        $_SESSION['success'] = 'Loan assigned successfully.';
        header('Location: ../public/loans.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Failed to assign loan. Please try again.';
        header('Location: ../public/loans.php');
        exit;
    }
} elseif ($action === 'mark_paid') {
    $loan_id = $_POST['loan_id'] ?? '';
    
    if (empty($loan_id)) {
        $_SESSION['error'] = 'Invalid loan ID.';
        header('Location: ../public/loans.php');
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE loans SET status = 'paid' WHERE loan_id = ?");
        $stmt->execute([$loan_id]);
        
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
        $logStmt->execute([getUserId(), "Marked loan ID $loan_id as paid"]);
        
        $_SESSION['success'] = 'Loan marked as paid successfully.';
        header('Location: ../public/loans.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Failed to update loan status. Please try again.';
        header('Location: ../public/loans.php');
        exit;
    }
} else {
    $_SESSION['error'] = 'Invalid action.';
    header('Location: ../public/loans.php');
    exit;
}
