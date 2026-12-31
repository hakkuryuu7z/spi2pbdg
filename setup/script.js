(function () {
  'use strict';

  var API_URL = 'setup/api_setup.php';
  var shell = document.querySelector('.st-shell');
  var isEditMode = shell && shell.getAttribute('data-mode') === 'edit';
  var currentStep = 1;
  var totalSteps = 3;

  var elForm = document.getElementById('st-form');
  var elAlert = document.getElementById('st-alert');
  var elBtnPrev = document.getElementById('st-btn-prev');
  var elBtnNext = document.getElementById('st-btn-next');
  var elBtnSubmit = document.getElementById('st-btn-submit');
  var stepBtns = document.querySelectorAll('.st-step');
  var panes = document.querySelectorAll('.st-pane');

  function showAlert(type, msg) {
    elAlert.className = 'st-alert ' + (type === 'success' ? 'is-success' : 'is-error');
    elAlert.innerHTML =
      '<i class="fas ' + (type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle') + '"></i>' +
      '<span>' + msg + '</span>';
  }

  function hideAlert() {
    elAlert.className = 'st-alert d-none';
    elAlert.innerHTML = '';
  }

  function val(id) {
    var el = document.getElementById(id);
    return el ? el.value.trim() : '';
  }

  function rawVal(id) {
    var el = document.getElementById(id);
    return el ? el.value : '';
  }

  function goToStep(step) {
    hideAlert();
    currentStep = Math.max(1, Math.min(totalSteps, step));
    panes.forEach(function (p) {
      p.classList.toggle('is-active', Number(p.getAttribute('data-pane')) === currentStep);
    });
    stepBtns.forEach(function (b) {
      var n = Number(b.getAttribute('data-step'));
      b.classList.toggle('is-active', n === currentStep);
      b.classList.toggle('is-done', n < currentStep);
    });
    elBtnPrev.classList.toggle('d-none', currentStep === 1);
    elBtnNext.classList.toggle('d-none', currentStep === totalSteps);
    elBtnSubmit.classList.toggle('d-none', currentStep !== totalSteps);
  }

  function validateStep(step) {
    if (step === 1) {
      if (!val('prod_host') || !val('prod_name') || !val('prod_user')) {
        showAlert('error', 'Host, Nama Database, dan Username DB PROD wajib diisi terlebih dahulu.');
        return false;
      }
      if (!isEditMode && rawVal('prod_pass') === '') {
        showAlert('error', 'Password DB PROD wajib diisi pada setup awal.');
        return false;
      }
    }
    if (step === 3) {
      if (!val('admin_user')) {
        showAlert('error', 'Username Admin EDP wajib diisi.');
        return false;
      }
      if (!isEditMode && rawVal('admin_pass').length < 4) {
        showAlert('error', 'Password Admin EDP wajib diisi minimal 4 karakter.');
        return false;
      }
      if (isEditMode && rawVal('admin_pass') !== '' && rawVal('admin_pass').length < 4) {
        showAlert('error', 'Password baru Admin EDP minimal 4 karakter.');
        return false;
      }
    }
    return true;
  }

  function postApi(payload) {
    return fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }).then(function (res) {
      return res.json().then(function (json) {
        if (!res.ok || !json.success) {
          throw new Error((json && json.message) || 'Terjadi kesalahan pada server.');
        }
        return json;
      });
    });
  }

  function runDbTest(mode) {
    var prefix = mode === 'simulasi' ? 'sim' : 'prod';
    var btn = document.getElementById('st-btn-test-' + prefix);
    var badge = document.getElementById('st-' + prefix + '-status');

    btn.disabled = true;
    badge.className = 'st-test-badge';
    badge.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menguji koneksi...';

    postApi({
      action: 'test_db',
      mode: mode,
      host: val(prefix + '_host'),
      port: val(prefix + '_port') || '5432',
      dbname: val(prefix + '_name'),
      user: val(prefix + '_user'),
      pass: rawVal(prefix + '_pass')
    })
      .then(function (res) {
        var extra = '';
        if (res.branch && (res.branch.singkatan || res.branch.kodeigr)) {
          extra = ' — Cabang terdeteksi: <strong>' +
            (res.branch.singkatan || res.branch.nama) +
            (res.branch.kodeigr ? ' (' + res.branch.kodeigr + ')' : '') +
            '</strong>';
        }
        badge.className = 'st-test-badge is-ok';
        badge.innerHTML = '<i class="fas fa-check-circle"></i> <span>' + res.message + extra + '</span>';
      })
      .catch(function (err) {
        badge.className = 'st-test-badge is-err';
        badge.innerHTML = '<i class="fas fa-times-circle"></i> <span>' + err.message + '</span>';
      })
      .finally(function () {
        btn.disabled = false;
      });
  }

  // Events
  stepBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = Number(btn.getAttribute('data-step'));
      if (target > currentStep && !validateStep(currentStep)) return;
      goToStep(target);
    });
  });

  elBtnPrev.addEventListener('click', function () {
    goToStep(currentStep - 1);
  });

  elBtnNext.addEventListener('click', function () {
    if (!validateStep(currentStep)) return;
    goToStep(currentStep + 1);
  });

  document.getElementById('st-btn-test-prod').addEventListener('click', function () {
    runDbTest('prod');
  });

  document.getElementById('st-btn-test-sim').addEventListener('click', function () {
    runDbTest('simulasi');
  });

  document.getElementById('st-theme-toggle').addEventListener('click', function () {
    var cur = document.documentElement.getAttribute('data-orb-theme');
    var next = cur === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-orb-theme', next);
    try { localStorage.setItem('orb_theme', next); } catch (e) {}
  });

  elForm.addEventListener('submit', function (e) {
    e.preventDefault();
    hideAlert();
    if (!validateStep(1)) { goToStep(1); return; }
    if (!validateStep(3)) { goToStep(3); return; }

    var includeMyIpEl = document.getElementById('include_my_ip');
    var payload = {
      action: 'save',
      prod_host: val('prod_host'),
      prod_port: val('prod_port') || '5432',
      prod_name: val('prod_name'),
      prod_user: val('prod_user'),
      prod_pass: rawVal('prod_pass'),
      sim_host: val('sim_host'),
      sim_port: val('sim_port') || '5432',
      sim_name: val('sim_name'),
      sim_user: val('sim_user'),
      sim_pass: rawVal('sim_pass'),
      edp_wa_number: val('edp_wa_number'),
      cms_login_url: val('cms_login_url'),
      cms_user: val('cms_user'),
      cms_pass: rawVal('cms_pass'),
      admin_user: val('admin_user'),
      admin_pass: rawVal('admin_pass'),
      include_my_ip: includeMyIpEl ? includeMyIpEl.checked : false,
      extra_ips: rawVal('extra_ips')
    };

    elBtnSubmit.disabled = true;
    var origHtml = elBtnSubmit.innerHTML;
    elBtnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Menyimpan &amp; menguji DB...</span>';

    postApi(payload)
      .then(function (res) {
        showAlert('success', res.message + ' Mengalihkan ke dashboard...');
        setTimeout(function () {
          window.location.href = res.redirect_url || 'index.php';
        }, 900);
      })
      .catch(function (err) {
        showAlert('error', err.message);
        elBtnSubmit.disabled = false;
        elBtnSubmit.innerHTML = origHtml;
      });
  });

  goToStep(1);
})();
