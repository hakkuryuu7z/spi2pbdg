(function () {
  'use strict';

  var API_URL = 'whitelist/api_whitelist.php';
  var state = {
    entries: [],
    currentIp: '',
    updatedAt: '',
    filter: 'all',
    search: ''
  };

  var elTbody = document.getElementById('wl-tbody');
  var elSearch = document.getElementById('wl-search');
  var elFilterGroup = document.getElementById('wl-filter-group');
  var elResultCount = document.getElementById('wl-result-count');
  var elLastUpdated = document.getElementById('wl-last-updated');
  var elCurrentIp = document.getElementById('wl-current-ip');

  var elKpiTotal = document.getElementById('kpi-total');
  var elKpiActive = document.getElementById('kpi-active');
  var elKpiEdp = document.getElementById('kpi-edp');
  var elKpiInactive = document.getElementById('kpi-inactive');

  var elForm = document.getElementById('wlForm');
  var elModalTitle = document.getElementById('wlModalTitle');
  var elFormMode = document.getElementById('wl-form-mode');
  var elFormOrigIp = document.getElementById('wl-form-original-ip');
  var elInputIp = document.getElementById('wl-input-ip');
  var elInputLabel = document.getElementById('wl-input-label');
  var elInputActive = document.getElementById('wl-input-active');
  var elInputEdp = document.getElementById('wl-input-edp');
  var elSelfWarning = document.getElementById('wl-self-warning');

  function escHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatDateTime(iso) {
    if (!iso) return '-';
    var d = new Date(iso);
    if (isNaN(d.getTime())) return iso;
    var pad = function (n) { return n < 10 ? '0' + n : String(n); };
    return (
      pad(d.getDate()) + '/' +
      pad(d.getMonth() + 1) + '/' +
      d.getFullYear() + ' ' +
      pad(d.getHours()) + ':' +
      pad(d.getMinutes())
    );
  }

  function notify(icon, title, text) {
    if (window.Swal) {
      window.Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: title,
        text: text || '',
        showConfirmButton: false,
        timer: 2600,
        timerProgressBar: true
      });
    } else {
      alert(title + (text ? ': ' + text : ''));
    }
  }

  function apiRequest(payload) {
    var isGet = !payload;
    var url = isGet ? API_URL + '?action=list&_t=' + Date.now() : API_URL;
    var opts = isGet
      ? { method: 'GET', credentials: 'same-origin' }
      : {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        };

    return fetch(url, opts).then(function (res) {
      return res.json().then(function (json) {
        if (!res.ok || !json.success) {
          throw new Error((json && json.message) || 'Terjadi kesalahan server.');
        }
        return json;
      });
    });
  }

  function applyState(data) {
    state.entries = Array.isArray(data.entries) ? data.entries : [];
    state.currentIp = data.current_ip || state.currentIp;
    state.updatedAt = data.updated_at || '';

    if (elCurrentIp && state.currentIp) {
      elCurrentIp.textContent = state.currentIp;
    }

    var btnAddSelf = document.getElementById('wl-btn-add-self');
    if (btnAddSelf && state.currentIp) {
      var selfExists = state.entries.some(function (e) { return e.ip === state.currentIp; });
      btnAddSelf.classList.toggle('d-none', selfExists);
    }

    var s = data.summary || { total: 0, active: 0, edp: 0, inactive: 0 };
    if (elKpiTotal) elKpiTotal.textContent = s.total;
    if (elKpiActive) elKpiActive.textContent = s.active;
    if (elKpiEdp) elKpiEdp.textContent = s.edp;
    if (elKpiInactive) elKpiInactive.textContent = s.inactive;
    if (elLastUpdated) {
      elLastUpdated.textContent = 'Sinkronisasi terakhir: ' + formatDateTime(state.updatedAt);
    }

    renderTable();
  }

  function getFilteredEntries() {
    var q = state.search.trim().toLowerCase();
    return state.entries.filter(function (item) {
      if (state.filter === 'active' && !item.active) return false;
      if (state.filter === 'edp' && !(item.active && item.edp)) return false;
      if (state.filter === 'inactive' && item.active) return false;
      if (q !== '') {
        var hay = (item.ip + ' ' + (item.label || '')).toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });
  }

  function renderTable() {
    var rows = getFilteredEntries();
    if (elResultCount) {
      elResultCount.textContent = 'Menampilkan ' + rows.length + ' dari ' + state.entries.length + ' entri';
    }

    if (rows.length === 0) {
      elTbody.innerHTML =
        '<tr><td colspan="7" class="wl-empty-cell">Tidak ada alamat IP yang cocok dengan filter saat ini.</td></tr>';
      return;
    }

    var html = rows.map(function (item, idx) {
      var isSelf = item.ip === state.currentIp;
      var rowClass = [];
      if (isSelf) rowClass.push('is-self');
      if (!item.active) rowClass.push('is-inactive');

      var selfBadge = isSelf ? '<span class="wl-badge-self">IP Anda</span>' : '';
      var activeDisabled = isSelf ? 'disabled title="Tidak dapat menonaktifkan IP Anda sendiri"' : '';
      var edpDisabled = isSelf ? 'disabled title="Tidak dapat mencabut akses EDP IP Anda sendiri"' : '';
      var delDisabled = isSelf ? 'disabled title="Tidak dapat menghapus IP Anda sendiri"' : 'title="Hapus IP"';

      return (
        '<tr class="' + rowClass.join(' ') + '" data-ip="' + escHtml(item.ip) + '">' +
          '<td>' + (idx + 1) + '</td>' +
          '<td><div class="wl-ip-cell"><span>' + escHtml(item.ip) + '</span>' + selfBadge + '</div></td>' +
          '<td><span class="wl-label-text">' + escHtml(item.label || '-') + '</span></td>' +
          '<td class="text-center">' +
            '<label class="wl-switch">' +
              '<input type="checkbox" class="wl-toggle-active" ' + (item.active ? 'checked' : '') + ' ' + activeDisabled + '>' +
              '<span class="wl-slider"></span>' +
            '</label>' +
          '</td>' +
          '<td class="text-center">' +
            '<label class="wl-switch">' +
              '<input type="checkbox" class="wl-toggle-edp" ' + (item.edp && item.active ? 'checked' : '') + ' ' + edpDisabled + '>' +
              '<span class="wl-slider wl-slider-edp"></span>' +
            '</label>' +
          '</td>' +
          '<td><span class="wl-time-text">' + escHtml(formatDateTime(item.updated_at)) + '</span></td>' +
          '<td class="text-right">' +
            '<div class="wl-actions">' +
              '<button type="button" class="wl-icon-btn wl-btn-edit" title="Edit IP / Keterangan"><i class="fas fa-pen"></i></button>' +
              '<button type="button" class="wl-icon-btn wl-btn-del" ' + delDisabled + '><i class="fas fa-trash-alt"></i></button>' +
            '</div>' +
          '</td>' +
        '</tr>'
      );
    }).join('');

    elTbody.innerHTML = html;
  }

  function loadList() {
    return apiRequest(null)
      .then(applyState)
      .catch(function (err) {
        elTbody.innerHTML =
          '<tr><td colspan="7" class="wl-empty-cell text-danger">' + escHtml(err.message) + '</td></tr>';
        notify('error', 'Gagal memuat whitelist', err.message);
      });
  }

  function openAddModal() {
    elFormMode.value = 'add';
    elFormOrigIp.value = '';
    elModalTitle.textContent = 'Tambah IP Whitelist';
    elInputIp.value = '';
    elInputIp.readOnly = false;
    elInputLabel.value = '';
    elInputActive.checked = true;
    elInputActive.disabled = false;
    elInputEdp.checked = false;
    elInputEdp.disabled = false;
    elSelfWarning.classList.add('d-none');
    if (window.jQuery) window.jQuery('#wlModal').modal('show');
  }

  function openEditModal(ip) {
    var entry = state.entries.find(function (e) { return e.ip === ip; });
    if (!entry) return;
    var isSelf = entry.ip === state.currentIp;

    elFormMode.value = 'update';
    elFormOrigIp.value = entry.ip;
    elModalTitle.textContent = 'Edit IP Whitelist';
    elInputIp.value = entry.ip;
    elInputIp.readOnly = isSelf;
    elInputLabel.value = entry.label || '';
    elInputActive.checked = !!entry.active;
    elInputActive.disabled = isSelf;
    elInputEdp.checked = !!(entry.active && entry.edp);
    elInputEdp.disabled = isSelf;
    elSelfWarning.classList.toggle('d-none', !isSelf);
    if (window.jQuery) window.jQuery('#wlModal').modal('show');
  }

  function setFilter(nextFilter) {
    state.filter = nextFilter;
    var btns = elFilterGroup.querySelectorAll('.wl-filter-btn');
    btns.forEach(function (b) {
      b.classList.toggle('is-active', b.getAttribute('data-filter') === nextFilter);
    });
    renderTable();
  }

  // Event Bindings
  elSearch.addEventListener('input', function () {
    state.search = elSearch.value;
    renderTable();
  });

  elFilterGroup.addEventListener('click', function (e) {
    var btn = e.target.closest('.wl-filter-btn');
    if (!btn) return;
    setFilter(btn.getAttribute('data-filter'));
  });

  document.querySelectorAll('.wl-kpi-card').forEach(function (card) {
    card.addEventListener('click', function () {
      var filter = card.getAttribute('data-filter');
      if (filter) setFilter(filter);
    });
  });

  document.getElementById('wl-btn-refresh').addEventListener('click', function () {
    loadList().then(function () {
      notify('success', 'Daftar whitelist diperbarui');
    });
  });

  document.getElementById('wl-btn-add').addEventListener('click', openAddModal);

  var btnAddSelfEl = document.getElementById('wl-btn-add-self');
  if (btnAddSelfEl) {
    btnAddSelfEl.addEventListener('click', function () {
      openAddModal();
      if (state.currentIp) {
        elInputIp.value = state.currentIp;
        elInputLabel.value = 'Perangkat EDP';
        elInputActive.checked = true;
        elInputEdp.checked = true;
      }
    });
  }

  elInputEdp.addEventListener('change', function () {
    if (elInputEdp.checked && !elInputActive.checked) {
      elInputActive.checked = true;
    }
  });

  elInputActive.addEventListener('change', function () {
    if (!elInputActive.checked) {
      elInputEdp.checked = false;
    }
  });

  elForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var mode = elFormMode.value;
    var payload = {
      action: mode,
      ip: elInputIp.value.trim(),
      label: elInputLabel.value.trim(),
      active: elInputActive.checked,
      edp: elInputEdp.checked
    };
    if (mode === 'update') {
      payload.original_ip = elFormOrigIp.value;
    }

    var saveBtn = document.getElementById('wl-btn-save');
    saveBtn.disabled = true;

    apiRequest(payload)
      .then(function (res) {
        applyState(res);
        if (window.jQuery) window.jQuery('#wlModal').modal('hide');
        notify('success', res.message || 'Berhasil disimpan');
      })
      .catch(function (err) {
        notify('error', 'Gagal menyimpan', err.message);
      })
      .finally(function () {
        saveBtn.disabled = false;
      });
  });

  elTbody.addEventListener('change', function (e) {
    var tr = e.target.closest('tr[data-ip]');
    if (!tr) return;
    var ip = tr.getAttribute('data-ip');

    if (e.target.classList.contains('wl-toggle-active') || e.target.classList.contains('wl-toggle-edp')) {
      var field = e.target.classList.contains('wl-toggle-active') ? 'active' : 'edp';
      var value = e.target.checked;
      e.target.disabled = true;

      apiRequest({ action: 'toggle', ip: ip, field: field, value: value })
        .then(function (res) {
          applyState(res);
          notify('success', res.message || 'Status diperbarui');
        })
        .catch(function (err) {
          e.target.checked = !value;
          e.target.disabled = false;
          notify('error', 'Gagal mengubah status', err.message);
        });
    }
  });

  elTbody.addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-ip]');
    if (!tr) return;
    var ip = tr.getAttribute('data-ip');

    if (e.target.closest('.wl-btn-edit')) {
      openEditModal(ip);
      return;
    }

    var delBtn = e.target.closest('.wl-btn-del');
    if (delBtn && !delBtn.disabled) {
      var doDelete = function () {
        apiRequest({ action: 'delete', ip: ip })
          .then(function (res) {
            applyState(res);
            notify('success', res.message || 'IP dihapus');
          })
          .catch(function (err) {
            notify('error', 'Gagal menghapus', err.message);
          });
      };

      if (window.Swal) {
        window.Swal.fire({
          title: 'Hapus IP dari whitelist?',
          html: 'Alamat IP <code>' + escHtml(ip) + '</code> tidak akan bisa mengakses sistem lagi.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#EF4444',
          cancelButtonText: 'Batal',
          confirmButtonText: 'Ya, Hapus'
        }).then(function (result) {
          if (result.isConfirmed) doDelete();
        });
      } else if (confirm('Hapus IP ' + ip + ' dari whitelist?')) {
        doDelete();
      }
    }
  });

  loadList();
})();
