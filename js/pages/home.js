PAGES.home = (function () {

  function taskPanel(title, c) {
    var total = c.pending + c.in_progress + c.completed;
    var bar = '';
    if (total > 0) {
      bar = '<span class="c-pending" style="width:' + (c.pending * 100 / total) + '%"></span>'
          + '<span class="c-progress" style="width:' + (c.in_progress * 100 / total) + '%"></span>'
          + '<span class="c-done" style="width:' + (c.completed * 100 / total) + '%"></span>';
    }
    return '<div class="panel p-3 h-100"><h2>' + esc(title) + '</h2>'
      + '<div class="seg my-3">' + bar + '</div>'
      + '<div class="d-flex flex-wrap gap-3 small">'
      + '<span><i class="dot c-pending"></i>' + c.pending + ' pending</span>'
      + '<span><i class="dot c-progress"></i>' + c.in_progress + ' in progress</span>'
      + '<span><i class="dot c-done"></i>' + c.completed + ' completed</span>'
      + '</div>'
      + (total == 0 ? '<p class="text-muted small mt-3 mb-0">No tasks yet.</p>' : '')
      + '</div>';
  }

  function numberPanel(title, number, text, link) {
    return '<div class="panel p-3 h-100"><h2>' + esc(title) + '</h2>'
      + '<div class="big-number my-3">' + number + '</div>'
      + '<div class="small text-muted">' + esc(text) + '</div>'
      + (link ? '<a class="small" href="#' + link.page + '" data-go="' + link.page + '">' + esc(link.text) + '</a>' : '')
      + '</div>';
  }

  function leavePanel(c) {
    return '<div class="panel p-3 h-100"><h2>Your leave requests</h2>'
      + '<div class="d-flex gap-4 my-3">'
      + '<div><div class="big-number">' + c.pending + '</div><div class="small text-muted">Pending</div></div>'
      + '<div><div class="big-number">' + c.approved + '</div><div class="small text-muted">Approved</div></div>'
      + '<div><div class="big-number">' + c.rejected + '</div><div class="small text-muted">Rejected</div></div>'
      + '</div></div>';
  }

  function recentTable(rows) {
    if (rows.length == 0) {
      return '<div class="empty-note">Tasks assigned to you will show here.</div>';
    }
    var h = '<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr>'
          + '<th>Task</th><th>Priority</th><th>Due date</th><th>Status</th></tr></thead><tbody>';
    $.each(rows, function (i, r) {
      h += '<tr><td>' + esc(r.title) + '</td><td>' + badge(r.priority) + '</td><td>'
         + esc(r.due_date || '-') + '</td><td>' + badge(r.status) + '</td></tr>';
    });
    return h + '</tbody></table></div>';
  }

  function load() {
    api('dashboard_summary.php').done(function (res) {
      if (!res.status) {
        $('#homeBody').html('<div class="panel empty-note">' + esc(res.message) + '</div>');
        return;
      }

      var d = res.data;
      var h = '<div class="row g-3">';

      h += '<div class="col-lg-6">' + taskPanel('Your tasks', d.my_tasks) + '</div>';
      h += '<div class="col-lg-6">' + leavePanel(d.my_leaves) + '</div>';

      if (d.team_tasks) {
        h += '<div class="col-lg-6">' + taskPanel('Team tasks', d.team_tasks) + '</div>';
      }
      if (d.team_size !== undefined) {
        h += '<div class="col-sm-6 col-lg-3">' + numberPanel('Team members', d.team_size, 'Active people in your view', null) + '</div>';
      }
      if (d.pending_approvals !== undefined) {
        h += '<div class="col-sm-6 col-lg-3">'
           + numberPanel('Leave waiting for you', d.pending_approvals, 'Requests to approve or reject', canAny(['leave.view_team', 'leave.view_all']) ? { page: 'leave', text: 'Open leave requests' } : null)
           + '</div>';
      }

      h += '<div class="col-12"><div class="panel p-3"><h2 class="mb-3">Your latest tasks</h2>' + recentTable(d.recent_tasks) + '</div></div>';
      h += '</div>';

      $('#homeBody').html(h);
    });
  }

  $(document).on('click', '#homeBody [data-go]', function (e) {
    e.preventDefault();
    showSection($(this).attr('data-go'));
  });

  return { load: load };
})();
