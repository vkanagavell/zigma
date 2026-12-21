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
