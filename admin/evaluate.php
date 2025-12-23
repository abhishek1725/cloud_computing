<?php
require_once '../config/database.php';
require_once '../config/session.php';
requireAdmin();

$task_id = $_GET['task'] ?? null;
$message = '';

if (!$task_id) {
    header('Location: dashboard.php');
    exit();
}

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task || $task['task_type'] !== 'assignment') {
    header('Location: dashboard.php');
    exit();
}

// Get mark schedules
$stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
$stmt->execute([$task_id]);
$schedules = $stmt->fetchAll();

// Get all groups for evaluation
$stmt = $pdo->prepare("SELECT * FROM `groups` ORDER BY group_name");
$stmt->execute();
$groups = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $evaluated_group_id = $_POST['evaluated_group_id'];
    $mark_schedule_id = $_POST['mark_schedule_id'];
    $marks = $_POST['marks'];
    $comments = $_POST['comments'] ?? '';

    // Check if already evaluated
    $stmt = $pdo->prepare("SELECT id FROM group_marks
                           WHERE task_id = ? AND evaluated_group_id = ?
                           AND evaluator_user_id = ? AND mark_schedule_id = ?");
    $stmt->execute([$task_id, $evaluated_group_id, $_SESSION['user_id'], $mark_schedule_id]);

    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE group_marks SET marks = ?, comments = ?
                               WHERE task_id = ? AND evaluated_group_id = ?
                               AND evaluator_user_id = ? AND mark_schedule_id = ?");
        $stmt->execute([$marks, $comments, $task_id, $evaluated_group_id, $_SESSION['user_id'], $mark_schedule_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO group_marks (task_id, evaluated_group_id, evaluator_user_id, mark_schedule_id, marks, comments)
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$task_id, $evaluated_group_id, $_SESSION['user_id'], $mark_schedule_id, $marks, $comments]);
    }

    $message = 'Evaluation submitted successfully!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Evaluate Assignment</title>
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
        <h1>Evaluate Assignment: <?php echo htmlspecialchars($task['task_name']); ?></h1>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (empty($groups)): ?>
            <p>No groups available for evaluation.</p>
        <?php else: ?>
            <?php foreach ($groups as $group): ?>
            <div class="section">
                <h2><?php echo htmlspecialchars($group['group_name']); ?></h2>
                <?php foreach ($schedules as $schedule): ?>
                    <?php
                    // Check if already evaluated
                    $stmt = $pdo->prepare("SELECT * FROM group_marks
                                           WHERE task_id = ? AND evaluated_group_id = ?
                                           AND evaluator_user_id = ? AND mark_schedule_id = ?");
                    $stmt->execute([$task_id, $group['id'], $_SESSION['user_id'], $schedule['id']]);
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