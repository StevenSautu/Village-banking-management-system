<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'treasurer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/repayments.php');
    exit;
}

$loan_id = $_POST['loan_id'] ?? '';
$user_id = $_POST['user_id'] ?? '';
$amount = $_POST['amount'] ?? '';
$payment_date = $_POST['payment_date'] ?? '';

if (empty($loan_id) || empty($user_id) || empty($amount) || empty($payment_date)) {
    $_SESSION['error'] = 'Please fill all required fields.';
    header('Location: ../public/repayments.php');
    exit;
}

if ($amount <= 0) {
    $_SESSION['error'] = 'Payment amount must be greater than zero.';
    header('Location: ../public/repayments.php');
    exit;
}

try {
    $pdo->beginTransaction();
    
    $loanStmt = $pdo->prepare("
        SELECT 
            l.loan_id,
            l.principal,
            l.interest_rate,
            (l.principal * (1 + l.interest_rate/100)) as total_due,
            COALESCE(SUM(r.amount), 0) as total_repaid
        FROM loans l
        LEFT JOIN repayments r ON l.loan_id = r.loan_id
        WHERE l.loan_id = ?
        GROUP BY l.loan_id
    ");
    $loanStmt->execute([$loan_id]);
    $loan = $loanStmt->fetch();
    
    if (!$loan) {
        throw new Exception('Loan not found.');
    }
    
    $balance = $loan['total_due'] - $loan['total_repaid'];
    
    if ($amount > $balance) {
        $_SESSION['error'] = 'Payment amount cannot exceed outstanding balance of K' . number_format($balance, 2);
        $pdo->rollBack();
        header('Location: ../public/repayments.php');
        exit;
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO repayments (loan_id, user_id, amount, payment_date, recorded_by) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$loan_id, $user_id, $amount, $payment_date, getUserId()]);
    
    $newBalance = $balance - $amount;
    
    if ($newBalance <= 0.01) {
        $updateStmt = $pdo->prepare("UPDATE loans SET status = 'paid' WHERE loan_id = ?");
        $updateStmt->execute([$loan_id]);
    }
    
    $userStmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
    $userStmt->execute([$user_id]);
    $userName = $userStmt->fetchColumn();
    
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
    $logStmt->execute([getUserId(), "Recorded repayment of K$amount for $userName"]);
    
    $pdo->commit();
    
    $_SESSION['success'] = 'Repayment recorded successfully.' . ($newBalance <= 0.01 ? ' Loan marked as paid.' : '');
    header('Location: ../public/repayments.php');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Failed to record repayment. Please try again.';
    header('Location: ../public/repayments.php');
    exit;
}
