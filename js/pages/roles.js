PAGES.roles = (function () {
  var dt = null;
  var roles = [];
  var allPermissions = null;

  function findRole(id) {
    for (var i = 0; i < roles.length; i++) {
      if (roles[i].id == id) return roles[i];
    }
    return null;
  }

  function actions(row) {
    var h = '<button class="btn btn-sm btn-outline-primary btn-perm me-1" data-id="' + row.id + '"><i class="fa fa-key"></i> Permissions</button>';
    if (can('role.manage')) {
      h += '<button class="btn btn-sm btn-outline-secondary btn-edit me-1" data-id="' + row.id + '"><i class="fa fa-pencil"></i> Edit</button>';
      if (row.is_system == 0) {
        h += '<button class="btn btn-sm btn-outline-danger btn-del" data-id="' + row.id + '"><i class="fa fa-trash"></i> Delete</button>';
      }
    }
    return h;
  }

  function load() {
    if (!dt) {
      dt = makeTable('#roleTable', [
        { data: 'id' },
        { data: 'name', render: function (d, type, row) {
            return esc(d) + (row.is_system == 1 && type === 'display' ? ' <span class="badge text-bg-light border">System</span>' : '');
        } },
        { data: 'description', render: function (d) { return d ? esc(d) : '-'; } },
        { data: 'user_count' },
        { data: 'permission_count' },
        { data: null, orderable: false, searchable: false, render: function (d, type, row) { return actions(row); } }
      ], [[0, 'asc']]);
      bind();
    }

    $('#btnAddRole').toggleClass('d-none', !can('role.manage'));

    api('roles_list.php').done(function (res) {
      if (!res.status) {
        showToast(res.message, 'red');
        return;
      }
      roles = res.data;
      fillTable(dt, roles);
    });
  }

  function openRoleForm(row) {
    var $f = $('#roleForm');
    $f[0].reset();
    clearFieldErrors($f);
    $('#roleModalTitle').text(row ? 'Edit role' : 'Add role');
    $('#roleId').val(row ? row.id : '');
    $('#roleName').val(row ? row.name : '').prop('readonly', !!row && row.is_system == 1);
    $('#roleDescription').val(row ? (row.description || '') : '');
    openModal('roleModal');
  }

  function drawPermissions(list, checked, readOnly) {
    var groups = {};
    $.each(list, function (i, p) {
      if (!groups[p.module]) groups[p.module] = [];
      groups[p.module].push(p);
    });

    var h = '';
    $.each(groups, function (module, items) {
      h += '<div class="perm-group"><h3>' + esc(module) + '</h3><div class="row g-2">';
      $.each(items, function (i, p) {
        h += '<div class="col-md-6"><div class="form-check">'
           + '<input class="form-check-input perm-check" type="checkbox" value="' + p.id + '" id="perm' + p.id + '"'
           + (checked.indexOf(p.id) !== -1 ? ' checked' : '') + (readOnly ? ' disabled' : '') + '>'
           + '<label class="form-check-label" for="perm' + p.id + '">' + esc(p.description) + '<span class="d-block small text-muted">' + esc(p.code) + '</span></label>'
           + '</div></div>';
      });
      h += '</div></div>';
    });
    $('#permBody').html(h);
  }

  function openPermissions(row) {
    var own = row.id == ME.user.role_id;
    var readOnly = !can('role.manage') || own;

    $('#permModalTitle').text('Permissions for ' + row.name);
    $('#permRoleId').val(row.id);
    $('#permNote').text(own ? 'You cannot change the permissions of your own role.' : (readOnly ? 'You can view these permissions but not change them.' : 'Tick what this role is allowed to do. Changes work at once.'));
    $('#btnPermSave').toggleClass('d-none', readOnly);

    var show = function (perms, checked) {
      drawPermissions(perms, checked, readOnly);
      openModal('permModal');
    };

    api('role_permissions_get.php', 'GET', { role_id: row.id }).done(function (res) {
      var checked = res.status ? $.map(res.data, function (p) { return p.id; }) : [];

      if (allPermissions) {
        show(allPermissions, checked);
        return;
      }
      api('permissions_list.php').done(function (r2) {
        allPermissions = r2.status ? r2.data : [];
        show(allPermissions, checked);
      });
    });
  }

  function bind() {
    $('#btnAddRole').on('click', function () { openRoleForm(null); });

    $('#roleTable').on('click', '.btn-edit', function () {
      openRoleForm(findRole($(this).attr('data-id')));
    });

    $('#roleTable').on('click', '.btn-perm', function () {
      openPermissions(findRole($(this).attr('data-id')));
    });

    $('#roleTable').on('click', '.btn-del', function () {
      var row = findRole($(this).attr('data-id'));
      confirmBox('Delete the role ' + row.name + '?', function () {
        api('role_delete.php', 'POST', { id: row.id }).done(function (res) {
          showToast(res.message, res.status ? 'green' : 'red');
          if (res.status) load();
        });
      });
    });

    $('#roleForm').on('submit', function (e) {
      e.preventDefault();
      var $f = $(this);
      clearFieldErrors($f);
      $('#btnRoleSave').prop('disabled', true);

      api('role_save.php', 'POST', $f.serialize()).done(function (res) {
        $('#btnRoleSave').prop('disabled', false);
        if (res.status) {
          closeModal('roleModal');
          showToast(res.message, 'green');
          load();
        } else {
          showToast(res.message, 'red');
          showFieldErrors($f, res.errors);
        }
      });
    });

    $('#btnPermSave').on('click', function () {
      var ids = $('.perm-check:checked').map(function () { return this.value; }).get();
      $('#btnPermSave').prop('disabled', true);

      api('role_permissions_save.php', 'POST', { role_id: $('#permRoleId').val(), permission_ids: ids.join(',') }).done(function (res) {
        $('#btnPermSave').prop('disabled', false);
        showToast(res.message, res.status ? 'green' : 'red');
        if (res.status) {
          closeModal('permModal');
          load();
        }
      });
    });
  }

  return { load: load };
})();
