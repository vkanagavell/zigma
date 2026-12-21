PAGES.activity = (function () {
  var dt = null;

  function load() {
    if (!dt) {
      dt = makeTable('#activityTable', [
        { data: 'created_at' },
        { data: 'user_name', render: function (d) { return d ? esc(d) : 'Deleted user'; } },
        { data: 'action', render: function (d) { return esc(label(d)); } },
        { data: 'details', render: function (d) { return d ? esc(d) : '-'; } }
      ]);
    }

    api('activity_list.php', 'GET', { limit: 300 }).done(function (res) {
      if (!res.status) {
        showToast(res.message, 'red');
        return;
      }
      fillTable(dt, res.data);
    });
  }

  return { load: load };
})();
