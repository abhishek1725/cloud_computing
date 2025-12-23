<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get individual marks
$individual_marks = $pdo->prepare("
    SELECT im.marks, im.comments, ms.criteria_name, t.task_name, t.task_type
    FROM individual_marks im
    JOIN mark_schedules ms ON im.mark_schedule_id = ms.id
    JOIN tasks t ON im.task_id = t.id
    WHERE im.user_id = ?
    ORDER BY t.task_name, ms.criteria_name
");
$individual_marks->execute([$user_id]);
$marks = $individual_marks->fetchAll();

// Get group marks if user is in a group
$group_marks = [];
if (isset($_SESSION['group_id']) && $_SESSION['group_id']) {
    $group_id = $_SESSION['group_id'];
    $group_marks = $pdo->prepare("
        SELECT gm.marks, gm.comments, ms.criteria_name, t.task_name, u.name as evaluator_name
        FROM group_marks gm
        JOIN mark_schedules ms ON gm.mark_schedule_id = ms.id
        JOIN tasks t ON gm.task_id = t.id
        JOIN users u ON u.group_id = gm.evaluator_group_id
        WHERE gm.evaluated_group_id = ? AND u.id != ?
        ORDER BY t.task_name, ms.criteria_name
    ");
    $group_marks->execute([$group_id, $user_id]);
    $group_marks = $group_marks->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Marks</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Class Management System</h2>
            <div class="nav-links">
                <?php if (isOverallLeader()): ?>
                    <a href="overall_leader_dashboard.php">Dashboard</a>
                <?php else: ?>
                    <a href="dashboard.php">Dashboard</a>
                <?php endif; ?>
                <a href="tasks.php">Tasks</a>
                <a href="marks.php">My Marks</a>
                <?php if (!isOverallLeader()): ?>
                    <a href="group.php">My Group</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <h1>My Marks</h1>
        
        <div class="section">
            <h2>Individual Marks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Type</th>
                        <th>Criteria</th>
                        <th>Marks</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($marks)): ?>
                        <tr><td colspan="5">No individual marks available</td></tr>
                    <?php else: ?>
                        <?php foreach ($marks as $mark): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mark['task_name']); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $mark['task_type'])); ?></td>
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
            <h2>Group Marks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Criteria</th>
                        <th>Marks</th>
                        <th>Comments</th>
                        <th>Evaluator</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($group_marks as $mark): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($mark['task_name']); ?></td>
                        <td><?php echo htmlspecialchars($mark['criteria_name']); ?></td>
                        <td><?php echo number_format($mark['marks'], 2); ?></td>
                        <td><?php echo htmlspecialchars($mark['comments'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($mark['evaluator_name']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>