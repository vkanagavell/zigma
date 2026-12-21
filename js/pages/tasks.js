PAGES.tasks = (function () {
  var dt = null;

  function statusCell(row) {
    var mine = row.assigned_to == ME.user.id;
    if (can('task.update_status') && (mine || can('task.view_all'))) {
      var h = '<select class="form-select form-select-sm task-status" data-id="' + row.id + '" style="min-width:130px" aria-label="Task status">';
      $.each(['pending', 'in_progress', 'completed'], function (i, s) {
        h += '<option value="' + s + '"' + (row.status == s ? ' selected' : '') + '>' + label(s) + '</option>';
      });
      return h + '</select>';
    }
    return badge(row.status);
  }

  function load() {
    if (!dt) {
      dt = makeTable('#taskTable', [
        { data: 'id' },
        { data: 'title', render: function (d, type, row) {
            if (type !== 'display') return d;
            return '<div class="fw-semibold">' + esc(d) + '</div>'
                 + (row.description ? '<div class="text-muted small">' + esc(row.description) + '</div>' : '');
        } },
        { data: 'assigned_to_name', render: function (d) { return esc(d); } },
        { data: 'assigned_by_name', render: function (d) { return d ? esc(d) : '-'; } },
        { data: 'priority', render: function (d, type) { return type === 'display' ? badge(d) : d; } },
        { data: 'due_date', render: function (d, type, row) {
            if (!d) return '-';
            var late = d < today() && row.status != 'completed';
            return (type === 'display' && late) ? '<span class="text-danger fw-semibold">' + esc(d) + ' (overdue)</span>' : esc(d);
        } },
        { data: 'status', render: function (d, type, row) { return type === 'display' ? statusCell(row) : d; } },
        { data: null, orderable: false, searchable: false, render: function (d, type, row) {
            return can('task.delete')
              ? '<button class="btn btn-sm btn-outline-danger btn-del" data-id="' + row.id + '" data-title="' + esc(row.title) + '"><i class="fa fa-trash"></i> Delete</button>'
              : '-';
        } }
      ]);
      bind();
    }

    $('#btnAddTask').toggleClass('d-none', !can('task.assign'));

    api('tasks_list.php', 'GET', { status: $('#taskFilter').val() }).done(function (res) {
      if (!res.status) {
        showToast(res.message, 'red');
        return;
      }
      fillTable(dt, res.data);
    });
  }

  function openForm() {
    var $f = $('#taskForm');
    $f[0].reset();
    clearFieldErrors($f);
    $('#taskDue').attr('min', today());

    if (!canAny(['employee.view_all', 'employee.view_team'])) {
      fillSelect($('#taskAssignee'), [], 'id', function () { return ''; }, 'No people to choose from');
      openModal('taskModal');
      return;
    }

    api('employees_list.php').done(function (res) {
      var people = res.status ? $.grep(res.data, function (u) { return u.status == 'active'; }) : [];
      fillSelect($('#taskAssignee'), people, 'id', function (u) { return u.name + ' (' + u.role_name + ')'; }, 'Choose a person');
      openModal('taskModal');
    });
  }

  function bind() {
    $('#taskFilter').on('change', load);
    $('#btnAddTask').on('click', openForm);

    $('#taskForm').on('submit', function (e) {
      e.preventDefault();
      var $f = $(this);
      clearFieldErrors($f);
      $('#btnTaskSave').prop('disabled', true);

      api('task_create.php', 'POST', $f.serialize()).done(function (res) {
        $('#btnTaskSave').prop('disabled', false);
        if (res.status) {
          closeModal('taskModal');
          showToast(res.message, 'green');
          load();
        } else {
          showToast(res.message, 'red');
          showFieldErrors($f, res.errors);
        }
      });
    });

    $('#taskTable').on('change', '.task-status', function () {
      api('task_status.php', 'POST', { id: $(this).attr('data-id'), status: $(this).val() }).done(function (res) {
        showToast(res.message, res.status ? 'green' : 'red');
        load();
      });
    });

    $('#taskTable').on('click', '.btn-del', function () {
      var id = $(this).attr('data-id');
      confirmBox('Delete the task "' + $(this).attr('data-title') + '"?', function () {
        api('task_delete.php', 'POST', { id: id }).done(function (res) {
          showToast(res.message, res.status ? 'green' : 'red');
          if (res.status) load();
        });
      });
    });
  }

  return { load: load };
})();
