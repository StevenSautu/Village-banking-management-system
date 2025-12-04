<?php
$pageTitle = 'Loan Repayments';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$repaymentsStmt = $pdo->prepare("
    SELECT 
        r.*,
        u.full_name,
        l.principal,
        l.interest_rate,
        rec.full_name as recorded_by_name
    FROM repayments r
    LEFT JOIN users u ON r.user_id = u.user_id
    LEFT JOIN loans l ON r.loan_id = l.loan_id
    LEFT JOIN users rec ON r.recorded_by = rec.user_id
    ORDER BY r.payment_date DESC
");
$repaymentsStmt->execute();
$repayments = $repaymentsStmt->fetchAll();

$activeLoansStmt = $pdo->prepare("
    SELECT 
        l.loan_id,
        l.user_id,
        u.full_name,
        l.principal,
        l.interest_rate,
        (l.principal * (1 + l.interest_rate/100)) as total_due,
        COALESCE(SUM(r.amount), 0) as total_repaid,
        ((l.principal * (1 + l.interest_rate/100)) - COALESCE(SUM(r.amount), 0)) as balance
    FROM loans l
    LEFT JOIN users u ON l.user_id = u.user_id
    LEFT JOIN repayments r ON l.loan_id = r.loan_id
    WHERE l.status = 'active'
    GROUP BY l.loan_id
    HAVING balance > 0
    ORDER BY u.full_name
");
$activeLoansStmt->execute();
$activeLoans = $activeLoansStmt->fetchAll();
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>All Repayments</h2>
        <?php if (canManageFinances()): ?>
            <div class="card-actions">
                <button class="btn btn-primary" onclick="showModal('addRepaymentModal')">Record Repayment</button>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (count($repayments) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Payment Date</th>
                    <th>Member</th>
                    <th>Loan Principal</th>
                    <th>Amount Paid</th>
                    <th>Recorded By</th>
                    <?php if (canManageFinances()): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($repayments as $repayment): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($repayment['payment_date'])); ?></td>
                        <td><?php echo htmlspecialchars($repayment['full_name']); ?></td>
                        <td>K<?php echo number_format($repayment['principal'], 2); ?></td>
                        <td>K<?php echo number_format($repayment['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($repayment['recorded_by_name'] ?? 'N/A'); ?></td>
                        <?php if (canManageFinances()): ?>
                            <td>
                                <form method="POST" action="../actions/delete.php" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to delete this repayment?');">
                                    <input type="hidden" name="type" value="repayment">
                                    <input type="hidden" name="id" value="<?php echo $repayment['repayment_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No repayment records found.</div>
    <?php endif; ?>
</div>

<?php if (canManageFinances()): ?>
<div id="addRepaymentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Record Loan Repayment</h3>
            <button class="close" onclick="hideModal('addRepaymentModal')">&times;</button>
        </div>
        <form method="POST" action="../actions/add_repayment.php">
            <div class="form-group">
                <label for="loan_id">Active Loan *</label>
                <select id="loan_id" name="loan_id" required onchange="updateRepaymentInfo()">
                    <option value="">Select Loan</option>
                    <?php foreach ($activeLoans as $loan): ?>
                        <option value="<?php echo $loan['loan_id']; ?>" 
                                data-user="<?php echo $loan['user_id']; ?>"
                                data-balance="<?php echo $loan['balance']; ?>"
                                data-member="<?php echo htmlspecialchars($loan['full_name']); ?>">
                            <?php echo htmlspecialchars($loan['full_name']); ?> - 
                            Principal: K<?php echo number_format($loan['principal'], 2); ?> - 
                            Balance: K<?php echo number_format($loan['balance'], 2); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <input type="hidden" id="user_id" name="user_id">
            
            <div id="loanInfo" style="display: none; background: #f0f0f0; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                <p style="margin: 5px 0;"><strong>Member:</strong> <span id="memberName"></span></p>
                <p style="margin: 5px 0;"><strong>Outstanding Balance:</strong> K<span id="balanceAmount"></span></p>
            </div>
            
            <div class="form-group">
                <label for="amount">Payment Amount *</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" required>
            </div>
            
            <div class="form-group">
                <label for="payment_date">Payment Date *</label>
                <input type="date" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Record Repayment</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addRepaymentModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateRepaymentInfo() {
    const loanSelect = document.getElementById('loan_id');
    const selectedOption = loanSelect.options[loanSelect.selectedIndex];
    const userId = selectedOption.getAttribute('data-user');
    const balance = selectedOption.getAttribute('data-balance');
    const memberName = selectedOption.getAttribute('data-member');
    
    document.getElementById('user_id').value = userId || '';
    
    if (userId && balance) {
        document.getElementById('memberName').textContent = memberName;
        document.getElementById('balanceAmount').textContent = parseFloat(balance).toFixed(2);
        document.getElementById('loanInfo').style.display = 'block';
    } else {
        document.getElementById('loanInfo').style.display = 'none';
    }
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
