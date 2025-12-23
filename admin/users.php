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
    if (isset($_POST['edit_user'])) {
        $user_id = $_POST['user_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $admission_number = $_POST['admission_number'];
        $group_id = $_POST['group_id'] ?: null;
        $role = $_POST['role'];
        
        // Force group_id to NULL for overall_leader role
        if ($role === 'overall_leader') {
            $group_id = null;
        }
        
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, admission_number = ?, 
                                   group_id = ?, role = ?, password = ? WHERE id = ?");
            $stmt->execute([$name, $email, $admission_number, $group_id, $role, $password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, admission_number = ?, 
                                   group_id = ?, role = ? WHERE id = ?");
            $stmt->execute([$name, $email, $admission_number, $group_id, $role, $user_id]);
        }
        
        // Update group_leader_id if role changed to leader (but not for overall_leader)
        if ($role === 'leader' && $group_id) {
            $stmt = $pdo->prepare("UPDATE `groups` SET group_leader_id = ? WHERE id = ?");
            $stmt->execute([$user_id, $group_id]);
        } elseif ($role !== 'leader') {
            // If no longer leader, check if another leader exists, else set to null
            $stmt = $pdo->prepare("SELECT id FROM users WHERE group_id = ? AND role = 'leader' AND id != ?");
            $stmt->execute([$group_id, $user_id]);
            if (!$stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE `groups` SET group_leader_id = NULL WHERE id = ?");
                $stmt->execute([$group_id]);
            }
        }
        
        $_SESSION['flash_message'] = 'User updated successfully!';
        header('Location: users.php');
        exit();
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $_SESSION['flash_message'] = 'User deleted successfully!';
        header('Location: users.php');
        exit();
    }
    
    if (isset($_POST['add_user'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $admission_number = $_POST['admission_number'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        
        // Overall leaders don't belong to groups
        $group_id = ($role === 'overall_leader') ? null : ($_POST['group_id'] ?: null);
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, admission_number, password, group_id, role) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $admission_number, $password, $group_id, $role]);
        $user_id = $pdo->lastInsertId();
        
        // If role is leader (not overall_leader), update group_leader_id
        if ($role === 'leader' && $group_id) {
            $stmt = $pdo->prepare("UPDATE `groups` SET group_leader_id = ? WHERE id = ?");
            $stmt->execute([$user_id, $group_id]);
        }
        
        $_SESSION['flash_message'] = 'User added successfully!';
        header('Location: users.php');
        exit();
    }
}

$users = $pdo->query("SELECT u.*, g.group_name FROM users u 
                     LEFT JOIN `groups` g ON u.group_id = g.id 
                     ORDER BY u.name")->fetchAll();
$groups = $pdo->query("SELECT * FROM `groups` ORDER BY group_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users & Groups Management</title>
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
        <h1>Users & Groups Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2>Add New User</h2>
            <form method="POST" class="form">
                <div class="form-group">
                    <label>Name:</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Admission Number:</label>
                    <input type="text" name="admission_number" required>
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group" id="group_select_group">
                    <label>Group:</label>
                    <select name="group_id">
                        <option value="">No Group</option>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Role:</label>
                    <select name="role" id="role_select">
                        <option value="member">Member</option>
                        <option value="leader">Group Leader</option>
                        <option value="overall_leader">Overall Leader</option>
                    </select>
                </div>
                <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
            </form>
        </div>
        
        <div class="section">
            <h2>All Users</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Admission Number</th>
                        <th>Group</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No users found. Add users using the form above.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['admission_number']); ?></td>
                            <td><?php echo htmlspecialchars($user['group_name'] ?? 'No Group'); ?></td>
                            <td><?php 
                                if ($user['role'] === 'overall_leader') {
                                    echo 'Overall Leader';
                                } elseif ($user['role'] === 'leader') {
                                    echo 'Group Leader';
                                } else {
                                    echo ucfirst($user['role']);
                                }
                            ?></td>
                            <td>
                                <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" class="btn btn-sm">Edit</button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="delete_user" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>All Groups</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Group Name</th>
                        <th>Members</th>
                        <th>Leader</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $group): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                        <td>
                            <?php
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE group_id = ?");
                            $stmt->execute([$group['id']]);
                            echo $stmt->fetchColumn();
                            ?>
                        </td>
                        <td>
                            <?php
                            $stmt = $pdo->prepare("SELECT name FROM users WHERE group_id = ? AND role = 'leader' LIMIT 1");
                            $stmt->execute([$group['id']]);
                            $leader = $stmt->fetch();
                            echo $leader ? htmlspecialchars($leader['name']) : 'No Leader';
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Edit User</h2>
            <form method="POST" class="form">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-group">
                    <label>Name:</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                <div class="form-group">
                    <label>Admission Number:</label>
                    <input type="text" name="admission_number" id="edit_admission" required>
                </div>
                <div class="form-group">
                    <label>Group:</label>
                    <select name="group_id" id="edit_group">
                        <option value="">No Group</option>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['group_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Role:</label>
                    <select name="role" id="edit_role">
                        <option value="member">Member</option>
                        <option value="leader">Group Leader</option>
                        <option value="overall_leader">Overall Leader</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>New Password (leave blank to keep current):</label>
                    <input type="password" name="password" id="edit_password">
                </div>
                <button type="submit" name="edit_user" class="btn btn-primary">Update User</button>
            </form>
        </div>
    </div>
    
    <script>
    function editUser(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_name').value = user.name;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_admission').value = user.admission_number;
        document.getElementById('edit_group').value = user.group_id || '';
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_password').value = '';
        
        // Handle role change for edit form
        handleRoleChange('edit_role', 'edit_group');
        
        document.getElementById('editModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    function handleRoleChange(roleSelectId, groupSelectId) {
        const roleSelect = document.getElementById(roleSelectId);
        const groupSelect = document.getElementById(groupSelectId);
        const groupGroup = groupSelect ? groupSelect.closest('.form-group') : null;
        
        if (roleSelect && groupGroup) {
            if (roleSelect.value === 'overall_leader') {
                groupGroup.style.display = 'none';
                groupSelect.value = '';
            } else {
                groupGroup.style.display = 'block';
            }
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Handle add form
        const addRoleSelect = document.getElementById('role_select');
        if (addRoleSelect) {
            addRoleSelect.addEventListener('change', function() {
                handleRoleChange('role_select', 'group_select_group');
            });
            handleRoleChange('role_select', 'group_select_group'); // Initialize
        }
        
        // Handle edit form
        const editRoleSelect = document.getElementById('edit_role');
        if (editRoleSelect) {
            editRoleSelect.addEventListener('change', function() {
                handleRoleChange('edit_role', 'edit_group');
            });
        }
    });
    </script>
</body>
</html>