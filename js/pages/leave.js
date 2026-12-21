PAGES.leave = (function () {
  var dt = null;
  var rows = [];

  function findRow(id) {
    for (var i = 0; i < rows.length; i++) {
      if (rows[i].id == id) return rows[i];
    }
    return null;
  }

  function load() {
    if (!dt) {
      dt = makeTable('#leaveTable', [
        { data: 'id' },
        { data: 'user_name', render: function (d) { return esc(d); } },
        { data: 'leave_type', render: function (d) { return esc(label(d)); } },
        { data: 'start_date' },
        { data: 'end_date' },
        { data: 'days' },
        { data: 'reason', render: function (d) { return d ? esc(d) : '-'; } },
        { data: 'status', render: function (d, type, row) {
            if (type !== 'display') return d;
            return badge(d) + (row.review_note ? '<div class="text-muted small">' + esc(row.review_note) + '</div>' : '');
        } },
        { data: 'reviewed_by_name', render: function (d) { return d ? esc(d) : '-'; } },
        { data: null, orderable: false, searchable: false, render: function (d, type, row) {
            if (can('leave.approve') && row.status == 'pending' && row.user_id != ME.user.id) {
              return '<button class="btn btn-sm btn-outline-primary btn-review" data-id="' + row.id + '">Review</button>';
            }
            return '-';
        } }
      ]);
      bind();
    }

    $('#btnApplyLeave').toggleClass('d-none', !can('leave.apply'));

    api('leave_list.php', 'GET', { status: $('#leaveFilter').val() }).done(function (res) {
      if (!res.status) {
        showToast(res.message, 'red');
        return;
      }
      rows = res.data;
      fillTable(dt, rows);
    });
  }

  function review(action) {
    var id = $('#reviewId').val();
    $('#btnApprove, #btnReject').prop('disabled', true);

    api('leave_review.php', 'POST', { id: id, action: action, note: $('#reviewNote').val() }).done(function (res) {
      $('#btnApprove, #btnReject').prop('disabled', false);
      showToast(res.message, res.status ? 'green' : 'red');
      if (res.status) {
        closeModal('reviewModal');
        load();
      }
    });
  }

  function bind() {
    $('#leaveFilter').on('change', load);

    $('#btnApplyLeave').on('click', function () {
      var $f = $('#leaveForm');
      $f[0].reset();
      clearFieldErrors($f);
      $('#leaveStart, #leaveEnd').attr('min', today());
      openModal('leaveModal');
    });

    $('#leaveForm').on('submit', function (e) {
      e.preventDefault();
      var $f = $(this);
      clearFieldErrors($f);
      $('#btnLeaveSave').prop('disabled', true);

      api('leave_apply.php', 'POST', $f.serialize()).done(function (res) {
        $('#btnLeaveSave').prop('disabled', false);
        if (res.status) {
          closeModal('leaveModal');
          showToast(res.message, 'green');
          load();
        } else {
          showToast(res.message, 'red');
          showFieldErrors($f, res.errors);
        }
      });
    });

    $('#leaveTable').on('click', '.btn-review', function () {
      var row = findRow($(this).attr('data-id'));
      $('#reviewId').val(row.id);
      $('#reviewNote').val('');
      $('#reviewInfo').text(row.user_name + ' asked for ' + row.days + ' day(s) of ' + row.leave_type
        + ' leave, from ' + row.start_date + ' to ' + row.end_date + '.' + (row.reason ? ' Reason: ' + row.reason : ''));
      openModal('reviewModal');
    });

    $('#btnApprove').on('click', function () { review('approve'); });
    $('#btnReject').on('click', function () { review('reject'); });
  }

  return { load: load };
})();
