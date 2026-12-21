// common.js : small helpers used by every page

var ME = null;      // logged in user + permissions (filled by app.js)
var PAGES = {};     // every dashboard page registers itself here

function esc(s) {
  var t = $('<div>').text(s == null ? '' : String(s)).html();
  return t.replace(/"/g, '&quot;');
}

function label(s) {
  s = String(s == null ? '' : s).replace(/_/g, ' ');
  return s.charAt(0).toUpperCase() + s.slice(1);
}

function today() {
  var d = new Date();
  var m = ('0' + (d.getMonth() + 1)).slice(-2);
  var day = ('0' + d.getDate()).slice(-2);
  return d.getFullYear() + '-' + m + '-' + day;
}

function showToast(msg, color) {
  $('#toastMsg').text(msg);
  $('#toastBox').css('background-color', color === 'red' ? '#b3261e' : '#1c7c4d');
  bootstrap.Toast.getOrCreateInstance(document.getElementById('toastBox'), { delay: 3500 }).show();
}

// login and forgot password pages: error text under each field
function clearErrors() {
  $('.error').text('');
}

// call one API file. It always gives back the JSON, also when the server answers 403, 422 and so on
function api(url, method, data) {
  var d = $.Deferred();

  $.ajax({ url: 'api/' + url, type: method || 'GET', data: data || {}, dataType: 'json' })
    .done(function (res) {
      d.resolve(res);
    })
    .fail(function (xhr) {
      if (xhr.status === 401) {
        window.location.href = 'login.php?expired=1';
        return;
      }
      d.resolve(xhr.responseJSON || { status: false, message: 'Server error, try again' });
    });

  return d.promise();
}

function can(code) {
  return !!ME && ME.permissions.indexOf(code) !== -1;
}

function canAny(codes) {
  for (var i = 0; i < codes.length; i++) {
    if (can(codes[i])) return true;
  }
  return false;
}

// field errors inside a modal form: .is-invalid + the .invalid-feedback next to the input
function clearFieldErrors($form) {
  $form.find('.is-invalid').removeClass('is-invalid');
  $form.find('.invalid-feedback').text('');
}

function showFieldErrors($form, errors) {
  $.each(errors || {}, function (field, msg) {
    var $input = $form.find('[name="' + field + '"]');
    $input.addClass('is-invalid');
    $input.siblings('.invalid-feedback').text(msg);
  });
}

function openModal(id) {
  bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
}

function closeModal(id) {
  bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).hide();
}

function confirmBox(message, onYes) {
  $('#confirmText').text(message);
  $('#btnConfirmYes').off('click').on('click', function () {
    closeModal('confirmModal');
    onYes();
  });
  openModal('confirmModal');
}

var BADGE = {
  pending: 'warning', in_progress: 'info', completed: 'success',
  approved: 'success', rejected: 'danger', active: 'success', inactive: 'secondary',
  low: 'secondary', medium: 'primary', high: 'danger'
};

function badge(value) {
  return '<span class="badge text-bg-' + (BADGE[value] || 'secondary') + '">' + esc(label(value)) + '</span>';
}

function makeTable(selector, columns, order) {
  return $(selector).DataTable({
    data: [],
    columns: columns,
    order: order || [[0, 'desc']],
    autoWidth: false,
    pageLength: 10,
    language: { emptyTable: 'Nothing here yet', zeroRecords: 'No matching records found' }
  });
}

function fillTable(dt, rows) {
  dt.clear().rows.add(rows).draw();
}

function fillSelect($select, rows, valueKey, textFn, placeholder) {
  var html = placeholder ? '<option value="">' + esc(placeholder) + '</option>' : '';
  $.each(rows, function (i, r) {
    html += '<option value="' + esc(r[valueKey]) + '">' + esc(textFn(r)) + '</option>';
  });
  $select.html(html);
}
