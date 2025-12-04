        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>VBMS</h3>
                <p>Village Banking System</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="members.php">Members</a></li>
                <li><a href="savings.php">Savings</a></li>
                <li><a href="loans.php">Loans</a></li>
                <li><a href="repayments.php">Repayments</a></li>
                <li><a href="reminders.php">Reminders</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </aside>
        <main class="main-content">
            <header class="top-header">
                <h1><?php echo $pageTitle ?? 'Dashboard'; ?></h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars(getFullName()); ?></span>
                    <span class="role-badge"><?php echo htmlspecialchars(getUserRole()); ?></span>
                </div>
            </header>
            <div class="content-area">
