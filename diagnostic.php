<?php
// Diagnostic file to check for errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Starting diagnostic<br>";

// Test database connection
try {
    require_once 'config/db.php';
    echo "Database connection successful<br>";
} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage() . "<br>";
}

// Test session functions
try {
    require_once 'config/session.php';
    echo "Session functions loaded<br>";
} catch (Exception $e) {
    echo "Session functions failed: " . $e->getMessage() . "<br>";
}

echo "Diagnostic complete";
?>