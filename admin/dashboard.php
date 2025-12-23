<?php
require_once '../config/database.php';
require_once '../config/session.php';
requireAdmin();

// Get statistics
$stats = [
    'total_groups' => $pdo->query("SELECT COUNT(*) FROM `groups`")->fetchColumn(),
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'active_tasks' => $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'active'")->fetchColumn(),
    'total_tasks' => $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn()
];

// Get recent tasks
$recent_tasks = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Admin Dashboard</h2>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="tasks.php">Tasks</a>
                <a href="marks.php">Marks</a>
                <a href="users.php">Users & Groups</a>
                <a href="reports.php">Reports</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?></h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $stats['total_groups']; ?></h3>
                <p>Total Groups</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_users']; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['active_tasks']; ?></h3>
                <p>Active Tasks</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_tasks']; ?></h3>
                <p>Total Tasks</p>
            </div>
        </div>
        
        <div class="section">
            <h2>Recent Tasks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_tasks)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">No tasks created yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_tasks as $task): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $task['task_type'])); ?></td>
                            <td><span class="badge badge-<?php echo $task['status']; ?>"><?php echo ucfirst($task['status']); ?></span></td>
                            <td><?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'N/A'; ?></td>
                            <td>
                                <a href="tasks.php?view=<?php echo $task['id']; ?>" class="btn btn-sm">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>