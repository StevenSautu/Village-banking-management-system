<?php
require_once __DIR__ . '/session.php';

function requireRole($allowedRoles) {
    requireLogin();
    
    $userRole = getUserRole();
    
    if (!in_array($userRole, $allowedRoles)) {
        $_SESSION['error'] = 'Access denied. You do not have permission to access this page.';
        header('Location: /vbms/public/dashboard.php');
        exit;
    }
}

function isAdmin() {
    return getUserRole() === 'admin';
}

function isTreasurer() {
    return getUserRole() === 'treasurer';
}

function isMember() {
    return getUserRole() === 'member';
}

function canManageFinances() {
    $role = getUserRole();
    return $role === 'admin' || $role === 'treasurer';
}
