<?php
require_once '../config/database.php';
require_once '../config/session.php';
requireAdmin();

$message = '';

// Check for flash message
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_individual_mark'])) {
        $task_id = $_POST['task_id'];
        $user_id = $_POST['user_id'];
        $mark_schedule_id = $_POST['mark_schedule_id'];
        $marks = $_POST['marks'];
        $comments = $_POST['comments'] ?? '';
        
        // Check if mark already exists
        $stmt = $pdo->prepare("SELECT id FROM individual_marks 
                               WHERE task_id = ? AND user_id = ? AND mark_schedule_id = ?");
        $stmt->execute([$task_id, $user_id, $mark_schedule_id]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE individual_marks SET marks = ?, comments = ? 
                                   WHERE task_id = ? AND user_id = ? AND mark_schedule_id = ?");
            $stmt->execute([$marks, $comments, $task_id, $user_id, $mark_schedule_id]);
            $message = 'Mark updated successfully!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO individual_marks (task_id, user_id, mark_schedule_id, marks, comments, added_by) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$task_id, $user_id, $mark_schedule_id, $marks, $comments, $_SESSION['user_id']]);
            $message = 'Mark added successfully!';
        }
    }
    
    if (isset($_POST['add_group_mark'])) {
        $task_id = $_POST['task_id'];
        $group_id = $_POST['group_id'];
        $mark_schedule_id = $_POST['mark_schedule_id'];
        $marks = $_POST['marks'];
        $comments = $_POST['comments'] ?? '';
        
        // Admin can add group marks directly (evaluator_group_id = 0 for admin)
        $stmt = $pdo->prepare("INSERT INTO group_marks (task_id, evaluated_group_id, evaluator_group_id, mark_schedule_id, marks, comments) 
                               VALUES (?, ?, 0, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE marks = ?, comments = ?");
        $stmt->execute([$task_id, $group_id, $mark_schedule_id, $marks, $comments, $marks, $comments]);
        $message = 'Group mark added successfully!';
    }
    
    if (isset($_POST['edit_mark'])) {
        $mark_id = $_POST['mark_id'];
        $marks = $_POST['marks'];
        $comments = $_POST['comments'] ?? '';
        $mark_type = $_POST['mark_type'];
        
        if ($mark_type === 'individual') {
            $stmt = $pdo->prepare("UPDATE individual_marks SET marks = ?, comments = ? WHERE id = ?");
            $stmt->execute([$marks, $comments, $mark_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE group_marks SET marks = ?, comments = ? WHERE id = ?");
            $stmt->execute([$marks, $comments, $mark_id]);
        }
        $message = 'Mark updated successfully!';
    }
}

// Get URL parameters for pre-selection
$selected_task_id = $_GET['task_id'] ?? null;
$selected_user_id = $_GET['user_id'] ?? null;

// Get all tasks
$tasks = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC")->fetchAll();
$users = $pdo->query("SELECT * FROM users ORDER BY name")->fetchAll();
$groups = $pdo->query("SELECT * FROM `groups` ORDER BY group_name")->fetchAll();

// Get participants for selected task if task is selected
$participants = [];
if ($selected_task_id) {
    $stmt = $pdo->prepare("
        SELECT tp.user_id, u.name, u.email, u.admission_number, g.group_name
        FROM task_participants tp
        JOIN users u ON tp.user_id = u.id
        LEFT JOIN `groups` g ON u.group_id = g.id
        WHERE tp.task_id = ?
        ORDER BY u.name
    ");
    $stmt->execute([$selected_task_id]);
    $participants = $stmt->fetchAll();
}

// Get all marks for viewing
$all_individual_marks = $pdo->query("
    SELECT im.*, u.name as user_name, u.admission_number, t.task_name, ms.criteria_name, ms.max_marks
    FROM individual_marks im
    JOIN users u ON im.user_id = u.id
    JOIN tasks t ON im.task_id = t.id
    JOIN mark_schedules ms ON im.mark_schedule_id = ms.id
    ORDER BY im.created_at DESC
")->fetchAll();

$all_group_marks = $pdo->query("
    SELECT gm.*, g.group_name, t.task_name, ms.criteria_name
    FROM group_marks gm
    JOIN `groups` g ON gm.evaluated_group_id = g.id
    JOIN tasks t ON gm.task_id = t.id
    JOIN mark_schedules ms ON gm.mark_schedule_id = ms.id
    ORDER BY gm.evaluated_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marks Management</title>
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
        <h1>Marks Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2>Add Individual Marks</h2>
            <form method="POST" class="form">
                <div class="form-group">
                    <label>Task:</label>
                    <select name="task_id" id="task_select" required onchange="loadMarkSchedules(this.value, 'individual'); loadParticipants(this.value);">
                        <option value="">Select Task</option>
                        <?php foreach ($tasks as $task): ?>
                            <option value="<?php echo $task['id']; ?>" <?php echo ($selected_task_id == $task['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($task['task_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if (!empty($participants)): ?>
                <div class="form-group">
                    <label>Quick Select from Participants:</label>
                    <div style="background: #f0f0f0; padding: 10px; border-radius: 4px; margin-bottom: 10px;">
                        <?php foreach ($participants as $participant): ?>
                            <button type="button" class="btn btn-sm" onclick="selectParticipant(<?php echo $participant['user_id']; ?>)" style="margin: 5px;">
                                <?php echo htmlspecialchars($participant['name'] . ' (' . $participant['admission_number'] . ')'); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label>User:</label>
                    <select name="user_id" id="user_select" required>
                        <option value="">Select User</option>
                        <?php 
                        // If user_id is in URL, pre-select it
                        if ($selected_user_id): 
                            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                            $stmt->execute([$selected_user_id]);
                            $selected_user = $stmt->fetch();
                            if ($selected_user):
                        ?>
                            <option value="<?php echo $selected_user['id']; ?>" selected>
                                <?php echo htmlspecialchars($selected_user['name'] . ' (' . $selected_user['admission_number'] . ')'); ?>
                            </option>
                        <?php 
                            endif;
                        endif;
                        
                        // Show all users
                        foreach ($users as $user): 
                        ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo ($selected_user_id == $user['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['name'] . ' (' . $user['admission_number'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Criteria:</label>
                    <select name="mark_schedule_id" id="individual_schedule" required>
                        <option value="">Select Task First</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Marks:</label>
                    <input type="number" name="marks" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Comments:</label>
                    <textarea name="comments" rows="2"></textarea>
                </div>
                <button type="submit" name="add_individual_mark" class="btn btn-primary">Add/Update Mark</button>
            </form>
        </div>
        
        <div class="section">
            <h2>Add Group Marks</h2>
            <form method="POST" class="form">
                <div class="form-group">
                    <label>Task:</label>
                    <select name="task_id" required onchange="loadMarkSchedules(this.value, 'group')">
                        <option value="">Select Task</option>
                        <?php foreach ($tasks as $task): ?>
                            <option value="<?php echo $task['id']; ?>"><?php echo htmlspecialchars($task['task_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Group:</label>
                    <select name="group_id" required>
                        <option value="">Select Group</option>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Criteria:</label>
                    <select name="mark_schedule_id" id="group_schedule" required>
                        <option value="">Select Task First</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Marks:</label>
                    <input type="number" name="marks" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Comments:</label>
                    <textarea name="comments" rows="2"></textarea>
                </div>
                <button type="submit" name="add_group_mark" class="btn btn-primary">Add/Update Mark</button>
            </form>
        </div>
        
        <div class="section">
            <h2>All Individual Marks</h2>
            <?php if (empty($all_individual_marks)): ?>
                <p>No individual marks added yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Task</th>
                            <th>Criteria</th>
                            <th>Marks</th>
                            <th>Max Marks</th>
                            <th>Comments</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_individual_marks as $mark): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mark['user_name'] . ' (' . $mark['admission_number'] . ')'); ?></td>
                            <td><?php echo htmlspecialchars($mark['task_name']); ?></td>
                            <td><?php echo htmlspecialchars($mark['criteria_name']); ?></td>
                            <td><?php echo number_format($mark['marks'], 2); ?></td>
                            <td><?php echo number_format($mark['max_marks'], 2); ?></td>
                            <td><?php echo htmlspecialchars($mark['comments'] ?? ''); ?></td>
                            <td>
                                <button onclick="editMark(<?php echo $mark['id']; ?>, 'individual', <?php echo $mark['marks']; ?>, '<?php echo htmlspecialchars(addslashes($mark['comments'] ?? '')); ?>')" class="btn btn-sm">Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2>All Group Marks</h2>
            <?php if (empty($all_group_marks)): ?>
                <p>No group marks added yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Group</th>
                            <th>Task</th>
                            <th>Criteria</th>
                            <th>Marks</th>
                            <th>Comments</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_group_marks as $mark): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mark['group_name']); ?></td>
                            <td><?php echo htmlspecialchars($mark['task_name']); ?></td>
                            <td><?php echo htmlspecialchars($mark['criteria_name']); ?></td>
                            <td><?php echo number_format($mark['marks'], 2); ?></td>
                            <td><?php echo htmlspecialchars($mark['comments'] ?? ''); ?></td>
                            <td>
                                <button onclick="editMark(<?php echo $mark['id']; ?>, 'group', <?php echo $mark['marks']; ?>, '<?php echo htmlspecialchars(addslashes($mark['comments'] ?? '')); ?>')" class="btn btn-sm">Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Edit Mark Modal -->
    <div id="editModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Edit Mark</h2>
            <form method="POST" class="form">
                <input type="hidden" name="mark_id" id="edit_mark_id">
                <input type="hidden" name="mark_type" id="edit_mark_type">
                <div class="form-group">
                    <label>Marks:</label>
                    <input type="number" name="marks" id="edit_marks" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Comments:</label>
                    <textarea name="comments" id="edit_comments" rows="2"></textarea>
                </div>
                <button type="submit" name="edit_mark" class="btn btn-primary">Update Mark</button>
            </form>
        </div>
    </div>
    
    <script>
    // Load mark schedules when page loads if task is pre-selected
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($selected_task_id): ?>
            loadMarkSchedules(<?php echo $selected_task_id; ?>, 'individual');
        <?php endif; ?>
    });
    
    function loadMarkSchedules(taskId, type) {
        if (!taskId) return;
        fetch(`../api/get_schedules.php?task_id=${taskId}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById(type + '_schedule');
                select.innerHTML = '<option value="">Select Criteria</option>';
                data.forEach(schedule => {
                    const option = document.createElement('option');
                    option.value = schedule.id;
                    option.textContent = schedule.criteria_name + ' (Max: ' + schedule.max_marks + ')';
                    select.appendChild(option);
                });
            });
    }
    
    function loadParticipants(taskId) {
        // This function can be expanded to show participants dynamically
        // For now, participants are loaded server-side
        if (taskId) {
            window.location.href = 'marks.php?task_id=' + taskId;
        }
    }
    
    function selectParticipant(userId) {
        document.getElementById('user_select').value = userId;
    }
    
    function editMark(markId, type, marks, comments) {
        document.getElementById('edit_mark_id').value = markId;
        document.getElementById('edit_mark_type').value = type;
        document.getElementById('edit_marks').value = marks;
        document.getElementById('edit_comments').value = comments;
        document.getElementById('editModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>