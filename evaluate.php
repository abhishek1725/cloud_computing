<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$task_id = $_GET['task'] ?? null;
$evaluator_group_id = $_SESSION['group_id'] ?? null;
$evaluator_user_id = null;

// Check if user is overall_leader
if (isOverallLeader()) {
    $evaluator_user_id = $_SESSION['user_id'];
} elseif (!$evaluator_group_id) {
    header('Location: dashboard.php');
    exit();
}

$message = '';

if (!$task_id) {
    header('Location: dashboard.php');
    exit();
}

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task || ($task['task_type'] !== 'group_presentation' && $task['task_type'] !== 'presentation' && $task['task_type'] !== 'group_work')) {
    header('Location: dashboard.php');
    exit();
}

// Get mark schedules
$stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
$stmt->execute([$task_id]);
$schedules = $stmt->fetchAll();

// Get all groups to evaluate
if ($evaluator_user_id) {
    // Overall leader can evaluate all groups
    $stmt = $pdo->prepare("SELECT * FROM groups ORDER BY group_name");
    $stmt->execute();
} else {
    // Regular groups evaluate all except their own
    $stmt = $pdo->prepare("SELECT * FROM groups WHERE id != ? ORDER BY group_name");
    $stmt->execute([$evaluator_group_id]);
}
$groups = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $evaluated_group_id = $_POST['evaluated_group_id'];
    $mark_schedule_id = $_POST['mark_schedule_id'];
    $marks = $_POST['marks'];
    $comments = $_POST['comments'] ?? '';
    
    // Check if already evaluated
    if ($evaluator_user_id) {
        // Overall leader evaluation
        $stmt = $pdo->prepare("SELECT id FROM group_marks 
                               WHERE task_id = ? AND evaluated_group_id = ? 
                               AND evaluator_user_id = ? AND mark_schedule_id = ?");
        $stmt->execute([$task_id, $evaluated_group_id, $evaluator_user_id, $mark_schedule_id]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE group_marks SET marks = ?, comments = ? 
                                   WHERE task_id = ? AND evaluated_group_id = ? 
                                   AND evaluator_user_id = ? AND mark_schedule_id = ?");
            $stmt->execute([$marks, $comments, $task_id, $evaluated_group_id, $evaluator_user_id, $mark_schedule_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO group_marks (task_id, evaluated_group_id, evaluator_user_id, mark_schedule_id, marks, comments) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$task_id, $evaluated_group_id, $evaluator_user_id, $mark_schedule_id, $marks, $comments]);
        }
    } else {
        // Group evaluation
        $stmt = $pdo->prepare("SELECT id FROM group_marks 
                               WHERE task_id = ? AND evaluated_group_id = ? 
                               AND evaluator_group_id = ? AND mark_schedule_id = ?");
        $stmt->execute([$task_id, $evaluated_group_id, $evaluator_group_id, $mark_schedule_id]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE group_marks SET marks = ?, comments = ? 
                                   WHERE task_id = ? AND evaluated_group_id = ? 
                                   AND evaluator_group_id = ? AND mark_schedule_id = ?");
            $stmt->execute([$marks, $comments, $task_id, $evaluated_group_id, $evaluator_group_id, $mark_schedule_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO group_marks (task_id, evaluated_group_id, evaluator_group_id, mark_schedule_id, marks, comments) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$task_id, $evaluated_group_id, $evaluator_group_id, $mark_schedule_id, $marks, $comments]);
        }
    }
    
    $message = 'Evaluation submitted successfully!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluate Groups</title>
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
        <h1>Evaluate Groups: <?php echo htmlspecialchars($task['task_name']); ?></h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php foreach ($groups as $group): ?>
        <div class="section">
            <h2><?php echo htmlspecialchars($group['group_name']); ?></h2>
            <?php foreach ($schedules as $schedule): ?>
                <?php
                // Check if already evaluated
                if ($evaluator_user_id) {
                    $stmt = $pdo->prepare("SELECT * FROM group_marks 
                                           WHERE task_id = ? AND evaluated_group_id = ? 
                                           AND evaluator_user_id = ? AND mark_schedule_id = ?");
                    $stmt->execute([$task_id, $group['id'], $evaluator_user_id, $schedule['id']]);
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM group_marks 
                                           WHERE task_id = ? AND evaluated_group_id = ? 
                                           AND evaluator_group_id = ? AND mark_schedule_id = ?");
                    $stmt->execute([$task_id, $group['id'], $evaluator_group_id, $schedule['id']]);
                }
                $existing = $stmt->fetch();
                ?>
                <form method="POST" class="form" style="margin-bottom: 20px;">
                    <input type="hidden" name="evaluated_group_id" value="<?php echo $group['id']; ?>">
                    <input type="hidden" name="mark_schedule_id" value="<?php echo $schedule['id']; ?>">
                    <div class="form-group">
                        <label><strong><?php echo htmlspecialchars($schedule['criteria_name']); ?></strong> (Max: <?php echo $schedule['max_marks']; ?>)</label>
                        <input type="number" name="marks" step="0.01" max="<?php echo $schedule['max_marks']; ?>" 
                               value="<?php echo $existing['marks'] ?? ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Comments:</label>
                        <textarea name="comments" rows="2"><?php echo htmlspecialchars($existing['comments'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Evaluation</button>
                </form>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
</body>
</html>