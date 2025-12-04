<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: /vbms/public/dashboard.php');
    exit;
}

header('Location: /vbms/public/login.php');
exit;
