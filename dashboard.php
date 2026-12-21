<?php
require('session.php');

// idle for too long: sign out and go to the login page
if (isset($_SESSION['user_id']) && session_is_expired()) {
    header("Location: login.php?expired=1");
    exit();
}

// not logged in: go to the login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// do not show this page again from the Back button after sign out
header("Cache-Control: no-store, no-cache, must-revalidate");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zigma dashboard</title>
    <link rel="shortcut icon" href="https://cdn-icons-png.flaticon.com/512/295/295128.png">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
    <link rel="stylesheet" href="<?php echo asset('css/app.css'); ?>">
    <style>
        /* welcome bar (top right) */
        .topbar { background: #fff; color: #1f2a30; border-bottom: 1px solid #dde2e6; padding: .6rem 1.5rem; display: flex; align-items: center; gap: .75rem; min-height: 52px; }
        .welcome { display: flex; align-items: center; gap: .5rem; white-space: nowrap; }
        .role-badge { background: #e3f1f4; color: #14565f; font-weight: 600; }
        @media (max-width: 991.98px) { .topbar { background: #14313b; color: #fff; border-bottom: 0; padding: .6rem 1rem; } }

        /* footer at the bottom of the page */
        .main { display: flex; flex-direction: column; min-height: 100vh; }
        .site-footer { margin-top: auto; padding: .9rem 1.5rem; background: #fff; border-top: 1px solid #dde2e6; color: #6b7780; font-size: .85rem; text-align: center; }
    </style>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
</head>

<body>

    <!-- message box -->
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1100;">
        <div id="toastBox" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMsg"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="d-lg-flex">

        <!-- side menu (built from the permissions of the logged in user) -->
        <aside class="sidebar">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="sideMenu" aria-label="Main menu">
                <div class="offcanvas-header d-lg-none">
                    <span class="fw-semibold text-white">Menu</span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sideMenu" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body">
                    <div class="brand">Zigma <small>Employee management</small></div>
                    <ul id="menu" class="list-unstyled mb-0"></ul>
                    <div class="user-box">
                        <div id="userName" class="fw-semibold"></div>
                        <div id="userRole" class="role"></div>
                        <a href="logout.php" class="btn btn-sm btn-outline-light mt-2"><i class="fa fa-sign-out"></i> Sign out</a>
                    </div>
                </div>
            </div>
        </aside>

        <main class="main flex-grow-1">
            <div class="topbar">
                <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-controls="sideMenu">
                    <i class="fa fa-bars"></i> Menu
                </button>
                <span class="fw-semibold d-lg-none">Zigma</span>

                <div class="welcome ms-auto">
                    <span class="d-none d-sm-inline">Welcome,</span>
                    <strong id="welcomeName"></strong>
                    <span class="badge role-badge" id="welcomeRole"></span>
                </div>
            </div>

            <div class="p-3 p-lg-4">

                <!-- role has no pages -->
                <section id="sec-none" class="page-section d-none">
                    <div class="panel empty-note">Your role does not have any pages yet. Ask your admin to give it permissions.</div>
                </section>

                <!-- HOME -->
                <section id="sec-home" class="page-section d-none">
                    <div class="page-head"><h1>Home</h1></div>
                    <div id="homeBody"></div>
                </section>

                <!-- EMPLOYEES -->
                <section id="sec-employees" class="page-section d-none">
                    <div class="page-head">
                        <h1>Employees</h1>
                        <button id="btnAddEmp" class="btn btn-primary d-none"><i class="fa fa-plus"></i> Add employee</button>
                    </div>
                    <div class="panel p-3">
                        <div class="table-responsive">
                            <table id="empTable" class="table table-hover align-middle w-100">
                                <thead>
                                    <tr><th>Id</th><th>Name</th><th>Email</th><th>Mobile</th><th>Role</th><th>Manager</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- TASKS -->
                <section id="sec-tasks" class="page-section d-none">
                    <div class="page-head">
                        <h1>Tasks</h1>
                        <div class="d-flex gap-2">
                            <select id="taskFilter" class="form-select" aria-label="Filter tasks by status">
                                <option value="">All tasks</option>
                                <option value="pending">Pending</option>
                                <option value="in_progress">In progress</option>
                                <option value="completed">Completed</option>
                            </select>
                            <button id="btnAddTask" class="btn btn-primary d-none text-nowrap"><i class="fa fa-plus"></i> Assign task</button>
                        </div>
                    </div>
                    <div class="panel p-3">
                        <div class="table-responsive">
                            <table id="taskTable" class="table table-hover align-middle w-100">
                                <thead>
                                    <tr><th>Id</th><th>Task</th><th>Assigned to</th><th>Assigned by</th><th>Priority</th><th>Due date</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- LEAVE -->
                <section id="sec-leave" class="page-section d-none">
                    <div class="page-head">
                        <h1>Leave</h1>
                        <div class="d-flex gap-2">
                            <select id="leaveFilter" class="form-select" aria-label="Filter leave by status">
                                <option value="">All requests</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <button id="btnApplyLeave" class="btn btn-primary d-none text-nowrap"><i class="fa fa-plus"></i> Apply for leave</button>
                        </div>
                    </div>
                    <div class="panel p-3">
                        <div class="table-responsive">
                            <table id="leaveTable" class="table table-hover align-middle w-100">
                                <thead>
                                    <tr><th>Id</th><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Reviewed by</th><th>Action</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ACTIVITY -->
                <section id="sec-activity" class="page-section d-none">
                    <div class="page-head"><h1>Activity</h1></div>
                    <div class="panel p-3">
                        <div class="table-responsive">
                            <table id="activityTable" class="table table-hover align-middle w-100">
                                <thead>
                                    <tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ROLES -->
                <section id="sec-roles" class="page-section d-none">
                    <div class="page-head">
                        <h1>Roles and permissions</h1>
                        <button id="btnAddRole" class="btn btn-primary d-none"><i class="fa fa-plus"></i> Add role</button>
                    </div>
                    <div class="panel p-3">
                        <div class="table-responsive">
                            <table id="roleTable" class="table table-hover align-middle w-100">
                                <thead>
                                    <tr><th>Id</th><th>Role</th><th>Description</th><th>Users</th><th>Permissions</th><th>Action</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- REPORTS -->
                <section id="sec-reports" class="page-section d-none">
                    <div class="page-head"><h1>Reports</h1></div>
                    <div id="reportBody"></div>
                </section>

            </div>

            <footer class="site-footer">
                &copy; <?php echo date('Y'); ?> Zigma Global Environ Solutions Pvt Ltd. All Rights Reserved.
            </footer>
        </main>
    </div>

    <!-- EMPLOYEE FORM -->
    <div class="modal fade" id="empModal" tabindex="-1" aria-labelledby="empModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form id="empForm" class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="empModalTitle">Add employee</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="empId">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="empName" class="form-label">Name</label>
                            <input type="text" name="name" id="empName" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="empEmail" class="form-label">Email</label>
                            <input type="text" name="email" id="empEmail" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="empPhone" class="form-label">Mobile number</label>
                            <input type="text" name="phone" id="empPhone" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="empDepartment" class="form-label">Department</label>
                            <input type="text" name="department" id="empDepartment" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="empDesignation" class="form-label">Designation</label>
                            <input type="text" name="designation" id="empDesignation" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6 d-none" id="grpStatus">
                            <label for="empStatus" class="form-label">Status</label>
                            <select name="status" id="empStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6 d-none" id="grpRole">
                            <label for="empRole" class="form-label">Role</label>
                            <select name="role_id" id="empRole" class="form-select"></select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6 d-none" id="grpManager">
                            <label for="empManager" class="form-label">Manager</label>
                            <select name="manager_id" id="empManager" class="form-select"></select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="empPass" class="form-label">Password</label>
                            <input type="password" name="password" id="empPass" class="form-control" autocomplete="new-password">
                            <div class="invalid-feedback"></div>
                            <div class="form-text" id="empPassHint"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="empPass2" class="form-label">Confirm password</label>
                            <input type="password" name="confirmpwd" id="empPass2" class="form-control" autocomplete="new-password">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnEmpSave" class="btn btn-primary">Save employee</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TASK FORM -->
    <div class="modal fade" id="taskModal" tabindex="-1" aria-labelledby="taskModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form id="taskForm" class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="taskModalTitle">Assign task</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="taskTitle" class="form-label">Title</label>
                        <input type="text" name="title" id="taskTitle" class="form-control">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="taskDescription" class="form-label">Description</label>
                        <textarea name="description" id="taskDescription" rows="3" class="form-control"></textarea>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="taskAssignee" class="form-label">Assign to</label>
                        <select name="assigned_to" id="taskAssignee" class="form-select"></select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="taskPriority" class="form-label">Priority</label>
                            <select name="priority" id="taskPriority" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-6">
                            <label for="taskDue" class="form-label">Due date</label>
                            <input type="date" name="due_date" id="taskDue" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnTaskSave" class="btn btn-primary">Assign task</button>
                </div>
            </form>
        </div>
    </div>

    <!-- LEAVE FORM -->
    <div class="modal fade" id="leaveModal" tabindex="-1" aria-labelledby="leaveModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form id="leaveForm" class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="leaveModalTitle">Apply for leave</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="leaveType" class="form-label">Leave type</label>
                        <select name="leave_type" id="leaveType" class="form-select">
                            <option value="casual">Casual</option>
                            <option value="sick">Sick</option>
                            <option value="annual">Annual</option>
                            <option value="other">Other</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="leaveStart" class="form-label">From</label>
                            <input type="date" name="start_date" id="leaveStart" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-6">
                            <label for="leaveEnd" class="form-label">To</label>
                            <input type="date" name="end_date" id="leaveEnd" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div>
                        <label for="leaveReason" class="form-label">Reason</label>
                        <textarea name="reason" id="leaveReason" rows="3" class="form-control"></textarea>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnLeaveSave" class="btn btn-primary">Send request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- LEAVE REVIEW -->
    <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="reviewModalTitle">Review leave request</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="reviewId">
                    <p id="reviewInfo"></p>
                    <label for="reviewNote" class="form-label">Note for the employee (optional)</label>
                    <textarea id="reviewNote" rows="2" class="form-control"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="btnReject" class="btn btn-danger">Reject</button>
                    <button type="button" id="btnApprove" class="btn btn-success">Approve</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ROLE FORM -->
    <div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form id="roleForm" class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="roleModalTitle">Add role</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="roleId">
                    <div class="mb-3">
                        <label for="roleName" class="form-label">Role name</label>
                        <input type="text" name="name" id="roleName" class="form-control">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div>
                        <label for="roleDescription" class="form-label">Description</label>
                        <input type="text" name="description" id="roleDescription" class="form-control">
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnRoleSave" class="btn btn-primary">Save role</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ROLE PERMISSIONS -->
    <div class="modal fade" id="permModal" tabindex="-1" aria-labelledby="permModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="permModalTitle">Permissions</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="permRoleId">
                    <p id="permNote" class="text-muted"></p>
                    <div id="permBody"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" id="btnPermSave" class="btn btn-primary">Save permissions</button>
                </div>
            </div>
        </div>
    </div>

    <!-- CONFIRM -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="confirmModalTitle">Please confirm</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="confirmText"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="btnConfirmYes" class="btn btn-danger">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo asset('js/common.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/home.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/employees.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/tasks.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/leave.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/activity.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/roles.js'); ?>"></script>
    <script src="<?php echo asset('js/pages/reports.js'); ?>"></script>
    <script src="<?php echo asset('js/app.js'); ?>"></script>
    <script>
        // welcome text, top right: name and role of the logged in user
        $(function () {
            $.getJSON('api/me.php', function (res) {
                if (!res || !res.status) return;
                $('#welcomeName').text(res.user.name);
                // hide the badge when it only repeats the name (for example the demo user "Super Admin")
                $('#welcomeRole').text(res.user.role_name).toggleClass('d-none', res.user.name === res.user.role_name);
            });
        });
    </script>
</body>

</html>