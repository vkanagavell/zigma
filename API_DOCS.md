# Employee Management API

Base URL: `http://localhost/zigma/api/`

## How to call
- Send data as **form data** (`x-www-form-urlencoded` in Postman, `FormData` or a map in Dio). Read it as `$_POST`.
- One login API serves the website and the mobile app:
  - **Website / Postman:** `POST login.php` with `login_id` and `password`. The server sets a session cookie.
  - **Mobile app:** `POST login.php` with `login_id`, `password` and `client=app`. The reply has `access_token` and `refresh_token`
    (no cookie). The app stores both in `flutter_secure_storage` and sends `Authorization: Bearer <access_token>` on every request.
- Access token: JWT (HS256), lives 15 minutes. Refresh token: random text, lives 7 days, saved only as a hash, used once.
- When an API answers **401**, call `refresh.php` with the refresh token, store the two new tokens, and repeat the request once.
  If `refresh.php` answers 401, delete both tokens and show the login screen.
- Permissions are read from the database on every request, so a role change works at once, also for tokens already issued.
- Every reply is JSON: `{ "status": true|false, "message": "...", "errors": { "field": "text" }, ... }`

| HTTP code | Meaning |
|---|---|
| 200 / 201 | OK / Created |
| 400 / 422 | Bad or invalid input (see `errors`) |
| 401 | Not logged in |
| 403 | Logged in but no permission |
| 404 | Not found |
| 405 | Wrong HTTP method |
| 409 | Duplicate or conflict |
| 500 | Server error |

## Permissions (stored in the database, editable by the Super Admin)
`dashboard.view` `employee.view_all` `employee.view_team` `employee.create` `employee.update` `employee.delete` `employee.set_role`
`role.view` `role.manage` `task.view_own` `task.view_team` `task.view_all` `task.assign` `task.update_status` `task.delete`
`leave.apply` `leave.view_own` `leave.view_team` `leave.view_all` `leave.approve` `activity.view_team` `activity.view_all` `report.view`

Scope rule used by lists: `*.view_all` sees everything, `*.view_team` sees the user's team (users whose `manager_id` is the caller), `*.view_own` sees only his own rows.

## Endpoints

### Account
| Method | File | Permission | Fields |
|---|---|---|---|
| POST | `login.php` | public | `login_id` (email or 10 digit mobile), `password`. Returns `user` and `permissions[]` |
| POST | `refresh.php` | public | `refresh_token`, `client=app`. Gives a new `access_token` and a new `refresh_token`. The old refresh token stops working |
| POST | `logout.php` | none needed | App: `refresh_token`, `client=app` (cancels it on the server). Website and Postman: destroys the session |
| GET | `me.php` | login | none. Returns `user` and `permissions[]` |
| GET | `dashboard_summary.php` | `dashboard.view` | none. Own task and leave counts, recent tasks. Extra keys appear by permission: `team_size`, `team_tasks`, `pending_approvals` |
| POST | `forgotpwdapi.php` | public | `login_id`, `password`, `confirm_password` |
| POST | `check_user.php` | public | `login_id` |

### Employees
| Method | File | Permission | Fields |
|---|---|---|---|
| GET | `employees_list.php` | `employee.view_all` or `employee.view_team` | none |
| POST | `employee_create.php` | `employee.create` | `name`, `email`, `phone`, `password`, `confirmpwd`, `department`, `designation`. Only with `employee.set_role`: `role_id`, `manager_id`. Others always create an Employee under themselves |
| POST | `employee_update.php` | `employee.update` | `id`, `name`, `email`, `phone`, `department`, `designation`. Optional: `status` (active/inactive), `password` + `confirmpwd`. With `employee.set_role`: `role_id`, `manager_id` |
| POST | `employee_delete.php` | `employee.delete` | `id` |

Rules: no one can delete himself, an admin role account cannot be deleted or edited by another user, and an admin role cannot be given through these APIs.

### Roles and permissions
| Method | File | Permission | Fields |
|---|---|---|---|
| GET | `roles_list.php` | `role.view` | none. Each role has `user_count`, `permission_count`, `is_system` and `is_admin` (can manage roles) |
| POST | `role_save.php` | `role.manage` | `name`, `description`. Add `id` to edit |
| POST | `role_delete.php` | `role.manage` | `id` (not a system role, and no users in it) |
| GET | `permissions_list.php` | `role.view` | none |
| GET | `role_permissions_get.php` | `role.view` | `role_id` (query string) |
| POST | `role_permissions_save.php` | `role.manage` | `role_id`, `permission_ids[]` (or `1,2,3`). Replaces the list. Your own role cannot be changed |

### Tasks
| Method | File | Permission | Fields |
|---|---|---|---|
| GET | `tasks_list.php` | `task.view_own/team/all` | optional `status`, `assigned_to` |
| POST | `task_create.php` | `task.assign` | `title`, `assigned_to`, `description`, `priority` (low/medium/high), `due_date` (YYYY-MM-DD). Team members only, unless `task.view_all` |
| POST | `task_status.php` | `task.update_status` | `id`, `status` (pending/in_progress/completed). Own task, or `task.view_all` |
| POST | `task_delete.php` | `task.delete` | `id`. Team tasks only, unless `task.view_all` |

### Leave
| Method | File | Permission | Fields |
|---|---|---|---|
| POST | `leave_apply.php` | `leave.apply` | `leave_type` (casual/sick/annual/other), `start_date`, `end_date`, `reason`, optional `client_uuid` (offline sync, a repeat is ignored) |
| GET | `leave_list.php` | `leave.view_own/team/all` | optional `status` |
| POST | `leave_review.php` | `leave.approve` | `id`, `action` (approve/reject), `note`. Not your own leave. Team only, unless `leave.view_all`. Pending requests only |

### Monitoring and reports
| Method | File | Permission | Fields |
|---|---|---|---|
| GET | `activity_list.php` | `activity.view_all` or `activity.view_team` | optional `limit` (max 500) |
| GET | `report_summary.php` | `report.view` | none. Employees per role, tasks by status and priority, overdue tasks, leave by status |

## Demo accounts (created by `seed.php`)
| Role | Login | Password |
|---|---|---|
| Super Admin | admin@gmail.com | Admin@123 |
| Manager | manager@gmail.com | Manager@123 |
| Employee | employee@gmail.com | Employee@123 |
