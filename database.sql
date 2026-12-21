-- Zigma Employee Management : full database (tables, roles, permissions, demo users)
-- phpMyAdmin: Import tab > choose this file > Go.   Or:  mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS zigma CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zigma;

-- table: roles
CREATE TABLE IF NOT EXISTS roles (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(30) NOT NULL UNIQUE,
description VARCHAR(100) NULL,
is_system TINYINT(1) NOT NULL DEFAULT 0,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- table: permissions
CREATE TABLE IF NOT EXISTS permissions (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
code VARCHAR(50) NOT NULL UNIQUE,
module VARCHAR(30) NOT NULL,
description VARCHAR(100) NULL
);

-- table: role_permissions
CREATE TABLE IF NOT EXISTS role_permissions (
role_id INT UNSIGNED NOT NULL,
permission_id INT UNSIGNED NOT NULL,
PRIMARY KEY (role_id, permission_id),
FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- table: loginregister
CREATE TABLE IF NOT EXISTS loginregister (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
role_id INT UNSIGNED NOT NULL DEFAULT 3,
manager_id INT UNSIGNED NULL,
name VARCHAR(50) NOT NULL,
email VARCHAR(50) NOT NULL UNIQUE,
phone VARCHAR(10) NOT NULL UNIQUE,
department VARCHAR(50) NULL,
designation VARCHAR(50) NULL,
password VARCHAR(255) NOT NULL,
confirmpwd VARCHAR(255) NOT NULL,
status ENUM('active','inactive') NOT NULL DEFAULT 'active',
reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (role_id) REFERENCES roles(id),
FOREIGN KEY (manager_id) REFERENCES loginregister(id) ON DELETE SET NULL
);

-- table: refresh_tokens
CREATE TABLE IF NOT EXISTS refresh_tokens (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
user_id INT UNSIGNED NOT NULL,
token_hash CHAR(64) NOT NULL UNIQUE,
expires_at DATETIME NOT NULL,
revoked TINYINT(1) NOT NULL DEFAULT 0,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES loginregister(id) ON DELETE CASCADE,
INDEX idx_rt_user (user_id)
);

-- table: tasks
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

-- table: leave_requests
CREATE TABLE IF NOT EXISTS leave_requests (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
client_uuid CHAR(36) NULL UNIQUE,
user_id INT UNSIGNED NOT NULL,
leave_type ENUM('casual','sick','annual','other') NOT NULL DEFAULT 'casual',
start_date DATE NOT NULL,
end_date DATE NOT NULL,
reason VARCHAR(500) NULL,
status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
reviewed_by INT UNSIGNED NULL,
reviewed_at DATETIME NULL,
review_note VARCHAR(255) NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES loginregister(id) ON DELETE CASCADE,
FOREIGN KEY (reviewed_by) REFERENCES loginregister(id) ON DELETE SET NULL,
INDEX idx_leave_user (user_id),
INDEX idx_leave_status (status)
);

-- table: activity_logs
CREATE TABLE IF NOT EXISTS activity_logs (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
user_id INT UNSIGNED NULL,
action VARCHAR(50) NOT NULL,
entity VARCHAR(30) NULL,
entity_id INT UNSIGNED NULL,
details VARCHAR(255) NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES loginregister(id) ON DELETE SET NULL,
INDEX idx_log_user (user_id)
);

-- roles, permissions and which role gets which permission
INSERT IGNORE INTO roles (name, description, is_system) VALUES
('Super Admin', 'Full access to everything', 1),
('Manager', 'Manages team, tasks and leave approvals', 1),
('Employee', 'Views own dashboard, tasks and leave', 1);

INSERT IGNORE INTO permissions (code, module, description) VALUES
('dashboard.view',     'dashboard', 'View dashboard'),
('employee.view_all',  'employee',  'View all employees'),
('employee.view_team', 'employee',  'View own team members'),
('employee.create',    'employee',  'Create employees'),
('employee.update',    'employee',  'Update employees'),
('employee.delete',    'employee',  'Delete employees'),
('employee.set_role',  'employee',  'Choose role and manager when creating or editing'),
('role.view',          'role',      'View roles and permissions'),
('role.manage',        'role',      'Create, edit, delete roles and set their permissions'),
('task.view_own',      'task',      'View own tasks'),
('task.view_team',     'task',      'View team tasks'),
('task.view_all',      'task',      'View all tasks'),
('task.assign',        'task',      'Assign tasks'),
('task.update_status', 'task',      'Update task status'),
('task.delete',        'task',      'Delete tasks'),
('leave.apply',        'leave',     'Apply for leave'),
('leave.view_own',     'leave',     'View own leave'),
('leave.view_team',    'leave',     'View team leave'),
('leave.view_all',     'leave',     'View all leave'),
('leave.approve',      'leave',     'Approve or reject leave'),
('activity.view_team', 'activity',  'Monitor team activity'),
('activity.view_all',  'activity',  'Monitor all activity'),
('report.view',        'report',    'View overall reports');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Super Admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Manager' AND p.code IN (
  'dashboard.view',
  'employee.view_team', 'employee.create', 'employee.update',
  'task.view_own', 'task.view_team', 'task.assign', 'task.update_status', 'task.delete',
  'leave.apply', 'leave.view_own', 'leave.view_team', 'leave.approve',
  'activity.view_team'
);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Employee' AND p.code IN (
  'dashboard.view',
  'task.view_own', 'task.update_status',
  'leave.apply', 'leave.view_own'
);

-- demo users (passwords: Admin@123, Manager@123, Employee@123)
INSERT IGNORE INTO loginregister (id, role_id, manager_id, name, email, phone, department, designation, password, confirmpwd) VALUES
(1, 1, NULL, 'Super Admin',  'admin@gmail.com',    '9999999999', 'Management',  'Super Admin', '$2y$10$QxyCvu.Uo8DDDGxSdH6z3u74DHSwX5hc3dOxGCdkeBYxo4mim.fue', '$2y$10$QxyCvu.Uo8DDDGxSdH6z3u74DHSwX5hc3dOxGCdkeBYxo4mim.fue'),
(2, 2, NULL, 'Demo Manager', 'manager@gmail.com',  '9888888888', 'Development', 'Team Lead',   '$2y$10$lkgMpoEuE70fZXnoO4OXi..6oo/QfbooT70.J.Aube32S.2xIXMue', '$2y$10$lkgMpoEuE70fZXnoO4OXi..6oo/QfbooT70.J.Aube32S.2xIXMue'),
(3, 3, 2,    'Demo Employee','employee@gmail.com', '9777777777', 'Development', 'Developer',   '$2y$10$6gANqR.l/iv462dGnKimkuEswjmT15j94NpOQtsryjiMbIJxMEuh2', '$2y$10$6gANqR.l/iv462dGnKimkuEswjmT15j94NpOQtsryjiMbIJxMEuh2');
