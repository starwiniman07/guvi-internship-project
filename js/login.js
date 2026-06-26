/**
 * login.js
 * Handles login form validation and AJAX submission.
 * Stores session token in localStorage (no PHP session).
 */

$(document).ready(function () {

  /* ── If already logged in, skip to profile ── */
  if (localStorage.getItem('session_token')) {
    window.location.href = 'profile.html';
    return;
  }

  /* ── Toggle password visibility ── */
  $('#togglePwd').on('click', function () {
    const $pwd = $('#password');
    const isHidden = $pwd.attr('type') === 'password';
    $pwd.attr('type', isHidden ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
  });

  /* ── Validation ── */
  function validate() {
    let isValid = true;
    $('.form-control').removeClass('is-invalid');
    $('.invalid-feedback').text('');

    const email = $.trim($('#email').val());
    const pwd   = $('#password').val();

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

  /* ── Login button click ── */
  $('#loginBtn').on('click', function () {
    hideAlert();
    if (!validate()) return;

    $('#btnText').text('Signing in…');
    $('#btnSpinner').removeClass('d-none');
    $('#loginBtn').prop('disabled', true);

    const payload = {
      email    : $.trim($('#email').val()),
      password : $('#password').val()
    };

    $.ajax({
      url     : 'php/login.php',
      type    : 'POST',
      data    : JSON.stringify(payload),
      contentType : 'application/json',
      dataType    : 'json',
      success : function (res) {
        if (res.success) {
          /**
           * Store session token & user metadata in localStorage.
           * The token is also held in Redis on the backend for validation.
           */
          localStorage.setItem('session_token', res.token);
          localStorage.setItem('user_id',        res.user_id);
          localStorage.setItem('user_email',     res.email);
          localStorage.setItem('user_name',      res.fullname);

          showAlert('Login successful! Redirecting…', 'success');
          setTimeout(function () {
            window.location.href = 'profile.html';
          }, 1000);
        } else {
          showAlert(res.message || 'Invalid credentials. Please try again.', 'error');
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
        $('#btnText').text('Sign In');
        $('#btnSpinner').addClass('d-none');
        $('#loginBtn').prop('disabled', false);
      }
    });
  });

  /* ── Clear field errors on input ── */
  $('.form-control').on('input', function () {
    $(this).removeClass('is-invalid');
    $('#' + $(this).attr('id') + '-err').text('');
  });

  /* ── Enter key support ── */
  $(document).on('keydown', function (e) {
    if (e.key === 'Enter') $('#loginBtn').trigger('click');
  });

});