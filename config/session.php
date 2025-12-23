<?php
session_start();

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function isGroup() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'group';
}

function isGroupLeader() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user' && 
           isset($_SESSION['role']) && $_SESSION['role'] === 'leader';
}

function isOverallLeader() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user' && 
           isset($_SESSION['role']) && $_SESSION['role'] === 'overall_leader';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../dashboard.php');
        exit();
    }
}
?>