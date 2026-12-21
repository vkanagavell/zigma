CREATE TABLE IF NOT EXISTS tasks (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
title VARCHAR(150) NOT NULL,
description TEXT NULL,
assigned_to INT UNSIGNED NOT NULL,
assigned_by INT UNSIGNED NULL,
status ENUM('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
due_date DATE NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
FOREIGN KEY (assigned_to) REFERENCES loginregister(id) ON DELETE CASCADE,
FOREIGN KEY (assigned_by) REFERENCES loginregister(id) ON DELETE SET NULL,
INDEX idx_tasks_assigned_to (assigned_to),
INDEX idx_tasks_status (status)
);
