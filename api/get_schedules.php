<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$task_id = $_GET['task_id'] ?? null;

if ($task_id) {
    $stmt = $pdo->prepare("SELECT * FROM mark_schedules WHERE task_id = ?");
    $stmt->execute([$task_id]);
    $schedules = $stmt->fetchAll();
    echo json_encode($schedules);
} else {
    echo json_encode([]);
}
?>