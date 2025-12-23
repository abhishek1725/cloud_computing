<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (!($_SESSION['user_type'] === 'group')) {
    header('Location: dashboard.php');
    exit();
}

$section = $_GET['section'] ?? 'tasks';
$task_id = $_GET['view'] ?? null;
$message = '';

$group_id = $_SESSION['group_id'];
$group_name = $_SESSION['group_name'];

// Get group info
$stmt = $pdo->prepare("SELECT * FROM `groups` WHERE id = ?");
$stmt->execute([$group_id]);
$group = $stmt->fetch();

// Get members
$stmt = $pdo->prepare("SELECT * FROM users WHERE group_id = ? ORDER BY name");
$stmt->execute([$group_id]);
$members = $stmt->fetchAll();

// Get group marks
$stmt = $pdo->prepare("
    SELECT t.task_name, ms.criteria_name, gm.marks, gm.comments, u.name as evaluator_name
    FROM group_marks gm
    JOIN tasks t ON gm.task_id = t.id
    JOIN mark_schedules ms ON gm.mark_schedule_id = ms.id
    JOIN users u ON u.group_id = gm.evaluator_group_id
    WHERE gm.evaluated_group_id = ?
    ORDER BY t.task_name, ms.criteria_name
");
$stmt->execute([$group_id]);
$group_marks = $stmt->fetchAll();

// Handle participation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participate'])) {
    $task_id_post = $_POST['task_id'];
    $group_id = $_SESSION['group_id'];
    
    try {
        // Start transaction for atomic operation
        $pdo->beginTransaction();
        
        // Check if already participated
        $stmt = $pdo->prepare("SELECT id FROM group_participants WHERE task_id = ? AND group_id = ?");
        $stmt->execute([$task_id_post, $group_id]);
        
        if (!$stmt->fetch()) {
            // Check max_groups and current count in one atomic query
            $stmt = $pdo->prepare("
                SELECT t.max_groups, COUNT(gp.id) as current_count 
                FROM tasks t 
                LEFT JOIN group_participants gp ON t.id = gp.task_id AND gp.task_id = ?
                WHERE t.id = ?
                GROUP BY t.id, t.max_groups
            ");
            $stmt->execute([$task_id_post, $task_id_post]);
            $result = $stmt->fetch();
            
            $max_groups = $result['max_groups'];
            $current_count = $result['current_count'];
            
            if ($current_count < $max_groups || $max_groups == 0) {
                $stmt = $pdo->prepare("INSERT INTO group_participants (task_id, group_id) VALUES (?, ?)");
                $stmt->execute([$task_id_post, $group_id]);
                $pdo->commit();
                $message = 'Your group has successfully participated in this task!';
            } else {
                $pdo->rollBack();
                $message = 'Participation limit has been reached for this task. Only the first ' . $max_groups . ' groups can participate.';
            }
        } else {
            $pdo->rollBack();
            $message = 'Your group is already participating in this task.';
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = 'An error occurred while processing your participation request.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $task_id_post = $_POST['task_id'];
    $group_id = $_SESSION['group_id'];
    
    $stmt = $pdo->prepare("DELETE FROM group_participants WHERE task_id = ? AND group_id = ?");
    $stmt->execute([$task_id_post, $group_id]);
    $message = 'Your group has withdrawn from this task.';
}

if ($task_id) {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND (task_type = 'group_presentation' OR task_type = 'group_work')");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if ($task) {
        $stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
        $stmt->execute([$task_id]);
        $schedules = $stmt->fetchAll();
        
        // Check if group is participating
        $stmt = $pdo->prepare("SELECT id FROM group_participants WHERE task_id = ? AND group_id = ?");
        $stmt->execute([$task_id, $_SESSION['group_id']]);
        $is_participating = $stmt->fetch() ? true : false;
        
        // Count participants
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM group_participants WHERE task_id = ?");
        $stmt->execute([$task_id]);
        $participant_count = $stmt->fetch()['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Group Tasks</title>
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
        <?php if ($section === 'profile'): ?>
            <h1>Group Profile</h1>
            <div class="section">
                <h2><?php echo htmlspecialchars($group['group_name']); ?> Profile</h2>
                <p><strong>Group Name:</strong> <?php echo htmlspecialchars($group['group_name']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($group['username']); ?></p>
                <p><strong>Created At:</strong> <?php echo date('Y-m-d', strtotime($group['created_at'])); ?></p>
                <p><strong>Total Members:</strong> <?php echo count($members); ?></p>
            </div>
        <?php elseif ($section === 'members'): ?>
            <h1>Group Members</h1>
            <div class="section">
                <h2>Members of <?php echo htmlspecialchars($group['group_name']); ?></h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Admission Number</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($member['name']); ?></td>
                            <td><?php echo htmlspecialchars($member['email']); ?></td>
                            <td><?php echo htmlspecialchars($member['admission_number']); ?></td>
                            <td><?php 
                                $role = $member['role'];
                                if ($role === 'overall_leader') {
                                    echo 'Overall Leader';
                                } elseif ($role === 'leader') {
                                    echo 'Group Leader';
                                } else {
                                    echo ucfirst($role);
                                }
                            ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($section === 'marks'): ?>
            <h1>Group Marks</h1>
            <div class="section">
                <h2>Marks Received by <?php echo htmlspecialchars($group['group_name']); ?></h2>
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
        <?php else: ?>
            <h1>Group Presentation Tasks</h1>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if (isset($task) && $task): ?>
                <div class="section">
                    <h2><?php echo htmlspecialchars($task['task_name']); ?></h2>
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($task['description'] ?? 'No description'); ?></p>
                    <p><strong>Due Date:</strong> <?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'N/A'; ?></p>
                    <p><strong>Status:</strong> <span class="badge badge-<?php echo $task['status']; ?>"><?php echo ucfirst($task['status']); ?></span></p>
                    <p><strong>Participation Limit:</strong> 
                        <?php if ($task['max_groups'] > 0): ?>
                            <?php 
                            $spots_left = $task['max_groups'] - $participant_count;
                            $status_color = $spots_left > 0 ? 'green' : 'red';
                            $status_text = $spots_left > 0 ? $spots_left . ' spots left' : 'Full';
                            ?>
                            <?php echo $task['max_groups']; ?> groups maximum 
                            <span style="color: <?php echo $status_color; ?>; font-weight: bold;">
                                (<?php echo $status_text; ?>)
                            </span>
                        <?php else: ?>
                            Unlimited
                        <?php endif; ?>
                        <br><small>Current participants: <?php echo $participant_count; ?> groups</small>
                    </p>
                    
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
                                    <button type="submit" name="withdraw" class="btn btn-danger" onclick="return confirm('Are you sure you want to withdraw your group from this task?');">Withdraw Participation</button>
                                </form>
                                <span style="margin-left: 10px; color: green; font-weight: bold;">✓ Your group is participating in this task</span>
                            <?php else: ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <button type="submit" name="participate" class="btn btn-primary">Participate in This Task</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($task['task_type'] === 'group_presentation' || $task['task_type'] === 'presentation' || $task['task_type'] === 'group_work'): ?>
                        <a href="group_evaluate.php?task=<?php echo $task['id']; ?>" class="btn btn-primary" style="margin-left: 10px;">Evaluate Groups</a>
                        <?php if (!$is_participating): ?>
                            <small style="color: #666; margin-left: 10px;">(You can evaluate groups even if you're not participating)</small>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="section">
                    <h2>All Active Group Presentation Tasks</h2>
                    <?php
                    $tasks = $pdo->query("SELECT * FROM tasks WHERE status = 'active' AND (task_type = 'group_presentation' OR task_type = 'group_work') ORDER BY created_at DESC")->fetchAll();
                    if (empty($tasks)): ?>
                        <p>No active group presentation tasks available.</p>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Task Name</th>
                                    <th>Type</th>
                                    <th>Due Date</th>
                                    <th>Participation</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $task): ?>
                                <?php
                                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM group_participants WHERE task_id = ?");
                                $stmt->execute([$task['id']]);
                                $count = $stmt->fetch()['count'];
                                
                                // Check if group is participating
                                $stmt = $pdo->prepare("SELECT id FROM group_participants WHERE task_id = ? AND group_id = ?");
                                $stmt->execute([$task['id'], $_SESSION['group_id']]);
                                $is_participating_item = $stmt->fetch() ? true : false;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $task['task_type'])); ?></td>
                                    <td><?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'N/A'; ?></td>
                                    <td>
                                        <?php if ($task['max_groups'] > 0): ?>
                                            <?php 
                                            $spots_left = $task['max_groups'] - $count;
                                            $status_color = $spots_left > 0 ? 'green' : 'red';
                                            $status_text = $spots_left > 0 ? $spots_left . ' left' : 'Full';
                                            ?>
                                            <span style="color: <?php echo $status_color; ?>; font-weight: bold;"><?php echo $status_text; ?></span>
                                            <br><small><?php echo $count; ?>/<?php echo $task['max_groups']; ?> filled</small>
                                        <?php else: ?>
                                            <span style="color: green;">Unlimited</span>
                                            <br><small><?php echo $count; ?> registered</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_participating_item): ?>
                                            <span style="color: green; font-weight: bold;">✓ Participating</span>
                                        <?php else: ?>
                                            <span style="color: orange;">Available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="group_tasks.php?view=<?php echo $task['id']; ?>" class="btn btn-sm">View Details</a>
                                        <?php if (!$is_participating_item && ($task['max_groups'] == 0 || $count < $task['max_groups'])): ?>
                                            <form method="POST" style="display:inline; margin-left: 5px;">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <button type="submit" name="participate" class="btn btn-sm btn-primary">Join</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($task['task_type'] === 'group_presentation' || $task['task_type'] === 'presentation' || $task['task_type'] === 'group_work'): ?>
                                            <a href="group_evaluate.php?task=<?php echo $task['id']; ?>" class="btn btn-sm btn-success" style="margin-left: 5px;">Evaluate</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>