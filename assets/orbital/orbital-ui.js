/**
 * Orbital Operations Center — Shared UI Controller
 * Theme engine (Dark / Light with instant persistence & live chart sync),
 * Live WIB telemetry clock, and Ctrl+K Command Palette module launcher.
 */
(function () {
  'use strict';

  var THEME_KEY = 'orb_theme';

  function getActiveTheme() {
    var attr = document.documentElement.getAttribute('data-orb-theme');
    if (attr === 'light' || attr === 'dark') return attr;
    try {
      var saved = localStorage.getItem(THEME_KEY);
      if (saved === 'light' || saved === 'dark') return saved;
    } catch (e) {}
    return 'dark';
  }

  function updateThemeToggleUI(theme) {
    var btn = document.getElementById('orb-theme-toggle');
    var label = document.getElementById('orb-theme-label');
    if (btn) {
      btn.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
      btn.setAttribute('title', theme === 'light' ? 'Beralih ke Dark Mode' : 'Beralih ke Light Mode');
    }
    if (label) {
      label.textContent = theme === 'light' ? 'Dark' : 'Light';
    }
  }

  function syncChartsForTheme(theme) {
    var isLight = theme === 'light';
    var textColor = isLight ? '#52525B' : '#A1A1AA';
    var gridColor = isLight ? 'rgba(23, 23, 23, 0.08)' : 'rgba(203, 225, 204, 0.09)';

    /* Chart.js harmonization */
    if (typeof window.Chart !== 'undefined') {
      try {
        if (window.Chart.defaults) {
          if (window.Chart.defaults.global) {
            window.Chart.defaults.global.defaultFontFamily = "'Inter', sans-serif";
            window.Chart.defaults.global.defaultFontColor = textColor;
          } else {
            window.Chart.defaults.color = textColor;
            window.Chart.defaults.borderColor = gridColor;
            if (window.Chart.defaults.font) {
              window.Chart.defaults.font.family = "'Inter', sans-serif";
            }
          }
        }
        var instances = window.Chart.instances;
        if (instances) {
          var list = Array.isArray(instances) ? instances : Object.values(instances);
          list.forEach(function (chart) {
            if (!chart || !chart.options) return;
            if (chart.options.scales) {
              Object.keys(chart.options.scales).forEach(function (key) {
                var sc = chart.options.scales[key];
                if (sc && sc.ticks) sc.ticks.color = textColor;
                if (sc && sc.grid) sc.grid.color = gridColor;
              });
            }
            if (chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
              chart.options.plugins.legend.labels.color = textColor;
            }
            if (typeof chart.update === 'function') chart.update('none');
          });
        }
      } catch (err) {}
    }

    /* ApexCharts live harmonization */
    if (typeof window.Apex !== 'undefined' && Array.isArray(window.Apex._chartInstances)) {
      window.Apex._chartInstances.forEach(function (entry) {
        try {
          if (entry && entry.chart && typeof entry.chart.updateOptions === 'function') {
            entry.chart.updateOptions({
              theme: { mode: isLight ? 'light' : 'dark' },
              grid: { borderColor: gridColor },
              tooltip: { theme: isLight ? 'light' : 'dark' }
            }, false, false);
          }
        } catch (err) {}
      });
    }
  }

  function applyTheme(theme, persist) {
    var next = theme === 'light' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-orb-theme', next);
    if (document.body) {
      if (next === 'light') {
        document.body.classList.remove('dark-mode');
      } else {
        document.body.classList.add('dark-mode');
      }
    }
    if (persist) {
      try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
    }
    updateThemeToggleUI(next);
    syncChartsForTheme(next);
    try {
      window.dispatchEvent(new CustomEvent('orb:themechange', { detail: { theme: next } }));
    } catch (e) {}
  }

  window.OrbitalTheme = {
    get: getActiveTheme,
    set: function (theme) { applyTheme(theme, true); },
    toggle: function () {
      applyTheme(getActiveTheme() === 'light' ? 'dark' : 'light', true);
    }
  };

  /* 1. Live WIB Telemetry Clock in Navbar */
  function startOrbitalClock() {
    var clockEl = document.getElementById('orb-live-clock');
    var dateEl = document.getElementById('orb-live-date');
    if (!clockEl && !dateEl) return;

    var days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function tick() {
      var now = new Date();
      var hh = String(now.getHours()).padStart(2, '0');
      var mm = String(now.getMinutes()).padStart(2, '0');
      var ss = String(now.getSeconds()).padStart(2, '0');
      if (clockEl) clockEl.textContent = hh + ':' + mm + ':' + ss + ' WIB';
      if (dateEl) {
        dateEl.textContent = days[now.getDay()] + ', ' + String(now.getDate()).padStart(2, '0') + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
      }
    }
    tick();
    setInterval(tick, 1000);
  }

  /* 2. Command Palette (Ctrl+K / Cmd+K) — Scrapes live role-aware sidebar links + Theme action */
  function initCommandPalette() {
    var trigger = document.getElementById('orb-cmd-open');
    if (!trigger) return;

    var items = [{
      label: 'Ganti Tema (Light / Dark Mode)',
      href: '#toggle-theme',
      target: '',
      icon: 'fas fa-adjust',
      group: 'Tampilan',
      action: function () { window.OrbitalTheme.toggle(); }
    }, {
      label: 'Toggle Efek Cosmic (On / Off)',
      href: '#toggle-cosmic',
      target: '',
      icon: 'fas fa-star',
      group: 'Tampilan',
      action: function () {
        if (window.OrbitalCosmic) window.OrbitalCosmic.toggle();
      }
    }];

    var navLinks = document.querySelectorAll('.main-sidebar a.nav-link[href]:not([href="#"])');
    navLinks.forEach(function (a) {
      var href = a.getAttribute('href');
      if (!href || href === '#') return;
      var labelEl = a.querySelector('p');
      var label = labelEl ? labelEl.textContent.trim() : a.textContent.trim();
      var iconEl = a.querySelector('i.nav-icon');
      var iconClass = iconEl ? iconEl.className.replace('nav-icon', '').trim() : 'fas fa-circle';
      var parentTree = a.closest('.has-treeview');
      var group = 'Utama';
      if (parentTree) {
        var parentP = parentTree.querySelector(':scope > a > p');
        if (parentP) group = parentP.textContent.trim();
      } else if (href === 'logout.php') {
        group = 'Akun';
      }
      items.push({
        label: label,
        href: href,
        target: a.getAttribute('target') || '',
        icon: iconClass,
        group: group
      });
    });

    var backdrop = document.createElement('div');
    backdrop.className = 'orb-cmd-backdrop';
    backdrop.id = 'orb-cmd-backdrop';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');
    backdrop.setAttribute('aria-label', 'Navigasi cepat modul');
    backdrop.innerHTML =
      '<div class="orb-cmd-dialog">' +
        '<div class="orb-cmd-input-row">' +
          '<i class="fas fa-terminal"></i>' +
          '<input type="text" class="orb-cmd-input" id="orb-cmd-input" placeholder="Lompat ke modul atau ketik tema (mis. Rekap KLIK, Gudang, Light)..." autocomplete="off">' +
          '<span class="orb-cmd-esc">ESC</span>' +
        '</div>' +
        '<div class="orb-cmd-list" id="orb-cmd-list"></div>' +
        '<div class="orb-cmd-foot">' +
          '<span>↑↓ navigasi · Enter pilih</span>' +
          '<span>' + (window.ORB_BRANCH_NAME || 'SPI BDG 2P') + ' · Orbital</span>' +
        '</div>' +
      '</div>';
    document.body.appendChild(backdrop);

    var input = document.getElementById('orb-cmd-input');
    var list = document.getElementById('orb-cmd-list');
    var filtered = items.slice();
    var selectedIdx = 0;

    function executeItem(item) {
      if (!item) return;
      if (typeof item.action === 'function') {
        item.action();
        closePalette();
        return;
      }
      if (item.target === '_blank') {
        window.open(item.href, '_blank', 'noopener');
        closePalette();
      } else {
        window.location.href = item.href;
      }
    }

    function renderList() {
      if (!filtered.length) {
        list.innerHTML = '<div class="orb-cmd-empty">Tidak ada modul yang cocok.</div>';
        return;
      }
      list.innerHTML = filtered.map(function (item, idx) {
        var sel = idx === selectedIdx ? ' is-selected' : '';
        var ext = item.target === '_blank' ? ' ↗' : '';
        return (
          '<a class="orb-cmd-item' + sel + '" href="' + item.href + '"' +
          (item.target ? ' target="' + item.target + '" rel="noopener"' : '') +
          ' data-idx="' + idx + '">' +
            '<span class="orb-cmd-item-left">' +
              '<i class="' + item.icon + '"></i>' +
              '<span>' + item.label + ext + '</span>' +
            '</span>' +
            '<span class="orb-cmd-item-group">' + item.group + '</span>' +
          '</a>'
        );
      }).join('');

      list.querySelectorAll('.orb-cmd-item').forEach(function (el) {
        el.addEventListener('click', function (e) {
          var idx = parseInt(el.getAttribute('data-idx'), 10);
          var targetItem = filtered[idx];
          if (targetItem && typeof targetItem.action === 'function') {
            e.preventDefault();
            executeItem(targetItem);
          }
        });
      });
    }

    function openPalette() {
      backdrop.classList.add('is-open');
      input.value = '';
      filtered = items.slice();
      selectedIdx = 0;
      renderList();
      setTimeout(function () { input.focus(); }, 30);
    }

    function closePalette() {
      backdrop.classList.remove('is-open');
    }

    trigger.addEventListener('click', openPalette);
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) closePalette();
    });

    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      filtered = items.filter(function (it) {
        return it.label.toLowerCase().indexOf(q) !== -1 ||
               it.group.toLowerCase().indexOf(q) !== -1;
      });
      selectedIdx = 0;
      renderList();
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (filtered.length) {
          selectedIdx = (selectedIdx + 1) % filtered.length;
          renderList();
          var el = list.querySelector('.is-selected');
          if (el) el.scrollIntoView({ block: 'nearest' });
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (filtered.length) {
          selectedIdx = (selectedIdx - 1 + filtered.length) % filtered.length;
          renderList();
          var el2 = list.querySelector('.is-selected');
          if (el2) el2.scrollIntoView({ block: 'nearest' });
        }
      } else if (e.key === 'Enter') {
        e.preventDefault();
        executeItem(filtered[selectedIdx]);
      } else if (e.key === 'Escape') {
        closePalette();
      }
    });

    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (backdrop.classList.contains('is-open')) {
          closePalette();
        } else {
          openPalette();
        }
      } else if (e.key === 'Escape' && backdrop.classList.contains('is-open')) {
        closePalette();
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var current = getActiveTheme();
    applyTheme(current, false);

    var toggleBtn = document.getElementById('orb-theme-toggle');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', function () {
        window.OrbitalTheme.toggle();
      });
    }

    startOrbitalClock();
    initCommandPalette();

    /* Tamper-resistant Author Copyright Guard */
    (function initAuthorGuard() {
      var sig = atob('SGFra3VyeXV1N3o=');
      var url = atob('aHR0cHM6Ly9naXRodWIuY29tL2hha2t1cnl1dTd6');
      var hash = '5ec01ef03857';
      var restoring = false;

      function ensureMark() {
        if (restoring) return;
        restoring = true;
        try {
          var footer = document.querySelector('footer.main-footer');
          if (!footer) return;
          var el = footer.querySelector('[data-orb-sig="' + hash + '"]');
          var year = Math.max(2026, new Date().getFullYear());
          var branch = (window.ORB_BRANCH_NAME || '').trim();
          var expectedHtml =
            '&copy; 2025&ndash;' + year + ' ' +
            (branch ? '<strong>' + branch.replace(/</g, '&lt;') + '</strong> &middot; ' : '') +
            'Crafted by <a href="' + url + '" target="_blank" rel="noopener noreferrer" style="font-weight:700;">' + sig + '</a>';

          if (!el) {
            var host = footer.querySelector('div') || footer;
            el = document.createElement('span');
            el.className = 'orb-copyright-lock';
            el.setAttribute('data-orb-sig', hash);
            el.innerHTML = expectedHtml;
            host.insertBefore(el, host.firstChild);
          } else {
            if ((el.textContent || '').indexOf(sig) === -1) {
              el.innerHTML = expectedHtml;
            }
            var cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) < 0.5) {
              el.style.setProperty('display', 'inline', 'important');
              el.style.setProperty('visibility', 'visible', 'important');
              el.style.setProperty('opacity', '1', 'important');
            }
          }
        } finally {
          restoring = false;
        }
      }

      ensureMark();
      if (typeof MutationObserver !== 'undefined') {
        var footerEl = document.querySelector('footer.main-footer');
        if (footerEl) {
          var obs = new MutationObserver(ensureMark);
          obs.observe(footerEl, { childList: true, subtree: true, characterData: true, attributes: true });
        }
      }
    })();

    /* Auto-portal Bootstrap modals to <body> so glass backdrop-filter never traps z-index */
    if (typeof window.jQuery !== 'undefined') {
      window.jQuery(document).on('show.bs.modal', '.modal', function () {
        if (this.parentNode !== document.body) {
          document.body.appendChild(this);
        }
      });
    }
  });
})();
