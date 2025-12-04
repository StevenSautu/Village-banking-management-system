<?php
$pageTitle = 'Members Management';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/sidebar.php';

requireRole(['admin']);

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$membersStmt = $pdo->prepare("
    SELECT u.*, g.group_name 
    FROM users u 
    LEFT JOIN `groups` g ON u.group_id = g.group_id 
    ORDER BY u.created_at DESC
");
$membersStmt->execute();
$members = $membersStmt->fetchAll();

$groupsStmt = $pdo->query("SELECT * FROM `groups` ORDER BY group_name");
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
        <h2>All Members</h2>
        <div class="card-actions">
            <button class="btn btn-primary" onclick="showModal('addMemberModal')">Add New Member</button>
        </div>
    </div>
    
    <?php if (count($members) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Group</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                        <td><?php echo htmlspecialchars($member['phone']); ?></td>
                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                        <td><?php echo htmlspecialchars($member['group_name'] ?? 'N/A'); ?></td>
                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($member['role']); ?></span></td>
                        <td>
                            <?php if ($member['status'] === 'active'): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-links">
                                <?php if ($member['user_id'] != getUserId()): ?>
                                    <form method="POST" action="../actions/delete.php" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to delete this member?');">
                                        <input type="hidden" name="type" value="member">
                                        <input type="hidden" name="id" value="<?php echo $member['user_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">No members found.</div>
    <?php endif; ?>
</div>

<div id="addMemberModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New Member</h3>
            <button class="close" onclick="hideModal('addMemberModal')">&times;</button>
        </div>
        <form method="POST" action="../actions/add_member.php">
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone">
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email">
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
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="member">Member</option>
                    <option value="treasurer">Treasurer</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Add Member</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addMemberModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
