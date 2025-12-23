<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (!($_SESSION['user_type'] === 'group')) {
    header('Location: dashboard.php');
    exit();
}

$task_id = $_GET['task'] ?? null;
$evaluator_group_id = $_SESSION['group_id'];
$message = '';

if (!$task_id) {
    header('Location: group_tasks.php');
    exit();
}

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task || ($task['task_type'] !== 'group_presentation' && $task['task_type'] !== 'presentation' && $task['task_type'] !== 'group_work')) {
    header('Location: group_tasks.php');
    exit();
}

// Check if evaluator group is participating
$stmt = $pdo->prepare("SELECT id FROM group_participants WHERE task_id = ? AND group_id = ?");
$stmt->execute([$task_id, $evaluator_group_id]);
$is_participating = $stmt->fetch() ? true : false;

// Allow evaluation for all groups - both participating and non-participating can evaluate
// But we'll show different UI based on participation status

// Get mark schedules
$stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
$stmt->execute([$task_id]);
$schedules = $stmt->fetchAll();

// Get all participating groups except evaluator's group
$stmt = $pdo->prepare("
    SELECT g.* FROM groups g
    JOIN group_participants gp ON g.id = gp.group_id
    WHERE gp.task_id = ? AND g.id != ?
    ORDER BY g.group_name
");
$stmt->execute([$task_id, $evaluator_group_id]);
$groups = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $evaluated_group_id = $_POST['evaluated_group_id'];
    $mark_schedule_id = $_POST['mark_schedule_id'];
    $marks = $_POST['marks'];
    $comments = $_POST['comments'] ?? '';
    
    // Check if already evaluated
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
                <a href="group_tasks.php">Tasks</a>
                <a href="group_tasks.php?section=profile">Profile</a>
                <a href="group_tasks.php?section=members">Members</a>
                <a href="group_tasks.php?section=marks">Marks</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <h1>Evaluate Participating Groups: <?php echo htmlspecialchars($task['task_name']); ?></h1>
        
        <?php if (!$is_participating): ?>
            <div class="alert alert-info">
                <strong>Note:</strong> Your group is not currently participating in this task, but you can still evaluate the participating groups.
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (empty($groups)): ?>
            <p>No other participating groups to evaluate.</p>
        <?php else: ?>
            <?php foreach ($groups as $group): ?>
            <div class="section">
                <h2><?php echo htmlspecialchars($group['group_name']); ?></h2>
                <?php foreach ($schedules as $schedule): ?>
                    <?php
                    // Check if already evaluated
                    $stmt = $pdo->prepare("SELECT * FROM group_marks 
                                           WHERE task_id = ? AND evaluated_group_id = ? 
                                           AND evaluator_group_id = ? AND mark_schedule_id = ?");
                    $stmt->execute([$task_id, $group['id'], $evaluator_group_id, $schedule['id']]);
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
        <?php endif; ?>
    </div>
</body>
</html>