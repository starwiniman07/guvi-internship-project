/**
 * profile.js
 * Loads & updates the user profile.
 * Auth is validated via session_token stored in localStorage.
 * Backend also verifies token against Redis before serving data.
 */

$(document).ready(function () {

  /* ── Guard: must be logged in ── */
  const token   = localStorage.getItem('session_token');
  const userId  = localStorage.getItem('user_id');
  const userName = localStorage.getItem('user_name') || '';
  const userEmail = localStorage.getItem('user_email') || '';

  if (!token || !userId) {
    window.location.href = 'login.html';
    return;
  }

  /* ── Pre-fill nav and header from localStorage (fast paint) ── */
  $('#navUsername').text(userName);
  $('#headerName').text(userName);
  $('#headerEmail').text(userEmail);
  $('#avatarCircle').text(userName.charAt(0).toUpperCase() || '?');
  $('#viewName').text(userName).removeClass('not-set');
  $('#viewEmail').text(userEmail).removeClass('not-set');

  /* ── Alert helpers ── */
  function showAlert(msg, type) {
    $('#alertMsg')
      .removeClass('success error')
      .addClass(type)
      .text(msg)
      .get(0).scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function hideAlert() {
    $('#alertMsg').removeClass('success error').text('');
  }

  /* ── Fetch full profile from backend ── */
  function loadProfile() {
    $.ajax({
      url     : 'php/profile.php',
      type    : 'GET',
      headers : { 'X-Session-Token': token, 'X-User-Id': userId },
      dataType: 'json',
      success : function (res) {
        if (res.success && res.profile) {
          renderProfile(res.profile);
        } else if (res.auth_error) {
          doLogout();
        } else {
          showAlert(res.message || 'Could not load profile.', 'error');
        }
      },
      error : function () {
        showAlert('Server error while loading profile.', 'error');
      }
    });
  }

  /* ── Render profile details into view panel ── */
  function renderProfile(p) {
    setDetail('viewName',    p.fullname,  $('#editName'));
    setDetail('viewEmail',   p.email);
    setDetail('viewAge',     p.age,       null);
    setDetail('viewDob',     p.dob,       $('#editDob'));
    setDetail('viewContact', p.contact,   $('#editContact'));
    setDetail('viewGender',  p.gender,    $('#editGender'));
    setDetail('viewCity',    p.city,      $('#editCity'));
    setDetail('viewBio',     p.bio,       $('#editBio'));

    // Update header avatar
    if (p.fullname) {
      $('#headerName').text(p.fullname);
      $('#navUsername').text(p.fullname);
      $('#avatarCircle').text(p.fullname.charAt(0).toUpperCase());
    }
  }

  function setDetail(viewId, value, $editEl) {
    const $view = $('#' + viewId);
    if (value) {
      $view.text(value).removeClass('not-set');
      if ($editEl) $editEl.val(value);
    } else {
      $view.text('Not set').addClass('not-set');
    }
  }

  loadProfile();

  /* ── DOB → Age auto-calculation ── */
  $('#editDob').on('change', function () {
    const dob = $(this).val();
    if (!dob) { $('#editAge').val(''); return; }
    const today = new Date();
    const birth = new Date(dob);
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
    $('#editAge').val(age >= 0 ? age : '');
  });

  /* ── Toggle edit / view panels ── */
  $('#editBtn').on('click', function () {
    $('#viewPanel').removeClass('col-lg-5').addClass('col-lg-5 d-none d-lg-block');
    $('#editPanel').show();
  });

  $('#cancelEditBtn').on('click', function () {
    $('#viewPanel').removeClass('d-none d-lg-block').addClass('col-lg-5');
    $('#editPanel').hide();
    hideAlert();
  });

  /* ── Save profile ── */
  $('#saveProfileBtn').on('click', function () {
    hideAlert();

    // Minimal validation
    const name = $.trim($('#editName').val());
    if (!name) {
      $('#editName').addClass('is-invalid');
      $('#editName-err').text('Full name cannot be empty.');
      return;
    }

    const contact = $.trim($('#editContact').val());
    if (contact && !/^[\d\s\+\-\(\)]{7,15}$/.test(contact)) {
      $('#editContact').addClass('is-invalid');
      $('#editContact-err').text('Enter a valid contact number.');
      return;
    }

    $('#saveBtnText').text('Saving…');
    $('#saveSpinner').removeClass('d-none');
    $('#saveProfileBtn').prop('disabled', true);

    const payload = {
      fullname : name,
      dob      : $('#editDob').val(),
      age      : $('#editAge').val(),
      contact  : contact,
      gender   : $('#editGender').val(),
      city     : $.trim($('#editCity').val()),
      bio      : $.trim($('#editBio').val())
    };

    $.ajax({
      url     : 'php/profile.php',
      type    : 'POST',
      headers : { 'X-Session-Token': token, 'X-User-Id': userId },
      data    : JSON.stringify(payload),
      contentType : 'application/json',
      dataType    : 'json',
      success : function (res) {
        if (res.success) {
          showAlert('Profile updated successfully!', 'success');
          // Update localStorage name
          localStorage.setItem('user_name', name);
          loadProfile();
          // Switch back to view panel after short delay
          setTimeout(function () {
            $('#cancelEditBtn').trigger('click');
          }, 1200);
        } else if (res.auth_error) {
          doLogout();
        } else {
          showAlert(res.message || 'Update failed. Please try again.', 'error');
        }
      },
      error : function () {
        showAlert('Server error while saving profile.', 'error');
      },
      complete : function () {
        $('#saveBtnText').text('Save Changes');
        $('#saveSpinner').addClass('d-none');
        $('#saveProfileBtn').prop('disabled', false);
      }
    });
  });

  /* ── Clear field errors on input ── */
  $('#editName, #editContact').on('input', function () {
    $(this).removeClass('is-invalid');
    $('#' + $(this).attr('id') + '-err').text('');
  });

  /* ── Logout ── */
  function doLogout() {
    // Invalidate session on backend (fire and forget)
    $.ajax({
      url     : 'php/login.php',
      type    : 'DELETE',
      headers : { 'X-Session-Token': token, 'X-User-Id': userId },
      dataType: 'json'
    });
    // Clear localStorage
    localStorage.removeItem('session_token');
    localStorage.removeItem('user_id');
    localStorage.removeItem('user_email');
    localStorage.removeItem('user_name');
    window.location.href = 'login.html';
  }

  $('#logoutBtn').on('click', doLogout);

});