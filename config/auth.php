<?php
require_once __DIR__ . '/session.php';

function requireRole($allowedRoles) {
    requireLogin();
    
    $userRole = getUserRole();
    
    if (!in_array($userRole, $allowedRoles)) {
        die('Access denied. You do not have permission to access this page.');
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
