<?php
$pageTitle = 'Savings Management';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$savingsStmt = $pdo->prepare("
    SELECT s.*, u.full_name, g.group_name, r.full_name as recorded_by_name
    FROM savings s
    LEFT JOIN users u ON s.user_id = u.user_id
    LEFT JOIN `groups` g ON s.group_id = g.group_id
    LEFT JOIN users r ON s.recorded_by = r.user_id
    ORDER BY s.savings_date DESC
");
$savingsStmt->execute();
$savings = $savingsStmt->fetchAll();

$totalByMemberStmt = $pdo->prepare("
    SELECT u.full_name, SUM(s.amount) as total_savings
    FROM savings s
    JOIN users u ON s.user_id = u.user_id
    GROUP BY s.user_id
    ORDER BY total_savings DESC
");
$totalByMemberStmt->execute();
$totalByMember = $totalByMemberStmt->fetchAll();

$totalByGroupStmt = $pdo->prepare("
    SELECT g.group_name, SUM(s.amount) as total_savings
    FROM savings s
    JOIN `groups` g ON s.group_id = g.group_id
    GROUP BY s.group_id
    ORDER BY total_savings DESC
");
$totalByGroupStmt->execute();
$totalByGroup = $totalByGroupStmt->fetchAll();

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

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Total Savings by Member</h2>
        </div>
        <?php if (count($totalByMember) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Total Savings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($totalByMember as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['full_name']); ?></td>
                            <td>K<?php echo number_format($item['total_savings'], 2); ?></td>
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
            <h2>Total Savings by Group</h2>
        </div>
        <?php if (count($totalByGroup) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Group</th>
                        <th>Total Savings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($totalByGroup as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['group_name']); ?></td>
                            <td>K<?php echo number_format($item['total_savings'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">No savings data available.</div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Savings History</h2>
        <?php if (canManageFinances()): ?>
            <div class="card-actions">
                <button class="btn btn-primary" onclick="showModal('addSavingModal')">Record Saving</button>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (count($savings) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Member</th>
                    <th>Group</th>
                    <th>Amount</th>
                    <th>Recorded By</th>
                    <?php if (canManageFinances()): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($savings as $saving): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($saving['savings_date'])); ?></td>
                        <td><?php echo htmlspecialchars($saving['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($saving['group_name']); ?></td>
                        <td>K<?php echo number_format($saving['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($saving['recorded_by_name'] ?? 'N/A'); ?></td>
                        <?php if (canManageFinances()): ?>
                            <td>
                                <form method="POST" action="../actions/delete.php" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to delete this saving record?');">
                                    <input type="hidden" name="type" value="saving">
                                    <input type="hidden" name="id" value="<?php echo $saving['savings_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No savings records found.</div>
    <?php endif; ?>
</div>

<?php if (canManageFinances()): ?>
<div id="addSavingModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Record New Saving</h3>
            <button class="close" onclick="hideModal('addSavingModal')">&times;</button>
        </div>
        <form method="POST" action="../actions/add_saving.php">
            <div class="form-group">
                <label for="user_id">Member *</label>
                <select id="user_id" name="user_id" required onchange="updateGroupId()">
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
                <label for="amount">Amount *</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" required>
            </div>
            
            <div class="form-group">
                <label for="savings_date">Date *</label>
                <input type="date" id="savings_date" name="savings_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Record Saving</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addSavingModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateGroupId() {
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
