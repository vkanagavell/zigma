// app.js : builds the side menu from the permissions of the logged in user and opens pages

// a menu item shows when the user has at least one of its permissions
var MENU = [
  { key: 'home',      label: 'Home',                    icon: 'fa-home',      perms: ['dashboard.view'] },
  { key: 'employees', label: 'Employees',               icon: 'fa-users',     perms: ['employee.view_all', 'employee.view_team'] },
  { key: 'tasks',     label: 'Tasks',                   icon: 'fa-tasks',     perms: ['task.view_own', 'task.view_team', 'task.view_all'] },
  { key: 'leave',     label: 'Leave',                   icon: 'fa-calendar',  perms: ['leave.view_own', 'leave.view_team', 'leave.view_all', 'leave.apply'] },
  { key: 'activity',  label: 'Activity',                icon: 'fa-history',   perms: ['activity.view_team', 'activity.view_all'] },
  { key: 'roles',     label: 'Roles and permissions',   icon: 'fa-lock',      perms: ['role.view'] },
  { key: 'reports',   label: 'Reports',                 icon: 'fa-bar-chart', perms: ['report.view'] }
];

function buildMenu() {
  var html = '';
  var first = null;

  $.each(MENU, function (i, m) {
    if (canAny(m.perms)) {
      if (!first) first = m.key;
      html += '<li><a href="#' + m.key + '" data-page="' + m.key + '" class="side-link">'
            + '<i class="fa ' + m.icon + ' fa-fw"></i> ' + esc(m.label) + '</a></li>';
    }
  });

  $('#menu').html(html);
  return first;
}

function showSection(key) {
  $('.page-section').addClass('d-none');
  $('#sec-' + key).removeClass('d-none');
  $('#menu a').removeClass('active');
  $('#menu a[data-page="' + key + '"]').addClass('active');

  if (location.hash !== '#' + key) {
    history.replaceState(null, '', '#' + key);
  }

  var panel = document.getElementById('sideMenu');
  var off = bootstrap.Offcanvas.getInstance(panel);
  if (off) off.hide();

  PAGES[key].load();
}

// sign the user out after a period without any mouse, keyboard or touch use
function startIdleTimer(seconds) {
  var limit = seconds * 1000;
  var lastActive = Date.now();
  var lastPing = Date.now();
  var warned = false;

  $(document).on('mousemove keydown click scroll touchstart', function () {
    lastActive = Date.now();
    warned = false;
  });

  var timer = setInterval(function () {
    var now = Date.now();
    var idle = now - lastActive;

    if (idle >= limit) {
      clearInterval(timer);
      showToast('You were inactive for too long. Signing you out...', 'red');
      setTimeout(function () {
        window.location.href = 'logout.php?reason=idle';
      }, 1500);
      return;
    }

    // one minute before the end: warn the user
    if (!warned && limit > 120000 && idle >= limit - 60000) {
      warned = true;
      showToast('You will be signed out in 1 minute because of inactivity. Move the mouse to stay signed in.', 'red');
    }

    // the person is still using the page: tell the server, so the server session does not end
    if (lastActive > lastPing && now - lastPing > 120000) {
      lastPing = now;
      api('me.php');
    }
  }, 10000);
}

$(document).ready(function () {

  $('#menu').on('click', 'a', function (e) {
    e.preventDefault();
    showSection($(this).attr('data-page'));
  });

  api('me.php').done(function (res) {
    if (!res.status) {
      window.location.href = 'login.php';
      return;
    }

    ME = res;
    startIdleTimer(res.session_timeout || 600);
    $('#userName').text(res.user.name);
    $('#userRole').text(res.user.role_name);

    var first = buildMenu();
    if (!first) {
      $('#sec-none').removeClass('d-none');
      return;
    }

    var start = location.hash.replace('#', '');
    if (!start || !$('#menu a[data-page="' + start + '"]').length) {
      start = first;
    }
    showSection(start);
  });
});
