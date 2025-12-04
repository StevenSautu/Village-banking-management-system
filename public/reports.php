<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

$memberSavingsStmt = $pdo->prepare("
    SELECT 
        u.full_name,
        g.group_name,
        COALESCE(SUM(s.amount), 0) as total_savings,
        COUNT(s.savings_id) as savings_count
    FROM users u
    LEFT JOIN `groups` g ON u.group_id = g.group_id
    LEFT JOIN savings s ON u.user_id = s.user_id
    WHERE u.status = 'active'
    GROUP BY u.user_id
    ORDER BY total_savings DESC
");
$memberSavingsStmt->execute();
$memberSavings = $memberSavingsStmt->fetchAll();

$loansIssuedStmt = $pdo->prepare("
    SELECT 
        u.full_name,
        g.group_name,
        l.principal,
        l.interest_rate,
        (l.principal * (1 + l.interest_rate/100)) as total_due,
        l.disbursement_date,
        l.loan_term,
        l.status
    FROM loans l
    LEFT JOIN users u ON l.user_id = u.user_id
    LEFT JOIN `groups` g ON l.group_id = g.group_id
    ORDER BY l.disbursement_date DESC
");
$loansIssuedStmt->execute();
$loansIssued = $loansIssuedStmt->fetchAll();

$loanBalancesStmt = $pdo->prepare("
    SELECT 
        u.full_name,
        l.principal,
        l.interest_rate,
        (l.principal * (1 + l.interest_rate/100)) as total_due,
        COALESCE(SUM(r.amount), 0) as total_repaid,
        ((l.principal * (1 + l.interest_rate/100)) - COALESCE(SUM(r.amount), 0)) as balance,
        l.status
    FROM loans l
    LEFT JOIN users u ON l.user_id = u.user_id
    LEFT JOIN repayments r ON l.loan_id = r.loan_id
    GROUP BY l.loan_id
    ORDER BY balance DESC
");
$loanBalancesStmt->execute();
$loanBalances = $loanBalancesStmt->fetchAll();

$repaymentHistoryStmt = $pdo->prepare("
    SELECT 
        r.payment_date,
        u.full_name,
        l.principal as loan_principal,
        r.amount,
        rec.full_name as recorded_by
    FROM repayments r
    LEFT JOIN users u ON r.user_id = u.user_id
    LEFT JOIN loans l ON r.loan_id = l.loan_id
    LEFT JOIN users rec ON r.recorded_by = rec.user_id
    ORDER BY r.payment_date DESC
");
$repaymentHistoryStmt->execute();
$repaymentHistory = $repaymentHistoryStmt->fetchAll();

$groupPerformanceStmt = $pdo->prepare("
    SELECT 
        g.group_name,
        COUNT(DISTINCT u.user_id) as total_members,
        COALESCE(SUM(s.amount), 0) as total_savings,
        COUNT(DISTINCT l.loan_id) as total_loans,
        COALESCE(SUM(l.principal), 0) as total_loans_disbursed
    FROM `groups` g
    LEFT JOIN users u ON g.group_id = u.group_id AND u.status = 'active'
    LEFT JOIN savings s ON g.group_id = s.group_id
    LEFT JOIN loans l ON g.group_id = l.group_id
    GROUP BY g.group_id
    ORDER BY g.group_name
");
$groupPerformanceStmt->execute();
$groupPerformance = $groupPerformanceStmt->fetchAll();

if (isset($_GET['export'])) {
    $exportType = $_GET['export'];
    
    if ($exportType === 'excel') {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="VBMS_Report_' . date('Y-m-d') . '.xls"');
        
        echo "<html><head><meta charset='UTF-8'></head><body>";
        
        echo "<h2>VBMS Complete Report - " . date('F d, Y') . "</h2>";
        
        echo "<h3>Member Savings Summary</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Member</th><th>Group</th><th>Total Savings</th><th>Number of Deposits</th></tr>";
        foreach ($memberSavings as $ms) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($ms['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($ms['group_name']) . "</td>";
            echo "<td>K" . number_format($ms['total_savings'], 2) . "</td>";
            echo "<td>" . $ms['savings_count'] . "</td>";
            echo "</tr>";
        }
        echo "</table><br><br>";
        
        echo "<h3>Loans Issued</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Member</th><th>Group</th><th>Principal</th><th>Interest Rate</th><th>Total Due</th><th>Disbursement Date</th><th>Term (Months)</th><th>Status</th></tr>";
        foreach ($loansIssued as $li) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($li['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($li['group_name']) . "</td>";
            echo "<td>K" . number_format($li['principal'], 2) . "</td>";
            echo "<td>" . number_format($li['interest_rate'], 2) . "%</td>";
            echo "<td>K" . number_format($li['total_due'], 2) . "</td>";
            echo "<td>" . date('M d, Y', strtotime($li['disbursement_date'])) . "</td>";
            echo "<td>" . $li['loan_term'] . "</td>";
            echo "<td>" . ucfirst($li['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table><br><br>";
        
        echo "<h3>Loan Balances</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Member</th><th>Principal</th><th>Total Due</th><th>Total Repaid</th><th>Balance</th><th>Status</th></tr>";
        foreach ($loanBalances as $lb) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($lb['full_name']) . "</td>";
            echo "<td>K" . number_format($lb['principal'], 2) . "</td>";
            echo "<td>K" . number_format($lb['total_due'], 2) . "</td>";
            echo "<td>K" . number_format($lb['total_repaid'], 2) . "</td>";
            echo "<td>K" . number_format($lb['balance'], 2) . "</td>";
            echo "<td>" . ucfirst($lb['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table><br><br>";
        
        echo "<h3>Repayment History</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Date</th><th>Member</th><th>Loan Principal</th><th>Amount Paid</th><th>Recorded By</th></tr>";
        foreach ($repaymentHistory as $rh) {
            echo "<tr>";
            echo "<td>" . date('M d, Y', strtotime($rh['payment_date'])) . "</td>";
            echo "<td>" . htmlspecialchars($rh['full_name']) . "</td>";
            echo "<td>K" . number_format($rh['loan_principal'], 2) . "</td>";
            echo "<td>K" . number_format($rh['amount'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($rh['recorded_by']) . "</td>";
            echo "</tr>";
        }
        echo "</table><br><br>";
        
        echo "<h3>Group Performance</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Group</th><th>Total Members</th><th>Total Savings</th><th>Total Loans</th><th>Total Loans Disbursed</th></tr>";
        foreach ($groupPerformance as $gp) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($gp['group_name']) . "</td>";
            echo "<td>" . $gp['total_members'] . "</td>";
            echo "<td>K" . number_format($gp['total_savings'], 2) . "</td>";
            echo "<td>" . $gp['total_loans'] . "</td>";
            echo "<td>K" . number_format($gp['total_loans_disbursed'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "</body></html>";
        exit;
    }
    
    if ($exportType === 'pdf') {
        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Disposition: attachment; filename="VBMS_Report_' . date('Y-m-d') . '.html"');
        
        echo "<!DOCTYPE html>";
        echo "<html><head><meta charset='UTF-8'>";
        echo "<style>";
        echo "body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }";
        echo "h2 { color: #F13225; text-align: center; }";
        echo "h3 { color: #333; margin-top: 20px; border-bottom: 2px solid #F13225; padding-bottom: 5px; }";
        echo "table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }";
        echo "th { background-color: #F13225; color: white; padding: 8px; text-align: left; }";
        echo "td { padding: 6px; border-bottom: 1px solid #ddd; }";
        echo "tr:nth-child(even) { background-color: #f9f9f9; }";
        echo "@media print { body { margin: 0; } }";
        echo "</style></head><body>";
        
        echo "<h2>VBMS Complete Report</h2>";
        echo "<p style='text-align: center;'>Generated on " . date('F d, Y h:i A') . "</p>";
        
        echo "<h3>Member Savings Summary</h3>";
        echo "<table><tr><th>Member</th><th>Group</th><th>Total Savings</th><th>Deposits</th></tr>";
        foreach ($memberSavings as $ms) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($ms['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($ms['group_name']) . "</td>";
            echo "<td>K" . number_format($ms['total_savings'], 2) . "</td>";
            echo "<td>" . $ms['savings_count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>Loans Issued</h3>";
        echo "<table><tr><th>Member</th><th>Group</th><th>Principal</th><th>Interest</th><th>Total Due</th><th>Date</th><th>Status</th></tr>";
        foreach ($loansIssued as $li) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($li['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($li['group_name']) . "</td>";
            echo "<td>K" . number_format($li['principal'], 2) . "</td>";
            echo "<td>" . number_format($li['interest_rate'], 2) . "%</td>";
            echo "<td>K" . number_format($li['total_due'], 2) . "</td>";
            echo "<td>" . date('M d, Y', strtotime($li['disbursement_date'])) . "</td>";
            echo "<td>" . ucfirst($li['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>Loan Balances</h3>";
        echo "<table><tr><th>Member</th><th>Principal</th><th>Total Due</th><th>Repaid</th><th>Balance</th><th>Status</th></tr>";
        foreach ($loanBalances as $lb) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($lb['full_name']) . "</td>";
            echo "<td>K" . number_format($lb['principal'], 2) . "</td>";
            echo "<td>K" . number_format($lb['total_due'], 2) . "</td>";
            echo "<td>K" . number_format($lb['total_repaid'], 2) . "</td>";
            echo "<td>K" . number_format($lb['balance'], 2) . "</td>";
            echo "<td>" . ucfirst($lb['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>Repayment History</h3>";
        echo "<table><tr><th>Date</th><th>Member</th><th>Loan Principal</th><th>Amount Paid</th><th>Recorded By</th></tr>";
        foreach ($repaymentHistory as $rh) {
            echo "<tr>";
            echo "<td>" . date('M d, Y', strtotime($rh['payment_date'])) . "</td>";
            echo "<td>" . htmlspecialchars($rh['full_name']) . "</td>";
            echo "<td>K" . number_format($rh['loan_principal'], 2) . "</td>";
            echo "<td>K" . number_format($rh['amount'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($rh['recorded_by']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>Group Performance</h3>";
        echo "<table><tr><th>Group</th><th>Members</th><th>Total Savings</th><th>Loans</th><th>Loans Disbursed</th></tr>";
        foreach ($groupPerformance as $gp) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($gp['group_name']) . "</td>";
            echo "<td>" . $gp['total_members'] . "</td>";
            echo "<td>K" . number_format($gp['total_savings'], 2) . "</td>";
            echo "<td>" . $gp['total_loans'] . "</td>";
            echo "<td>K" . number_format($gp['total_loans_disbursed'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "</body></html>";
        exit;
    }
}
?>

<div class="card">
    <div class="card-header">
        <h2>Generate Reports</h2>
        <div class="card-actions">
            <a href="reports.php?export=excel" class="btn btn-success">Export to Excel</a>
            <a href="reports.php?export=pdf" class="btn btn-danger">Export to PDF</a>
        </div>
    </div>
    
    <p style="padding: 20px; color: #666;">
        Click the buttons above to generate and download comprehensive reports in Excel or PDF format.
        Reports include all financial data, member information, loans, repayments, and group performance.
    </p>
</div>

<div class="card">
    <div class="card-header">
        <h2>Member Savings Summary</h2>
    </div>
    <?php if (count($memberSavings) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Group</th>
                    <th>Total Savings</th>
                    <th>Number of Deposits</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($memberSavings as $ms): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ms['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($ms['group_name']); ?></td>
                        <td>K<?php echo number_format($ms['total_savings'], 2); ?></td>
                        <td><?php echo $ms['savings_count']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No savings data available.</div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2>Loan Balances</h2>
    </div>
    <?php if (count($loanBalances) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Principal</th>
                    <th>Total Due</th>
                    <th>Total Repaid</th>
                    <th>Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loanBalances as $lb): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($lb['full_name']); ?></td>
                        <td>K<?php echo number_format($lb['principal'], 2); ?></td>
                        <td>K<?php echo number_format($lb['total_due'], 2); ?></td>
                        <td>K<?php echo number_format($lb['total_repaid'], 2); ?></td>
                        <td>K<?php echo number_format($lb['balance'], 2); ?></td>
                        <td>
                            <?php if ($lb['status'] === 'paid'): ?>
                                <span class="badge badge-success">Paid</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Active</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No loan data available.</div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2>Group Performance Summary</h2>
    </div>
    <?php if (count($groupPerformance) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Group Name</th>
                    <th>Total Members</th>
                    <th>Total Savings</th>
                    <th>Total Loans</th>
                    <th>Total Loans Disbursed</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($groupPerformance as $gp): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($gp['group_name']); ?></td>
                        <td><?php echo $gp['total_members']; ?></td>
                        <td>K<?php echo number_format($gp['total_savings'], 2); ?></td>
                        <td><?php echo $gp['total_loans']; ?></td>
                        <td>K<?php echo number_format($gp['total_loans_disbursed'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No group data available.</div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
