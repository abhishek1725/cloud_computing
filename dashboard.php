<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$group_id = $_SESSION['group_id'] ?? null;

// Get user's group members
$group_members = [];
if ($group_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE group_id = ? ORDER BY name");
    $stmt->execute([$group_id]);
    $group_members = $stmt->fetchAll();
}

// Get active tasks
$tasks = $pdo->query("SELECT * FROM tasks WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();

// Get user's marks
$user_marks = $pdo->prepare("
    SELECT t.task_name, ms.criteria_name, im.marks, im.comments
    FROM individual_marks im
    JOIN tasks t ON im.task_id = t.id
    JOIN mark_schedules ms ON im.mark_schedule_id = ms.id
    WHERE im.user_id = ?
    ORDER BY t.created_at DESC
");
$user_marks->execute([$user_id]);
$marks = $user_marks->fetchAll();

// Get group marks
$group_marks = [];
if ($group_id) {
    $stmt = $pdo->prepare("
        SELECT t.task_name, ms.criteria_name, SUM(gm.marks) as total_marks
        FROM group_marks gm
        JOIN tasks t ON gm.task_id = t.id
        JOIN mark_schedules ms ON gm.mark_schedule_id = ms.id
        WHERE gm.evaluated_group_id = ?
        GROUP BY t.id, ms.id
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$group_id]);
    $group_marks = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Class Management System</h2>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="tasks.php">Tasks</a>
                <a href="marks.php">My Marks</a>
                <a href="group.php">My Group</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></h1>
        
        <div class="section">
            <h2>My Information</h2>
            <div class="info-card">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                <p><strong>Group:</strong> <?php echo htmlspecialchars($_SESSION['group_name'] ?? 'No Group'); ?></p>
                <p><strong>Role:</strong> <?php 
                    $role = $_SESSION['role'] ?? 'member';
                    if ($role === 'overall_leader') {
                        echo 'Overall Leader';
                    } elseif ($role === 'leader') {
                        echo 'Group Leader';
                    } else {
                        echo ucfirst($role);
                    }
                ?></p>
            </div>
        </div>
        
        <div class="section">
            <h2>Active Tasks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Type</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $task['task_type'])); ?></td>
                        <td><?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'N/A'; ?></td>
                        <td>
                            <a href="tasks.php?view=<?php echo $task['id']; ?>" class="btn btn-sm">View Details</a>
                            <?php if (($task['task_type'] === 'group_presentation' || $task['task_type'] === 'presentation' || $task['task_type'] === 'group_work') && ($group_id || isOverallLeader())): ?>
                                <a href="evaluate.php?task=<?php echo $task['id']; ?>" class="btn btn-sm btn-primary">Evaluate Groups</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>My Individual Marks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Criteria</th>
                        <th>Marks</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($marks)): ?>
                        <tr><td colspan="4">No marks available</td></tr>
                    <?php else: ?>
                        <?php foreach ($marks as $mark): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mark['task_name']); ?></td>
                            <td><?php echo htmlspecialchars($mark['criteria_name']); ?></td>
                            <td><?php echo number_format($mark['marks'], 2); ?></td>
                            <td><?php echo htmlspecialchars($mark['comments'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (!empty($group_marks)): ?>
        <div class="section">
            <h2>My Group Marks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Criteria</th>
                        <th>Total Marks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($group_marks as $mark): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($mark['task_name']); ?></td>
                        <td><?php echo htmlspecialchars($mark['criteria_name']); ?></td>
                        <td><?php echo number_format($mark['total_marks'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>