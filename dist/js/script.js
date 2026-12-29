function start_loader() {
  if ($('#preloader').length === 0) {
    $('body').append('<div id="preloader"><div class="loader-holder"></div></div>');
  }
}

function end_loader() {
  $('#preloader').fadeOut('fast', function() {
    $(this).remove();
  });
}

window.alert_toast = function($msg, $bg, $pos) {
  $msg = $msg || 'Notification';
  $bg = $bg || 'success';
  $pos = $pos || 'top';
  if (typeof Swal !== 'undefined') {
    var Toast = Swal.mixin({
      toast: true,
      position: $pos,
      showConfirmButton: false,
      timer: 3500
    });
    Toast.fire({
      icon: $bg,
      title: $msg
    });
  } else {
    alert($msg);
  }
};

// Automatically attach CSRF token header to all same-origin AJAX requests
if (typeof jQuery !== 'undefined') {
  jQuery.ajaxSetup({
    beforeSend: function(xhr, settings) {
      var method = (settings.type || 'GET').toUpperCase();
      if (method !== 'GET' && method !== 'HEAD' && typeof _csrf_token_ !== 'undefined' && _csrf_token_) {
        xhr.setRequestHeader('X-CSRF-Token', _csrf_token_);
      }
    }
  });
}

// Pure vanilla JS preloader safety fallback (never stay stuck on spinner)
(function() {
  function clearPreloader() {
    var el = document.getElementById('preloader');
    if (el && el.parentNode) {
      el.parentNode.removeChild(el);
    }
  }
  document.addEventListener('DOMContentLoaded', function() {
    setTimeout(clearPreloader, 1500);
  });
  window.addEventListener('load', clearPreloader);
  setTimeout(clearPreloader, 8000);
})();

$(document).ready(function() {
  // Login
  $('#login-frm').submit(function(e) {
    e.preventDefault();
    start_loader();
    $('.err_msg').remove();
    $.ajax({
      url: _base_url_ + 'classes/Login.php?f=login',
      method: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      error: function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Incorrect username or password.';
        var _frm = $('#login-frm');
        _frm.prepend($('<div class="alert alert-danger text-white err_msg"></div>').text(msg));
        end_loader();
      },
      success: function(resp) {
        if (resp && resp.status === 'success') {
          if (resp.csrf_token) {
            _csrf_token_ = resp.csrf_token;
          }
          location.replace(resp.redirect || (_base_url_ + 'admin/'));
          return;
        }
        var _frm = $('#login-frm');
        if (resp && resp.status === 'notverified') {
          _frm.prepend('<div class="alert alert-danger text-white err_msg"><i class="fa fa-exclamation-triangle"></i> Your account is not yet verified.</div>');
        } else {
          _frm.prepend('<div class="alert alert-danger text-white err_msg"><i class="fa fa-exclamation-triangle"></i> Incorrect username or password.</div>');
        }
        _frm.find('input').addClass('is-invalid');
        $('[name="username"]').focus();
        end_loader();
      }
    });
  });

  // System Info
  $('#system-frm').submit(function(e) {
    e.preventDefault();
    start_loader();
    $('.err_msg').remove();
    $.ajax({
      url: _base_url_ + 'classes/SystemSettings.php?f=update_settings',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      dataType: 'json',
      error: function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'An error occurred.';
        $('#msg').html($('<div class="alert alert-danger err_msg"></div>').text(msg));
        end_loader();
      },
      success: function(resp) {
        if (resp && resp.status === 'success') {
          location.reload();
        } else {
          var msg = (resp && resp.msg) ? resp.msg : 'An error occurred.';
          $('#msg').html($('<div class="alert alert-danger err_msg"></div>').text(msg));
          end_loader();
        }
      }
    });
  });
});
