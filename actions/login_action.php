<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /vbms/public/login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    $_SESSION['login_error'] = 'Username and password are required.';
    header('Location: /vbms/public/login.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT user_id, full_name, username, password_hash, role, group_id, status FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['login_error'] = 'Invalid username or password.';
        header('Location: /vbms/public/login.php');
        exit;
    }
    
    if ($user['status'] !== 'active') {
        $_SESSION['login_error'] = 'Your account is inactive. Please contact administrator.';
        header('Location: /vbms/public/login.php');
        exit;
    }
    
    if (md5($password) === $user['password_hash'] || password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['group_id'] = $user['group_id'];
        
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
        $logStmt->execute([$user['user_id'], 'User logged in']);
        
        header('Location: /vbms/public/dashboard.php');
        exit;
    } else {
        $_SESSION['login_error'] = 'Invalid username or password.';
        header('Location: /vbms/public/login.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['login_error'] = 'Login failed. Please try again.';
    header('Location: /vbms/public/login.php');
    exit;
}
