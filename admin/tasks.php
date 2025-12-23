<?php
require_once '../config/database.php';
require_once '../config/session.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$message = '';

// Check for flash message
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_task'])) {
        $task_name = $_POST['task_name'];
        $task_type = $_POST['task_type'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date'] ?: null;
        $max_groups = $_POST['max_groups'] ?? 0;
        
        $stmt = $pdo->prepare("INSERT INTO tasks (task_name, task_type, description, due_date, max_groups, created_by) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$task_name, $task_type, $description, $due_date, $max_groups, $_SESSION['user_id']]);
        $task_id = $pdo->lastInsertId();
        
        // Add mark schedules
        if (isset($_POST['criteria']) && is_array($_POST['criteria'])) {
            foreach ($_POST['criteria'] as $criteria) {
                if (!empty($criteria['name']) && !empty($criteria['marks'])) {
                    $stmt = $pdo->prepare("INSERT INTO mark_schedules (task_id, criteria_name, max_marks) 
                                           VALUES (?, ?, ?)");
                    $stmt->execute([$task_id, $criteria['name'], $criteria['marks']]);
                }
            }
        }
        
        $_SESSION['flash_message'] = 'Task created successfully!';
        header('Location: tasks.php');
        exit();
    }
    
    if (isset($_POST['edit_task'])) {
        $task_id = $_POST['task_id'];
        $task_name = $_POST['task_name'];
        $task_type = $_POST['task_type'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date'] ?: null;
        $max_groups = $_POST['max_groups'] ?? 0;
        
        $stmt = $pdo->prepare("UPDATE tasks SET task_name = ?, task_type = ?, description = ?, due_date = ?, max_groups = ? WHERE id = ?");
        $stmt->execute([$task_name, $task_type, $description, $due_date, $max_groups, $task_id]);
        
        // Update mark schedules - delete old and add new
        $stmt = $pdo->prepare("DELETE FROM mark_schedules WHERE task_id = ?");
        $stmt->execute([$task_id]);
        
        if (isset($_POST['criteria']) && is_array($_POST['criteria'])) {
            foreach ($_POST['criteria'] as $criteria) {
                if (!empty($criteria['name']) && !empty($criteria['marks'])) {
                    $stmt = $pdo->prepare("INSERT INTO mark_schedules (task_id, criteria_name, max_marks) 
                                           VALUES (?, ?, ?)");
                    $stmt->execute([$task_id, $criteria['name'], $criteria['marks']]);
                }
            }
        }
        
        $_SESSION['flash_message'] = 'Task updated successfully!';
        header('Location: tasks.php');
        exit();
    }
    
    if (isset($_POST['delete_task'])) {
        $task_id = $_POST['task_id'];
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
        $stmt->execute([$task_id]);
        $_SESSION['flash_message'] = 'Task deleted successfully!';
        header('Location: tasks.php');
        exit();
    }
    
    if (isset($_POST['update_status'])) {
        $task_id = $_POST['task_id'];
        $status = $_POST['status'];
        $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
        $stmt->execute([$status, $task_id]);
        $message = 'Task status updated successfully!';
        header('Location: tasks.php?view=' . $task_id);
        exit();
    }
    
    if (isset($_POST['remove_participant'])) {
        $participant_id = $_POST['participant_id'];
        $task_id = $_POST['task_id'];
        $stmt = $pdo->prepare("DELETE FROM task_participants WHERE id = ?");
        $stmt->execute([$participant_id]);
        $message = 'Participant removed successfully!';
        header('Location: tasks.php?view=' . $task_id);
        exit();
    }
}

// Get all tasks
$tasks = $pdo->query("SELECT t.*, a.name as created_by_name 
                      FROM tasks t 
                      LEFT JOIN admin a ON t.created_by = a.id 
                      ORDER BY t.created_at DESC")->fetchAll();

// Get task details if viewing
$task_details = null;
$task_id = null;
if (isset($_GET['view'])) {
    $task_id = $_GET['view'];
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task_details = $stmt->fetch();
    
    if ($task_details) {
        $stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
        $stmt->execute([$task_id]);
        $task_details['schedules'] = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Management</title>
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
        <h1>Task Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2>Create New Task</h2>
            <form method="POST" class="form">
                <div class="form-group">
                    <label>Task Name:</label>
                    <input type="text" name="task_name" required>
                </div>
                <div class="form-group">
                    <label>Task Type:</label>
                    <select name="task_type" required>
                        <option value="presentation">Presentation</option>
                        <option value="group_presentation" selected>Group Presentation</option>
                        <option value="group_work">Group Work</option>
                        <option value="assignment">Assignment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Due Date:</label>
                    <input type="date" name="due_date">
                </div>
                <div class="form-group" id="max-groups-group" style="display: block;">
                    <label>Participation Limit (Max Groups) <span style="color: #666; font-weight: normal;">- Optional</span>:</label>
                    <input type="number" name="max_groups" min="0" value="0" placeholder="0 for unlimited">
                    <small style="color: #007bff; font-weight: bold;">💡 Set a limit to allow only the first X groups to participate (first-come, first-served). Leave as 0 for unlimited participation.</small>
                </div>
                
                <div id="criteria-container">
                    <h3>Marking Criteria</h3>
                    <div class="criteria-item">
                        <input type="text" name="criteria[0][name]" placeholder="Criteria name" required>
                        <input type="number" name="criteria[0][marks]" placeholder="Max marks" step="0.01" required>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeCriteria(this)">Remove</button>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary" onclick="addCriteria()">Add Criteria</button>
                
                <button type="submit" name="create_task" class="btn btn-primary">Create Task</button>
            </form>
        </div>
        
        <div class="section">
            <h2>All Tasks</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Participation Limit</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No tasks created yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $task['task_type'])); ?></td>
                            <td><span class="badge badge-<?php echo $task['status']; ?>"><?php echo ucfirst($task['status']); ?></span></td>
                            <td><?php echo $task['due_date'] ? date('Y-m-d', strtotime($task['due_date'])) : 'N/A'; ?></td>
                            <td><?php echo ($task['task_type'] === 'group_presentation' || $task['task_type'] === 'group_work') ? ($task['max_groups'] > 0 ? $task['max_groups'] . ' groups' : 'Unlimited') : '-'; ?></td>
                            <td>
                                <a href="?view=<?php echo $task['id']; ?>" class="btn btn-sm">View</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this task?');">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <button type="submit" name="delete_task" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($task_details): ?>
        <div class="section" id="task-details">
            <h2>Task Details: <?php echo htmlspecialchars($task_details['task_name']); ?></h2>
            <p><strong>Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $task_details['task_type'])); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($task_details['description'] ?? 'No description'); ?></p>
            <p><strong>Status:</strong> 
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
                    <select name="status" onchange="this.form.submit()" style="padding: 5px;">
                        <option value="active" <?php echo $task_details['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo $task_details['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $task_details['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <input type="hidden" name="update_status" value="1">
                </form>
            </p>
            <p><strong>Due Date:</strong> <?php echo $task_details['due_date'] ? date('Y-m-d', strtotime($task_details['due_date'])) : 'N/A'; ?></p>
            <?php if ($task_details['task_type'] === 'group_presentation' || $task_details['task_type'] === 'group_work'): ?>
                <p><strong>Participation Limit:</strong> <?php echo $task_details['max_groups'] > 0 ? $task_details['max_groups'] . ' groups' : 'Unlimited'; ?></p>
            <?php endif; ?>
            
            <?php if (!empty($task_details['schedules'])): ?>
                <h3>Marking Criteria</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Criteria</th>
                            <th>Max Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($task_details['schedules'] as $schedule): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($schedule['criteria_name']); ?></td>
                            <td><?php echo number_format($schedule['max_marks'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            
            <div style="margin-top: 20px;">
                <a href="?edit=<?php echo $task_id; ?>" class="btn btn-primary">Edit Task</a>
            </div>
            
            <h3 id="participants">Participants</h3>
            <?php
            if ($task_details['task_type'] === 'group_presentation') {
                $stmt = $pdo->prepare("
                    SELECT gp.*, g.group_name
                    FROM group_participants gp
                    JOIN `groups` g ON gp.group_id = g.id
                    WHERE gp.task_id = ?
                    ORDER BY gp.id ASC
                ");
                $stmt->execute([$task_id]);
                $participants = $stmt->fetchAll();
                $participant_type = 'groups';
            } else {
                $stmt = $pdo->prepare("
                    SELECT tp.*, u.name, u.email, u.admission_number, g.group_name
                    FROM task_participants tp
                    JOIN users u ON tp.user_id = u.id
                    LEFT JOIN `groups` g ON u.group_id = g.id
                    WHERE tp.task_id = ?
                    ORDER BY tp.id DESC
                ");
                $stmt->execute([$task_id]);
                $participants = $stmt->fetchAll();
                $participant_type = 'users';
            }
            
            // Get participant count
            $participant_count = count($participants);
            ?>
            
            <p><strong>Total Participants:</strong> <?php echo $participant_count; ?> <?php echo $participant_type; ?>
            <?php if ($task_details['task_type'] === 'group_presentation' && $task_details['max_groups'] > 0): ?>
                (Limit: <?php echo $task_details['max_groups']; ?>)
            <?php endif; ?>
            </p>
            
            <?php if (empty($participants)): ?>
                <p style="color: #999; font-style: italic;">No participants yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <?php if ($participant_type === 'groups'): ?>
                                <th>Group Name</th>
                                <th>Registered At</th>
                                <th>Actions</th>
                            <?php else: ?>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Admission Number</th>
                                <th>Group</th>
                                <th>Registered At</th>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($participants as $participant): ?>
                        <tr>
                            <?php if ($participant_type === 'groups'): ?>
                                <td><?php echo htmlspecialchars($participant['group_name']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($participant['registered_at'])); ?></td>
                                <td>
                                    <a href="marks.php?task_id=<?php echo $task_id; ?>&group_id=<?php echo $participant['group_id']; ?>" class="btn btn-sm btn-primary">Give Marks</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Remove <?php echo htmlspecialchars($participant['group_name']); ?> from participants?');">
                                        <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
                                        <input type="hidden" name="participant_id" value="<?php echo $participant['id']; ?>">
                                        <button type="submit" name="remove_participant" class="btn btn-sm btn-danger">Remove</button>
                                    </form>
                                </td>
                            <?php else: ?>
                                <td><?php echo htmlspecialchars($participant['name']); ?></td>
                                <td><?php echo htmlspecialchars($participant['email']); ?></td>
                                <td><?php echo htmlspecialchars($participant['admission_number']); ?></td>
                                <td><?php echo htmlspecialchars($participant['group_name'] ?? 'No Group'); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($participant['registered_at'])); ?></td>
                                <td>
                                    <a href="marks.php?task_id=<?php echo $task_id; ?>&user_id=<?php echo $participant['user_id']; ?>" class="btn btn-sm btn-primary">Give Marks</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Remove <?php echo htmlspecialchars($participant['name']); ?> from participants?');">
                                        <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
                                        <input type="hidden" name="participant_id" value="<?php echo $participant['id']; ?>">
                                        <button type="submit" name="remove_participant" class="btn btn-sm btn-danger">Remove</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if ($task_details['task_type'] === 'assignment'): ?>
                <div style="margin-top: 20px;">
                    <a href="evaluate.php?task=<?php echo $task_id; ?>" class="btn btn-primary">Evaluate Assignment</a>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['edit']) && $_GET['edit'] == $task_id && $task_details): ?>
        <div class="section">
            <h2>Edit Task</h2>
            <form method="POST" class="form">
                <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
                <div class="form-group">
                    <label>Task Name:</label>
                    <input type="text" name="task_name" value="<?php echo htmlspecialchars($task_details['task_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Task Type:</label>
                    <select name="task_type" required>
                        <option value="presentation" <?php echo $task_details['task_type'] === 'presentation' ? 'selected' : ''; ?>>Presentation</option>
                        <option value="group_presentation" <?php echo $task_details['task_type'] === 'group_presentation' ? 'selected' : ''; ?>>Group Presentation</option>
                        <option value="group_work" <?php echo $task_details['task_type'] === 'group_work' ? 'selected' : ''; ?>>Group Work</option>
                        <option value="assignment" <?php echo $task_details['task_type'] === 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description" rows="3"><?php echo htmlspecialchars($task_details['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Due Date:</label>
                    <input type="date" name="due_date" value="<?php echo $task_details['due_date'] ?? ''; ?>">
                </div>
                <div class="form-group" id="max-groups-group" style="display: block;">
                    <label>Participation Limit (Max Groups) <span style="color: #666; font-weight: normal;">- Optional</span>:</label>
                    <input type="number" name="max_groups" min="0" value="<?php echo $task_details['max_groups'] ?? 0; ?>" placeholder="0 for unlimited">
                    <small style="color: #007bff; font-weight: bold;">💡 Set a limit to allow only the first X groups to participate (first-come, first-served). Leave as 0 for unlimited participation.</small>
                </div>
                
                <div id="criteria-container">
                    <h3>Marking Criteria</h3>
                    <?php foreach ($task_details['schedules'] as $index => $schedule): ?>
                    <div class="criteria-item">
                        <input type="text" name="criteria[<?php echo $index; ?>][name]" placeholder="Criteria name" value="<?php echo htmlspecialchars($schedule['criteria_name']); ?>" required>
                        <input type="number" name="criteria[<?php echo $index; ?>][marks]" placeholder="Max marks" step="0.01" value="<?php echo $schedule['max_marks']; ?>" required>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeCriteria(this)">Remove</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-secondary" onclick="addCriteria()">Add Criteria</button>
                
                <button type="submit" name="edit_task" class="btn btn-primary">Update Task</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    let criteriaCount = 1;
    function addCriteria() {
        const container = document.getElementById('criteria-container');
        const div = document.createElement('div');
        div.className = 'criteria-item';
        div.innerHTML = `
            <input type="text" name="criteria[${criteriaCount}][name]" placeholder="Criteria name" required>
            <input type="number" name="criteria[${criteriaCount}][marks]" placeholder="Max marks" step="0.01" required>
            <button type="button" class="btn btn-sm btn-danger" onclick="removeCriteria(this)">Remove</button>
        `;
        container.appendChild(div);
        criteriaCount++;
    }
    function removeCriteria(btn) {
        btn.parentElement.remove();
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const taskTypeSelect = document.querySelector('select[name="task_type"]');
        const maxGroupsGroup = document.getElementById('max-groups-group');
        const maxGroupsInput = maxGroupsGroup.querySelector('input[name="max_groups"]');
        const helpText = maxGroupsGroup.querySelector('small');
        
        function updateMaxGroupsField() {
            if (taskTypeSelect.value === 'group_presentation' || taskTypeSelect.value === 'group_work') {
                maxGroupsInput.placeholder = '0 for unlimited';
                helpText.innerHTML = '💡 Set a limit to allow only the first X groups to participate (first-come, first-served). Leave as 0 for unlimited participation.';
                helpText.style.color = '#007bff';
                maxGroupsGroup.style.opacity = '1';
            } else if (taskTypeSelect.value === 'presentation') {
                maxGroupsInput.placeholder = 'Not applicable';
                helpText.innerHTML = 'Individual presentations don\'t have group participation limits.';
                helpText.style.color = '#666';
                maxGroupsGroup.style.opacity = '0.6';
                maxGroupsInput.value = '0';
            }
        }
        
        if (taskTypeSelect) {
            taskTypeSelect.addEventListener('change', updateMaxGroupsField);
            // Initialize on page load
            updateMaxGroupsField();
        }
    });
    </script>
</body>
</html>