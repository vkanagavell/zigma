function checkUser(loginId) {
  return $.ajax({
    url: 'api/check_user.php',
    type: 'POST',
    data: { login_id: loginId },
    dataType: 'json'
  });
}

function resetPassword() {
  return $.ajax({
    url: 'api/forgotpwdapi.php',
    type: 'POST',
    data: $('#resetform').serialize(),
    dataType: 'json'
  });
}

function showResetErrors(errors) {
  $('#loginIdErr').text(errors.login_id || '');
  $('#passErr').text(errors.password || '');
  $('#confirmErr').text(errors.confirm_password || '');
}

$(document).ready(function () {

  // green tick or red cross when the user leaves the field
  $('#login_id').on('blur', function () {
    var loginId = $(this).val().trim();
    if (loginId === '') {
      $('#user-check').html('');
      return;
    }
    checkUser(loginId)
      .done(function (res) {
        if (res.exists) {
          $('#user-check').html('<i class="fa fa-check text-success"></i>');
        } else {
          $('#user-check').html('<i class="fa fa-times text-danger"></i>');
        }
      })
      .fail(function () {
        $('#user-check').html('');
      });
  });

  $('#resetform').on('submit', function (e) {
    e.preventDefault();
    clearErrors();
    $('#btnSubmit').prop('disabled', true);

    resetPassword()
      .done(function (res) {
        if (res.status) {
          showToast(res.message, 'green');
          $('#resetform')[0].reset();
          $('#user-check').html('');
          setTimeout(function () {
            window.location.href = 'login.php';
          }, 1500);
        } else {
          showToast(res.message, 'red');
          if (res.errors) {
            showResetErrors(res.errors);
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
