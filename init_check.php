<?php
// Initialization script to verify system setup
echo "<h1>VBMS System Verification</h1>";

// Check if required directories exist
$requiredDirs = ['config', 'public', 'actions', 'partials', 'assets', 'database'];
$missingDirs = [];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        $missingDirs[] = $dir;
    }
}

if (empty($missingDirs)) {
    echo "<p style='color: green;'>✓ All required directories exist</p>";
} else {
    echo "<p style='color: red;'>✗ Missing directories: " . implode(', ', $missingDirs) . "</p>";
}

// Check if required files exist
$requiredFiles = [
    'config/db.php',
    'config/auth.php',
    'config/session.php',
    'public/index.php',
    'public/login.php',
    'public/dashboard.php',
    'public/members.php',
    'public/savings.php',
    'public/loans.php',
    'public/repayments.php',
    'public/reminders.php',
    'public/reports.php',
    'actions/login_action.php',
    'actions/add_member.php',
    'actions/add_saving.php',
    'actions/add_loan.php',
    'actions/add_repayment.php',
    'actions/send_reminder.php',
    'actions/delete.php',
    'partials/header.php',
    'partials/sidebar.php',
    'partials/footer.php',
    'assets/css/style.css',
    'assets/css/variables.css',
    'assets/js/main.js',
    'database/vbms_database.sql'
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (!file_exists($file)) {
        $missingFiles[] = $file;
    }
}

if (empty($missingFiles)) {
    echo "<p style='color: green;'>✓ All required files exist</p>";
} else {
    echo "<p style='color: red;'>✗ Missing files: " . implode(', ', $missingFiles) . "</p>";
}

echo "<p>System verification complete. If all checks passed, the VBMS system is ready to use.</p>";
?>