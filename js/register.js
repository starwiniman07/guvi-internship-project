/**
 * register.js
 * Handles registration form validation and AJAX submission.
 * Uses jQuery AJAX strictly — no native form submission.
 */

$(document).ready(function () {

  /* ── Toggle password visibility ── */
  $('#togglePwd').on('click', function () {
    const $pwd = $('#password');
    const isHidden = $pwd.attr('type') === 'password';
    $pwd.attr('type', isHidden ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
  });

  /* ── Client-side validation ── */
  function validate() {
    let isValid = true;

    // Reset errors
    $('.form-control').removeClass('is-invalid');
    $('.invalid-feedback').text('');

    const name    = $.trim($('#fullname').val());
    const email   = $.trim($('#email').val());
    const pwd     = $('#password').val();
    const confirm = $('#confirmPassword').val();

    if (!name) {
      showFieldError('fullname', 'Full name is required.');
      isValid = false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email) {
      showFieldError('email', 'Email is required.');
      isValid = false;
    } else if (!emailRegex.test(email)) {
      showFieldError('email', 'Enter a valid email address.');
      isValid = false;
    }

    if (!pwd) {
      showFieldError('password', 'Password is required.');
      isValid = false;
    } else if (pwd.length < 6) {
      showFieldError('password', 'Password must be at least 6 characters.');
      isValid = false;
    }

    if (!confirm) {
      showFieldError('confirmPassword', 'Please confirm your password.');
      isValid = false;
    } else if (pwd !== confirm) {
      showFieldError('confirmPassword', 'Passwords do not match.');
      isValid = false;
    }

    return isValid;
  }

  function showFieldError(fieldId, msg) {
    $('#' + fieldId).addClass('is-invalid');
    $('#' + fieldId + '-err').text(msg);
  }

  /* ── Alert helpers ── */
  function showAlert(msg, type) {
    $('#alertMsg')
      .removeClass('success error')
      .addClass(type)
      .text(msg);
  }

  function hideAlert() {
    $('#alertMsg').removeClass('success error').text('');
  }

  /* ── Register button click ── */
  $('#registerBtn').on('click', function () {
    hideAlert();
    if (!validate()) return;

    // Show loading state
    $('#btnText').text('Registering…');
    $('#btnSpinner').removeClass('d-none');
    $('#registerBtn').prop('disabled', true);

    const payload = {
      fullname : $.trim($('#fullname').val()),
      email    : $.trim($('#email').val()),
      password : $('#password').val()
    };

    $.ajax({
      url     : 'php/register.php',
      type    : 'POST',
      data    : JSON.stringify(payload),
      contentType : 'application/json',
      dataType    : 'json',
      success : function (res) {
        if (res.success) {
          showAlert('Account created! Redirecting to login…', 'success');
          setTimeout(function () {
            window.location.href = 'login.html';
          }, 1500);
        } else {
          showAlert(res.message || 'Registration failed. Please try again.', 'error');
        }
      },
      error : function (xhr) {
        let msg = 'Server error. Please try again later.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          msg = xhr.responseJSON.message;
        }
        showAlert(msg, 'error');
      },
      complete : function () {
        $('#btnText').text('Register');
        $('#btnSpinner').addClass('d-none');
        $('#registerBtn').prop('disabled', false);
      }
    });
  });

  /* ── Real-time field clear on input ── */
  $('.form-control').on('input', function () {
    $(this).removeClass('is-invalid');
    $('#' + $(this).attr('id') + '-err').text('');
  });

  /* ── Allow Enter key to submit ── */
  $(document).on('keydown', function (e) {
    if (e.key === 'Enter') $('#registerBtn').trigger('click');
  });

});