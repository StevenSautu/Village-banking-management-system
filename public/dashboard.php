<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

$totalMembers = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$totalSavings = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM savings")->fetchColumn();
$totalLoansOutstanding = $pdo->query("SELECT COALESCE(SUM(principal * (1 + interest_rate/100)), 0) FROM loans WHERE status = 'active'")->fetchColumn();

$repaidStmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM repayments");
$totalRepaid = $repaidStmt->fetchColumn();

$activitiesStmt = $pdo->prepare("
    SELECT al.activity, al.log_time, u.full_name 
    FROM activity_logs al 
    LEFT JOIN users u ON al.user_id = u.user_id 
    ORDER BY al.log_time DESC 
    LIMIT 10
");
$activitiesStmt->execute();
$activities = $activitiesStmt->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card primary">
        <h3>Total Members</h3>
        <div class="stat-value"><?php echo number_format($totalMembers); ?></div>
    </div>
    
    <div class="stat-card success">
        <h3>Total Savings</h3>
        <div class="stat-value">K<?php echo number_format($totalSavings, 2); ?></div>
    </div>
    
    <div class="stat-card warning">
        <h3>Outstanding Loans</h3>
        <div class="stat-value">K<?php echo number_format($totalLoansOutstanding, 2); ?></div>
    </div>
    
    <div class="stat-card info">
        <h3>Total Repaid</h3>
        <div class="stat-value">K<?php echo number_format($totalRepaid, 2); ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Recent Activities</h2>
    </div>
    
    <?php if (count($activities) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Activity</th>
                    <th>Date & Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?></td>
                        <td><?php echo htmlspecialchars($activity['activity']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($activity['log_time'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No activities recorded yet.</div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
