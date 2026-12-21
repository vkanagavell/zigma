PAGES.reports = (function () {

  function seg(c, keys) {
    var total = 0;
    $.each(keys, function (i, k) { total += c[k.key]; });
    var bar = '';
    if (total > 0) {
      $.each(keys, function (i, k) {
        bar += '<span class="' + k.cls + '" style="width:' + (c[k.key] * 100 / total) + '%"></span>';
      });
    }
    var legend = '';
    $.each(keys, function (i, k) {
      legend += '<span><i class="dot ' + k.cls + '"></i>' + c[k.key] + ' ' + k.text + '</span>';
    });
    return '<div class="seg my-3">' + bar + '</div><div class="d-flex flex-wrap gap-3 small">' + legend + '</div>';
  }

  function panel(title, body) {
    return '<div class="panel p-3 h-100"><h2>' + esc(title) + '</h2>' + body + '</div>';
  }

  function load() {
    api('report_summary.php').done(function (res) {
      if (!res.status) {
        $('#reportBody').html('<div class="panel empty-note">' + esc(res.message) + '</div>');
        return;
      }

      var d = res.data;
      var h = '<div class="row g-3">';

      // people
      var people = '<div class="d-flex gap-4 my-3">'
        + '<div><div class="big-number">' + d.employees.active + '</div><div class="small text-muted">Active</div></div>'
        + '<div><div class="big-number">' + d.employees.inactive + '</div><div class="small text-muted">Inactive</div></div></div>';
      h += '<div class="col-lg-4">' + panel('Employees', people) + '</div>';

      // employees per role
      var max = 1;
      $.each(d.employees_per_role, function (i, r) { if (r.total > max) max = r.total; });
      var roleRows = '<div class="mt-3">';
      $.each(d.employees_per_role, function (i, r) {
        roleRows += '<div class="mb-2"><div class="d-flex justify-content-between small"><span>' + esc(r.role) + '</span><span>' + r.total + '</span></div>'
                  + '<div class="progress" style="height:6px"><div class="progress-bar" style="width:' + (r.total * 100 / max) + '%"></div></div></div>';
      });
      roleRows += '</div>';
      h += '<div class="col-lg-4">' + panel('Employees per role', roleRows) + '</div>';

      // overdue
      var overdue = '<div class="big-number my-3 ' + (d.tasks_overdue > 0 ? 'text-danger' : '') + '">' + d.tasks_overdue + '</div>'
                  + '<div class="small text-muted">Tasks past their due date and not completed</div>';
      h += '<div class="col-lg-4">' + panel('Overdue tasks', overdue) + '</div>';

      // tasks by status
      h += '<div class="col-lg-6">' + panel('Tasks by status', seg(d.tasks_by_status, [
        { key: 'pending', cls: 'c-pending', text: 'pending' },
        { key: 'in_progress', cls: 'c-progress', text: 'in progress' },
        { key: 'completed', cls: 'c-done', text: 'completed' }
      ])) + '</div>';

      // leave by status
      h += '<div class="col-lg-6">' + panel('Leave requests', seg(d.leaves_by_status, [
        { key: 'pending', cls: 'c-pending', text: 'pending' },
        { key: 'approved', cls: 'c-done', text: 'approved' },
        { key: 'rejected', cls: 'bg-danger', text: 'rejected' }
      ])) + '</div>';

      // tasks by priority
      var pr = '<div class="d-flex gap-4 my-3">'
        + '<div><div class="big-number">' + d.tasks_by_priority.high + '</div><div class="small text-muted">High</div></div>'
        + '<div><div class="big-number">' + d.tasks_by_priority.medium + '</div><div class="small text-muted">Medium</div></div>'
        + '<div><div class="big-number">' + d.tasks_by_priority.low + '</div><div class="small text-muted">Low</div></div></div>';
      h += '<div class="col-lg-6">' + panel('Tasks by priority', pr) + '</div>';

      h += '</div>';
      $('#reportBody').html(h);
    });
  }

  return { load: load };
})();
