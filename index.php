<?php
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['user_type'] === 'group') {
        header('Location: group_tasks.php');
    } elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'overall_leader') {
        header('Location: overall_leader_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'user';
    
    if ($user_type === 'admin') {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'admin';
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            header('Location: admin/dashboard.php');
            exit();
        } else {
            $error = 'Invalid credentials';
        }
    } elseif ($user_type === 'group') {
        $stmt = $pdo->prepare("SELECT * FROM `groups` WHERE username = ?");
        $stmt->execute([$email]);
        $group = $stmt->fetch();
        
        if ($group && password_verify($password, $group['password'])) {
            $_SESSION['user_id'] = $group['id'];
            $_SESSION['user_type'] = 'group';
            $_SESSION['name'] = $group['group_name'];
            $_SESSION['group_id'] = $group['id'];
            $_SESSION['group_name'] = $group['group_name'];
            header('Location: group_tasks.php');
            exit();
        } else {
            $error = 'Invalid credentials';
        }
    } else {
        $stmt = $pdo->prepare("SELECT u.*, g.group_name FROM users u 
                               LEFT JOIN `groups` g ON u.group_id = g.id 
                               WHERE u.email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'user';
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['group_id'] = $user['group_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['group_name'] = $user['group_name'];
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid credentials';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Management System - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>Cloud Computing Class Management</h2>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Login As:</label>
                    <select name="user_type" required>
                        <option value="user">Group Member/Leader</option>
                        <option value="group">Group</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Email/Username:</label>
                    <input type="text" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>
</body>
</html>