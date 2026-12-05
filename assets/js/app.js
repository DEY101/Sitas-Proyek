// Interaksi SITAS Academic Pulse: drawer mobile, popover notifikasi, dialog keluar, pencarian tabel, & login tabs.
(function () {
  var drawer = document.getElementById('mobileDrawer');
  var backdrop = document.getElementById('drawerBackdrop');
  var btnMenu = document.getElementById('btnMenu');
  var btnCloseDrawer = document.getElementById('btnCloseDrawer');

  function setDrawer(open) {
    if (!drawer || !backdrop) return;
    drawer.classList.toggle('terbuka', open);
    backdrop.classList.toggle('terbuka', open);
  }

  if (btnMenu) btnMenu.addEventListener('click', function () { setDrawer(true); });
  if (btnCloseDrawer) btnCloseDrawer.addEventListener('click', function () { setDrawer(false); });
  if (backdrop) backdrop.addEventListener('click', function () { setDrawer(false); });

  // Dialog konfirmasi keluar
  var dialog = document.getElementById('dialogKeluar');
  var btnBatal = document.getElementById('btnBatalKeluar');
  document.querySelectorAll('[data-open-logout]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setDrawer(false);
      if (dialog) dialog.showModal();
    });
  });
  if (dialog && btnBatal) {
    btnBatal.addEventListener('click', function () { dialog.close(); });
  }

  // Popover notifikasi
  var btnNotif = document.getElementById('btnNotif');
  var notifPopover = document.getElementById('notifPopover');
  if (btnNotif && notifPopover) {
    btnNotif.addEventListener('click', function (e) {
      e.stopPropagation();
      if (userPopover) userPopover.classList.remove('terbuka');
      notifPopover.classList.toggle('terbuka');
    });
    document.addEventListener('click', function (e) {
      if (!notifPopover.contains(e.target) && !btnNotif.contains(e.target)) {
        notifPopover.classList.remove('terbuka');
      }
    });
  }

  // Popover menu profil pengguna
  var btnUserMenu = document.getElementById('btnUserMenu');
  var userPopover = document.getElementById('userPopover');
  if (btnUserMenu && userPopover) {
    btnUserMenu.addEventListener('click', function (e) {
      e.stopPropagation();
      if (notifPopover) notifPopover.classList.remove('terbuka');
      var open = userPopover.classList.toggle('terbuka');
      btnUserMenu.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!userPopover.contains(e.target) && !btnUserMenu.contains(e.target)) {
        userPopover.classList.remove('terbuka');
        btnUserMenu.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Auto-geser menu pill horizontal saat hover/fokus/klik/load (tanpa tombol panah)
  var pillTabs = document.getElementById('pillTabs');

  if (pillTabs) {
    function scrollTabIntoView(el, instant) {
      if (!el) return;
      var targetLeft = el.offsetLeft - (pillTabs.clientWidth - el.offsetWidth) / 2;
      var maxScroll = Math.max(0, pillTabs.scrollWidth - pillTabs.clientWidth);
      targetLeft = Math.max(0, Math.min(maxScroll, targetLeft));
      if (instant) {
        var prevBehavior = pillTabs.style.scrollBehavior;
        pillTabs.style.scrollBehavior = 'auto';
        pillTabs.scrollLeft = targetLeft;
        pillTabs.style.scrollBehavior = prevBehavior;
      } else {
        pillTabs.scrollTo({ left: targetLeft, behavior: 'smooth' });
      }
    }

    function ensureTabFullyVisible(el) {
      var leftEdge = pillTabs.scrollLeft;
      var rightEdge = leftEdge + pillTabs.clientWidth;
      var elLeft = el.offsetLeft;
      var elRight = elLeft + el.offsetWidth;
      var pad = 20;
      if (elLeft - pad < leftEdge || elRight + pad > rightEdge) {
        scrollTabIntoView(el, false);
      }
    }

    var activeTab = pillTabs.querySelector('.pill-tab.aktif');
    var savedScroll = null;
    try {
      savedScroll = sessionStorage.getItem('sitas-pill-scroll');
      sessionStorage.removeItem('sitas-pill-scroll');
    } catch (e) {}

    if (savedScroll !== null) {
      var prevBehavior = pillTabs.style.scrollBehavior;
      pillTabs.style.scrollBehavior = 'auto';
      pillTabs.scrollLeft = parseFloat(savedScroll) || 0;
      pillTabs.style.scrollBehavior = prevBehavior;
      requestAnimationFrame(function () {
        if (activeTab) scrollTabIntoView(activeTab, false);
      });
    } else if (activeTab) {
      scrollTabIntoView(activeTab, true);
    }

    pillTabs.querySelectorAll('.pill-tab').forEach(function (tab) {
      tab.addEventListener('mouseenter', function () {
        ensureTabFullyVisible(tab);
      });
      tab.addEventListener('focus', function () {
        ensureTabFullyVisible(tab);
      });
      tab.addEventListener('click', function () {
        ensureTabFullyVisible(tab);
        try {
          sessionStorage.setItem('sitas-pill-scroll', String(pillTabs.scrollLeft));
        } catch (e) {}
      });
    });

    pillTabs.addEventListener('wheel', function (e) {
      if (pillTabs.scrollWidth > pillTabs.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        e.preventDefault();
        pillTabs.scrollLeft += e.deltaY;
      }
    }, { passive: false });
  }

  // Pencarian cepat pada tabel di halaman aktif (topbar, logbook, & inline table search)
  function filterTables(query, targetSelector) {
    var q = (query || '').trim().toLowerCase();
    var tables = targetSelector
      ? document.querySelectorAll(targetSelector)
      : document.querySelectorAll('table.tabel');
    tables.forEach(function (tbl) {
      tbl.querySelectorAll('tbody tr').forEach(function (row) {
        if (!q) {
          row.style.display = '';
        } else {
          row.style.display = row.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
        }
      });
    });
  }

  var globalSearch = document.getElementById('globalSearch');
  if (globalSearch) {
    globalSearch.addEventListener('input', function () {
      filterTables(globalSearch.value);
    });
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        globalSearch.focus();
      }
    });
  }

  var logbookSearch = document.getElementById('logbookSearch');
  if (logbookSearch) {
    logbookSearch.addEventListener('input', function () {
      filterTables(logbookSearch.value);
    });
  }

  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    input.addEventListener('input', function () {
      filterTables(input.value, input.getAttribute('data-table-search') || null);
    });
  });

  // Pengelola tema terang & gelap (FR-33)
  var mqDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function currentTheme() {
    var attr = document.documentElement.getAttribute('data-theme');
    if (attr === 'dark' || attr === 'light') return attr;
    return mqDark && mqDark.matches ? 'dark' : 'light';
  }

  function syncThemeButtons() {
    var isDark = currentTheme() === 'dark';
    document.querySelectorAll('[data-toggle-theme]').forEach(function (btn) {
      var icon = btn.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = isDark ? 'light_mode' : 'dark_mode';
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      var label = isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
      var text = btn.querySelector('[data-theme-label]');
      if (text) text.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
    });
  }

  document.querySelectorAll('[data-toggle-theme]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try { localStorage.setItem('sitas-theme', next); } catch (e) {}
      syncThemeButtons();
    });
  });

  if (mqDark && mqDark.addEventListener) {
    mqDark.addEventListener('change', syncThemeButtons);
  }
  syncThemeButtons();

  // Tab peran cepat di halaman login
  var roleTabs = document.querySelectorAll('.role-tab');
  var emailInput = document.getElementById('email');
  if (roleTabs.length && emailInput) {
    roleTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        roleTabs.forEach(function (t) {
          t.classList.remove('aktif');
          t.setAttribute('aria-selected', 'false');
        });
        tab.classList.add('aktif');
        tab.setAttribute('aria-selected', 'true');
        if (tab.dataset.email) {
          emailInput.value = tab.dataset.email;
        }
      });
    });
  }

  // Toggle tampil/sembunyikan kata sandi (login & pengaturan)
  var togglePw = document.getElementById('togglePw');
  var pwInput = document.getElementById('password');
  if (togglePw && pwInput) {
    togglePw.addEventListener('click', function () {
      var isHidden = pwInput.type === 'password';
      pwInput.type = isHidden ? 'text' : 'password';
      var icon = togglePw.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = isHidden ? 'visibility_off' : 'visibility';
    });
  }

  document.querySelectorAll('[data-toggle-input]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-toggle-input');
      var inp = targetId ? document.getElementById(targetId) : null;
      if (!inp) return;
      var isHidden = inp.type === 'password';
      inp.type = isHidden ? 'text' : 'password';
      var icon = btn.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = isHidden ? 'visibility_off' : 'visibility';
    });
  });
})();
