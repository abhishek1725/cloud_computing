-- Create database
CREATE DATABASE IF NOT EXISTS cloud_computing_class;
USE cloud_computing_class;

-- Admin table
CREATE TABLE IF NOT EXISTS admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    admission_number VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Groups table (using backticks because 'groups' is a reserved word)
CREATE TABLE IF NOT EXISTS `groups` (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_name VARCHAR(50) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    group_leader_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users table (group members)
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    admission_number VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    group_id INT,
    role ENUM('leader', 'member') DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE SET NULL
);

-- Tasks table
CREATE TABLE IF NOT EXISTS tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_name VARCHAR(200) NOT NULL,
    task_type ENUM('presentation', 'group_presentation', 'group_work') NOT NULL,
    description TEXT,
    created_by INT,
    max_groups INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    due_date DATE,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    FOREIGN KEY (created_by) REFERENCES admin(id)
);

-- Mark schedules table
CREATE TABLE IF NOT EXISTS mark_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    criteria_name VARCHAR(200) NOT NULL,
    max_marks DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

-- Group marks table (for group presentations)
CREATE TABLE IF NOT EXISTS group_marks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    evaluated_group_id INT NOT NULL,
    evaluator_group_id INT NULL,
    evaluator_user_id INT NULL,
    mark_schedule_id INT NOT NULL,
    marks DECIMAL(5,2) NOT NULL,
    comments TEXT,
    evaluated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluated_group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluator_group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluator_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (mark_schedule_id) REFERENCES mark_schedules(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evaluation (task_id, evaluated_group_id, evaluator_group_id, mark_schedule_id)
);

-- Individual marks table
CREATE TABLE IF NOT EXISTS individual_marks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    mark_schedule_id INT NOT NULL,
    marks DECIMAL(5,2) NOT NULL,
    added_by INT,
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (mark_schedule_id) REFERENCES mark_schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (added_by) REFERENCES admin(id) ON DELETE SET NULL
);

-- Group participants table
CREATE TABLE IF NOT EXISTS group_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    group_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    UNIQUE KEY unique_participation (task_id, group_id)
);

-- Task participants table (for individual tasks)
CREATE TABLE IF NOT EXISTS task_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_participation (task_id, user_id)
);

-- Insert default admin
INSERT INTO admin (name, email, admission_number, password) 
VALUES ('ABHISHEK A', 'abhisheka2028@bca.ajce.in', '15843', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE name=name;
-- Default password: password (change after first login)

-- Alter tables to add new columns if not exists
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'groups' AND COLUMN_NAME = 'username') = 0,
    'ALTER TABLE `groups` ADD COLUMN username VARCHAR(50)',
    'SELECT "Column username already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'groups' AND COLUMN_NAME = 'password') = 0,
    'ALTER TABLE `groups` ADD COLUMN password VARCHAR(255)',
    'SELECT "Column password already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'max_groups') = 0,
    'ALTER TABLE tasks ADD COLUMN max_groups INT DEFAULT 0',
    'SELECT "Column max_groups already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Insert 8 default groups
INSERT INTO `groups` (group_name, username, password) VALUES 
('Group 1', 'group1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 2', 'group2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 3', 'group3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 4', 'group4', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 5', 'group5', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 6', 'group6', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 7', 'group7', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Group 8', 'group8', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE group_name=group_name;