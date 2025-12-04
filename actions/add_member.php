<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/members.php');
    exit;
}

$full_name = trim($_POST['full_name'] ?? '');
$username = trim($_POST['username'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$group_id = $_POST['group_id'] ?? '';
$role = $_POST['role'] ?? 'member';
$password = $_POST['password'] ?? '';

if (empty($full_name) || empty($username) || empty($group_id) || empty($password)) {
    $_SESSION['error'] = 'Please fill all required fields.';
    header('Location: ../public/members.php');
    exit;
}

try {
    $checkStmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
    $checkStmt->execute([$username]);
    if ($checkStmt->fetch()) {
        $_SESSION['error'] = 'Username already exists.';
        header('Location: ../public/members.php');
        exit;
    }
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("
        INSERT INTO users (group_id, full_name, username, phone, email, password_hash, role, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $stmt->execute([$group_id, $full_name, $username, $phone, $email, $password_hash, $role]);
    
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
    $logStmt->execute([getUserId(), "Added new member: $full_name"]);
    
    $_SESSION['success'] = 'Member added successfully.';
    header('Location: ../public/members.php');
    exit;
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to add member. Please try again.';
    header('Location: ../public/members.php');
    exit;
}
