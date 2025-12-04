<?php
$pageTitle = 'Loans Management';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$loansStmt = $pdo->prepare("
    SELECT 
        l.*,
        u.full_name,
        g.group_name,
        COALESCE(SUM(r.amount), 0) as total_repaid,
        (l.principal * (1 + l.interest_rate/100)) as total_due,
        ((l.principal * (1 + l.interest_rate/100)) - COALESCE(SUM(r.amount), 0)) as balance
    FROM loans l
    LEFT JOIN users u ON l.user_id = u.user_id
    LEFT JOIN `groups` g ON l.group_id = g.group_id
    LEFT JOIN repayments r ON l.loan_id = r.loan_id
    GROUP BY l.loan_id
    ORDER BY l.disbursement_date DESC
");
$loansStmt->execute();
$loans = $loansStmt->fetchAll();

$membersStmt = $pdo->query("SELECT user_id, full_name, group_id FROM users WHERE status = 'active' ORDER BY full_name");
$members = $membersStmt->fetchAll();

$groupsStmt = $pdo->query("SELECT group_id, group_name FROM `groups` ORDER BY group_name");
$groups = $groupsStmt->fetchAll();
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>All Loans</h2>
        <?php if (canManageFinances()): ?>
            <div class="card-actions">
                <button class="btn btn-primary" onclick="showModal('addLoanModal')">Assign New Loan</button>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (count($loans) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Group</th>
                    <th>Principal</th>
                    <th>Interest Rate</th>
                    <th>Total Due</th>
                    <th>Total Repaid</th>
                    <th>Balance</th>
                    <th>Disbursement Date</th>
                    <th>Term (Months)</th>
                    <th>Status</th>
                    <?php if (canManageFinances()): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loans as $loan): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($loan['group_name']); ?></td>
                        <td>K<?php echo number_format($loan['principal'], 2); ?></td>
                        <td><?php echo number_format($loan['interest_rate'], 2); ?>%</td>
                        <td>K<?php echo number_format($loan['total_due'], 2); ?></td>
                        <td>K<?php echo number_format($loan['total_repaid'], 2); ?></td>
                        <td>K<?php echo number_format($loan['balance'], 2); ?></td>
                        <td><?php echo date('M d, Y', strtotime($loan['disbursement_date'])); ?></td>
                        <td><?php echo $loan['loan_term']; ?></td>
                        <td>
                            <?php if ($loan['status'] === 'paid'): ?>
                                <span class="badge badge-success">Paid</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Active</span>
                            <?php endif; ?>
                        </td>
                        <?php if (canManageFinances()): ?>
                            <td>
                                <div class="action-links">
                                    <?php if ($loan['status'] === 'active' && $loan['balance'] <= 0): ?>
                                        <form method="POST" action="../actions/add_loan.php" style="display: inline;">
                                            <input type="hidden" name="action" value="mark_paid">
                                            <input type="hidden" name="loan_id" value="<?php echo $loan['loan_id']; ?>">
                                            <button type="submit" class="btn btn-success btn-small">Mark Paid</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" action="../actions/delete.php" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to delete this loan?');">
                                        <input type="hidden" name="type" value="loan">
                                        <input type="hidden" name="id" value="<?php echo $loan['loan_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No loans found.</div>
    <?php endif; ?>
</div>

<?php if (canManageFinances()): ?>
<div id="addLoanModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Assign New Loan</h3>
            <button class="close" onclick="hideModal('addLoanModal')">&times;</button>
        </div>
        <form method="POST" action="../actions/add_loan.php">
            <input type="hidden" name="action" value="create">
            
            <div class="form-group">
                <label for="user_id">Member *</label>
                <select id="user_id" name="user_id" required onchange="updateLoanGroupId()">
                    <option value="">Select Member</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?php echo $member['user_id']; ?>" data-group="<?php echo $member['group_id']; ?>">
                            <?php echo htmlspecialchars($member['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="group_id">Group *</label>
                <select id="group_id" name="group_id" required>
                    <option value="">Select Group</option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo $group['group_id']; ?>">
                            <?php echo htmlspecialchars($group['group_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="principal">Principal Amount *</label>
                <input type="number" id="principal" name="principal" step="0.01" min="0.01" required>
            </div>
            
            <div class="form-group">
                <label for="interest_rate">Interest Rate (%) *</label>
                <input type="number" id="interest_rate" name="interest_rate" step="0.01" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="loan_term">Loan Term (Months) *</label>
                <input type="number" id="loan_term" name="loan_term" min="1" required>
            </div>
            
            <div class="form-group">
                <label for="disbursement_date">Disbursement Date *</label>
                <input type="date" id="disbursement_date" name="disbursement_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Assign Loan</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addLoanModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateLoanGroupId() {
    const userSelect = document.getElementById('user_id');
    const groupSelect = document.getElementById('group_id');
    const selectedOption = userSelect.options[userSelect.selectedIndex];
    const groupId = selectedOption.getAttribute('data-group');
    
    if (groupId) {
        groupSelect.value = groupId;
    }
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
