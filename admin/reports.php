<?php
require_once '../config/database.php';
require_once '../config/session.php';
requireAdmin();

$message = '';

// Handle clear marks request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all_marks'])) {
    try {
        // Clear all marks
        $pdo->exec("DELETE FROM group_marks");
        $pdo->exec("DELETE FROM individual_marks");
        
        $message = 'All marks have been cleared successfully!';
    } catch (Exception $e) {
        $message = 'Error clearing marks: ' . $e->getMessage();
    }
}

// Get all marks data - Summary view (one row per user)
$marks_query = "
    SELECT 
        u.name as user_name,
        u.admission_number,
        u.email,
        g.group_name,
        COALESCE(SUM(im.marks), 0) as total_individual_marks,
        COALESCE(SUM(gm.marks), 0) as total_group_marks,
        (COALESCE(SUM(im.marks), 0) + COALESCE(SUM(gm.marks), 0)) as grand_total_marks,
        COUNT(DISTINCT CASE WHEN im.id IS NOT NULL THEN im.task_id END) as individual_tasks_participated,
        COUNT(DISTINCT CASE WHEN gm.id IS NOT NULL THEN gm.task_id END) as group_tasks_participated
    FROM users u
    LEFT JOIN groups g ON u.group_id = g.id
    LEFT JOIN individual_marks im ON im.user_id = u.id
    LEFT JOIN group_marks gm ON gm.evaluated_group_id = g.id
    GROUP BY u.id, u.name, u.admission_number, u.email, g.group_name
    ORDER BY u.name
";

$all_marks = $pdo->query($marks_query)->fetchAll();

// Group marks summary
$group_summary = $pdo->query("
    SELECT 
        g.group_name,
        SUM(gm.marks) as total_marks,
        COUNT(DISTINCT t.id) as tasks_participated
    FROM groups g
    LEFT JOIN group_marks gm ON gm.evaluated_group_id = g.id
    LEFT JOIN tasks t ON gm.task_id = t.id
    GROUP BY g.id, g.group_name
    ORDER BY g.group_name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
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
        <h1>Reports & Analytics</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="section">
            <div style="margin-bottom: 20px;">
                <button onclick="exportToCSV()" class="btn btn-primary">Download CSV Report</button>
                <button onclick="window.print()" class="btn btn-secondary">Print Report</button>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to clear ALL marks? This action cannot be undone!');">
                    <button type="submit" name="clear_all_marks" class="btn btn-danger" onclick="return confirm('This will permanently delete all marks from the system. Are you absolutely sure?');">Clear All Marks</button>
                </form>
            </div>
            
            <h2>All Students Summary Report</h2>
            <table class="data-table" id="marksTable">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Admission Number</th>
                        <th>Email</th>
                        <th>Group</th>
                        <th>Individual Marks</th>
                        <th>Group Marks</th>
                        <th>Total Marks</th>
                        <th>Individual Tasks</th>
                        <th>Group Tasks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_marks as $mark): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($mark['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($mark['admission_number']); ?></td>
                        <td><?php echo htmlspecialchars($mark['email']); ?></td>
                        <td><?php echo htmlspecialchars($mark['group_name'] ?? 'No Group'); ?></td>
                        <td><?php echo number_format($mark['total_individual_marks'], 2); ?></td>
                        <td><?php echo number_format($mark['total_group_marks'], 2); ?></td>
                        <td><strong><?php echo number_format($mark['grand_total_marks'], 2); ?></strong></td>
                        <td><?php echo $mark['individual_tasks_participated']; ?></td>
                        <td><?php echo $mark['group_tasks_participated']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>Group Summary</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Group</th>
                        <th>Tasks Participated</th>
                        <th>Total Marks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($group_summary as $summary): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($summary['group_name']); ?></td>
                        <td><?php echo $summary['tasks_participated']; ?></td>
                        <td><?php echo number_format($summary['total_marks'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    function exportToCSV() {
        const table = document.getElementById('marksTable');
        let csv = [];
        const rows = table.querySelectorAll('tr');
        
        for (let i = 0; i < rows.length; i++) {
            const row = [], cols = rows[i].querySelectorAll('td, th');
            for (let j = 0; j < cols.length; j++) {
                row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
            }
            csv.push(row.join(','));
        }
        
        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.setAttribute('hidden', '');
        a.setAttribute('href', url);
        a.setAttribute('download', 'student_summary_report_' + new Date().toISOString().split('T')[0] + '.csv');
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
    </script>
</body>
</html>