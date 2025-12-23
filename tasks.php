<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$task_id = $_GET['view'] ?? null;
$message = '';

// Handle participation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participate'])) {
    $task_id_post = $_POST['task_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check if already participated
    $stmt = $pdo->prepare("SELECT id FROM task_participants WHERE task_id = ? AND user_id = ?");
    $stmt->execute([$task_id_post, $user_id]);
    
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO task_participants (task_id, user_id) VALUES (?, ?)");
        $stmt->execute([$task_id_post, $user_id]);
        $message = 'You have successfully participated in this task!';
    } else {
        $message = 'You are already participating in this task.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $task_id_post = $_POST['task_id'];
    $user_id = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("DELETE FROM task_participants WHERE task_id = ? AND user_id = ?");
    $stmt->execute([$task_id_post, $user_id]);
    $message = 'You have withdrawn from this task.';
}

if ($task_id) {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if ($task) {
        $stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
        $stmt->execute([$task_id]);
        $schedules = $stmt->fetchAll();
        
        // Check if user is participating
        $stmt = $pdo->prepare("SELECT id FROM task_participants WHERE task_id = ? AND user_id = ?");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
        $is_participating = $stmt->fetch() ? true : false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks</title>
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
        <h1>Tasks</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($task) && $task): ?>
            <div class="section">
                <h2><?php echo htmlspecialchars($task['task_name']); ?></h2>
                <p><strong>Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $task['task_type'])); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($task['description'] ?? 'No description'); ?></p>
                <p><strong>Due Date:</strong> <?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'N/A'; ?></p>
                <p><strong>Status:</strong> <span class="badge badge-<?php echo $task['status']; ?>"><?php echo ucfirst($task['status']); ?></span></p>
                
                <?php if (!empty($schedules)): ?>
                    <h3>Marking Criteria</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Criteria</th>
                                <th>Max Marks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($schedule['criteria_name']); ?></td>
                                <td><?php echo number_format($schedule['max_marks'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <?php if ($task['status'] === 'active'): ?>
                        <?php if ($is_participating): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <button type="submit" name="withdraw" class="btn btn-danger" onclick="return confirm('Are you sure you want to withdraw from this task?');">Withdraw Participation</button>
                            </form>
                            <span style="margin-left: 10px; color: green; font-weight: bold;">✓ You are participating in this task</span>
                        <?php else: ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <button type="submit" name="participate" class="btn btn-primary">Participate in This Task</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if (($task['task_type'] === 'group_presentation' || $task['task_type'] === 'presentation' || $task['task_type'] === 'group_work') && (isset($_SESSION['group_id']) || isOverallLeader())): ?>
                        <a href="evaluate.php?task=<?php echo $task['id']; ?>" class="btn btn-primary" style="margin-left: 10px;">Evaluate Other Groups</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="section">
                <h2>All Active Tasks</h2>
                <?php
                $tasks = $pdo->query("SELECT * FROM tasks WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();
                if (empty($tasks)): ?>
                    <p>No active tasks available.</p>
                <?php else: ?>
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
                                    <?php if (($task['task_type'] === 'group_presentation' || $task['task_type'] === 'presentation' || $task['task_type'] === 'group_work') && (isset($_SESSION['group_id']) || isOverallLeader())): ?>
                                        <a href="evaluate.php?task=<?php echo $task['id']; ?>" class="btn btn-sm btn-primary">Evaluate Groups</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>