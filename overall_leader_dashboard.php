<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

// Only allow overall_leaders
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'overall_leader') {
    header('Location: dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get all groups
$groups = $pdo->query("SELECT g.*, u.name as leader_name FROM `groups` g LEFT JOIN users u ON g.group_leader_id = u.id ORDER BY g.group_name")->fetchAll();

// Get active tasks
$tasks = $pdo->query("SELECT * FROM tasks WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();

// Get task participation summary
$task_participation = $pdo->query("
    SELECT t.task_name, COUNT(tp.group_id) as participating_groups, t.max_groups
    FROM tasks t
    LEFT JOIN task_participants tp ON t.id = tp.task_id
    WHERE t.status = 'active'
    GROUP BY t.id
    ORDER BY t.created_at DESC
")->fetchAll();

// Get overall statistics
$total_groups = $pdo->query("SELECT COUNT(*) FROM `groups`")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'active'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overall Leader Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Class Management System - Overall Leader</h2>
            <div class="nav-links">
                <a href="overall_leader_dashboard.php">Dashboard</a>
                <a href="tasks.php">All Tasks</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> (Overall Leader)</h1>

        <div class="section">
            <h2>System Overview</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $total_groups; ?></h3>
                    <p>Total Groups</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Users</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $total_tasks; ?></h3>
                    <p>Active Tasks</p>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>All Groups</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Group Name</th>
                        <th>Leader</th>
                        <th>Members</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $group): ?>
                        <?php
                        $member_count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE group_id = ?");
                        $member_count->execute([$group['id']]);
                        $count = $member_count->fetchColumn();
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                            <td><?php echo htmlspecialchars($group['leader_name'] ?? 'No Leader'); ?></td>
                            <td><?php echo $count; ?> members</td>
                            <td>
                                <a href="group.php?group_id=<?php echo $group['id']; ?>" class="btn btn-sm">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h2>Active Tasks & Participation</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Type</th>
                        <th>Participating Groups</th>
                        <th>Max Groups</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($task_participation as $task): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                            <td><?php echo ucfirst($task['type']); ?></td>
                            <td><?php echo $task['participating_groups']; ?></td>
                            <td><?php echo $task['max_groups'] ?? 'Unlimited'; ?></td>
                            <td><?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'No due date'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h2>Recent Activity</h2>
            <div class="activity-feed">
                <?php
                // Get recent task participations
                $recent_participations = $pdo->query("
                    SELECT tp.created_at, g.group_name, t.task_name
                    FROM task_participants tp
                    JOIN `groups` g ON tp.group_id = g.id
                    JOIN tasks t ON tp.task_id = t.id
                    ORDER BY tp.created_at DESC
                    LIMIT 10
                ")->fetchAll();

                if (empty($recent_participations)): ?>
                    <p>No recent activity.</p>
                <?php else: ?>
                    <?php foreach ($recent_participations as $activity): ?>
                        <div class="activity-item">
                            <span class="activity-time"><?php echo date('M d, H:i', strtotime($activity['created_at'])); ?></span>
                            <span class="activity-text">
                                Group <strong><?php echo htmlspecialchars($activity['group_name']); ?></strong>
                                joined task <strong><?php echo htmlspecialchars($activity['task_name']); ?></strong>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #dee2e6;
        }

        .stat-card h3 {
            margin: 0;
            font-size: 2em;
            color: #007bff;
        }

        .stat-card p {
            margin: 5px 0 0 0;
            color: #6c757d;
        }

        .activity-feed {
            max-height: 300px;
            overflow-y: auto;
        }

        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .activity-time {
            color: #6c757d;
            font-size: 0.9em;
        }

        .activity-text {
            flex: 1;
            margin-left: 15px;
        }
    </style>
</body>
</html>