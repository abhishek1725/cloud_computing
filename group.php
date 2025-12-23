<?php
require_once 'config/database.php';
require_once 'config/session.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

if (isOverallLeader()) {
    header('Location: overall_leader_dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$group_id = $_SESSION['group_id'] ?? null;
$is_leader = $_SESSION['role'] === 'leader';
$message = '';

// Debug: Check if we have basic session data
if (!isset($_SESSION['user_id'])) {
    die('Error: User not logged in');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_leader) {
    if (isset($_POST['add_member'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $admission_number = $_POST['admission_number'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, admission_number, password, group_id, role) 
                               VALUES (?, ?, ?, ?, ?, 'member')");
        $stmt->execute([$name, $email, $admission_number, $password, $group_id]);
        $message = 'Member added successfully!';
    }
}

if ($group_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE group_id = ? ORDER BY name");
        $stmt->execute([$group_id]);
        $members = $stmt->fetchAll();
    } catch (PDOException $e) {
        $members = [];
        $message = 'Error loading group members: ' . $e->getMessage();
    }
} else {
    $members = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Group</title>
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
        <h1>My Group: <?php echo htmlspecialchars($_SESSION['group_name'] ?? 'No Group Assigned'); ?></h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!$group_id): ?>
            <div class="alert alert-info">
                <h3>You are not currently assigned to a group.</h3>
                <p>Please contact your administrator to be assigned to a group.</p>
            </div>
        <?php else: ?>
            <?php if ($is_leader && $group_id): ?>
            <div class="section">
                <h2>Add Group Member</h2>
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
                    <button type="submit" name="add_member" class="btn btn-primary">Add Member</button>
                </form>
            </div>
            <?php endif; ?>
            
            <div class="section">
                <h2>Group Members</h2>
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
                        <?php if (empty($members)): ?>
                            <tr><td colspan="4">No members in this group</td></tr>
                        <?php else: ?>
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
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>