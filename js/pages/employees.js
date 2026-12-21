PAGES.employees = (function () {
  var dt = null;
  var emps = [];

  function findEmp(id) {
    for (var i = 0; i < emps.length; i++) {
      if (emps[i].id == id) return emps[i];
    }
    return null;
  }

  function actions(row) {
    var h = '';
    if (can('employee.update')) {
      h += '<button class="btn btn-sm btn-outline-primary btn-edit me-1" data-id="' + row.id + '"><i class="fa fa-pencil"></i> Edit</button>';
    }
    if (can('employee.delete') && row.id != ME.user.id) {
      h += '<button class="btn btn-sm btn-outline-danger btn-del" data-id="' + row.id + '"><i class="fa fa-trash"></i> Delete</button>';
    }
    return h || '-';
  }

  function load() {
    if (!dt) {
      dt = makeTable('#empTable', [
        { data: 'id' },
        { data: 'name', render: function (d) { return esc(d); } },
        { data: 'email', render: function (d) { return esc(d); } },
        { data: 'phone' },
        { data: 'role_name', render: function (d) { return esc(d); } },
        { data: 'manager_name', render: function (d) { return d ? esc(d) : '-'; } },
        { data: 'status', render: function (d, type) { return type === 'display' ? badge(d) : d; } },
        { data: null, orderable: false, searchable: false, render: function (d, type, row) { return actions(row); } }
      ]);
      bind();
    }

    $('#btnAddEmp').toggleClass('d-none', !can('employee.create'));

    api('employees_list.php').done(function (res) {
      if (!res.status) {
        showToast(res.message, 'red');
        return;
      }
      emps = res.data;
      fillTable(dt, emps);
    });
  }

  function openForm(row) {
    var $f = $('#empForm');
    var edit = !!row;
    var setRole = can('employee.set_role');

    $f[0].reset();
    clearFieldErrors($f);

    $('#empModalTitle').text(edit ? 'Edit employee' : 'Add employee');
    $('#empId').val(edit ? row.id : '');
    $('#empPassHint').text(edit ? 'Leave empty to keep the current password.' : '');

    $('#grpRole, #grpManager').toggleClass('d-none', !setRole).find('select').prop('disabled', !setRole);
    $('#grpStatus').toggleClass('d-none', !edit).find('select').prop('disabled', !edit);

    if (edit) {
      $('#empName').val(row.name);
      $('#empEmail').val(row.email);
      $('#empPhone').val(row.phone);
      $('#empDepartment').val(row.department || '');
      $('#empDesignation').val(row.designation || '');
      $('#empStatus').val(row.status);
    }

    if (!setRole) {
      openModal('empModal');
      return;
    }

    // role and manager lists
    api('roles_list.php').done(function (res) {
      var roles = res.status ? res.data : [];
      var assignable = $.grep(roles, function (r) { return r.is_admin == 0; });
      fillSelect($('#empRole'), assignable, 'id', function (r) { return r.name; }, 'Select a role');

      var others = $.grep(emps, function (u) { return !edit || u.id != row.id; });
      fillSelect($('#empManager'), others, 'id', function (u) { return u.name + ' (' + u.role_name + ')'; }, 'No manager');

      if (edit) {
        $('#empRole').val(row.role_id);
        $('#empManager').val(row.manager_id || '');
      }
      openModal('empModal');
    });
  }

  function bind() {
    $('#btnAddEmp').on('click', function () { openForm(null); });

    $('#empTable').on('click', '.btn-edit', function () {
      openForm(findEmp($(this).attr('data-id')));
    });

    $('#empTable').on('click', '.btn-del', function () {
      var row = findEmp($(this).attr('data-id'));
      confirmBox('Delete ' + row.name + '? Their tasks and leave requests are deleted too.', function () {
        api('employee_delete.php', 'POST', { id: row.id }).done(function (res) {
          showToast(res.message, res.status ? 'green' : 'red');
          if (res.status) load();
        });
      });
    });

    $('#empForm').on('submit', function (e) {
      e.preventDefault();
      var $f = $(this);
      var edit = $('#empId').val() !== '';
      clearFieldErrors($f);
      $('#btnEmpSave').prop('disabled', true);

      api(edit ? 'employee_update.php' : 'employee_create.php', 'POST', $f.serialize()).done(function (res) {
        $('#btnEmpSave').prop('disabled', false);
        if (res.status) {
          closeModal('empModal');
          showToast(res.message, 'green');
          load();
        } else {
          showToast(res.message, 'red');
          showFieldErrors($f, res.errors);
        }
      });
    });
  }

  return { load: load };
})();
