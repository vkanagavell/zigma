function loginUser() {
  return $.ajax({
    url: '/api/login.php',
    type: 'POST',
    data: $('#loginform').serialize(),
    dataType: 'json'
  });
}

function showLoginErrors(errors) {
  $('#loginIdErr').text(errors.login_id || '');
  $('#passErr').text(errors.password || '');
}

$(document).ready(function () {

  if (location.search.indexOf('expired=1') !== -1) {
    showToast('You were signed out because you were inactive. Please sign in again.', 'red');
  }

  $('#loginform').on('submit', function (e) {
    e.preventDefault();
    clearErrors();

    var loginId  = $('#login_id').val().trim();
    var password = $('#password').val();
    var valid = true;

    if (loginId === '') {
      $('#loginIdErr').text('Enter your email or mobile number');
      valid = false;
    }

    if (password === '') {
      $('#passErr').text('Enter your password');
      valid = false;
    }

    if (!valid) {
      return;
    }

    $('#btnSubmit').prop('disabled', true);

    loginUser()
      .done(function (res) {
        if (res.status) {
          showToast(res.message, 'green');
          setTimeout(function () {
            window.location.href = 'dashboard.php';
          }, 500);
        } else {
          showToast(res.message, 'red');
          if (res.errors) {
            showLoginErrors(res.errors);
          }
        }
      })
      .fail(function () {
        showToast('Server error, try again', 'red');
      })
      .always(function () {
        $('#btnSubmit').prop('disabled', false);
      });
  });
});
