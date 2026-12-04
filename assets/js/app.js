<<<<<<< HEAD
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
      notifPopover.classList.toggle('terbuka');
    });
    document.addEventListener('click', function (e) {
      if (!notifPopover.contains(e.target) && !btnNotif.contains(e.target)) {
        notifPopover.classList.remove('terbuka');
      }
    });
  }

  // Auto-geser menu pill horizontal saat hover/fokus/klik/load
  var pillWrap = document.getElementById('pillNavWrap');
  var pillTabs = document.getElementById('pillTabs');
  var pillPrev = document.getElementById('pillScrollPrev');
  var pillNext = document.getElementById('pillScrollNext');

  if (pillWrap && pillTabs) {
    function updatePillOverflow() {
      var maxScroll = pillTabs.scrollWidth - pillTabs.clientWidth;
      pillWrap.classList.toggle('can-scroll-left', pillTabs.scrollLeft > 6);
      pillWrap.classList.toggle('can-scroll-right', maxScroll - pillTabs.scrollLeft > 6);
    }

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
      var pad = 28;
      if (elLeft - pad < leftEdge || elRight + pad > rightEdge) {
        scrollTabIntoView(el, false);
      }
    }

    // Pulihkan posisi scroll sebelumnya lalu geser halus ke tab aktif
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
        updatePillOverflow();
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

    if (pillPrev) {
      pillPrev.addEventListener('click', function () {
        pillTabs.scrollBy({ left: -220, behavior: 'smooth' });
      });
    }
    if (pillNext) {
      pillNext.addEventListener('click', function () {
        pillTabs.scrollBy({ left: 220, behavior: 'smooth' });
      });
    }

    pillTabs.addEventListener('wheel', function (e) {
      if (pillTabs.scrollWidth > pillTabs.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        e.preventDefault();
        pillTabs.scrollLeft += e.deltaY;
      }
    }, { passive: false });

    pillTabs.addEventListener('scroll', updatePillOverflow, { passive: true });
    window.addEventListener('resize', updatePillOverflow);
    updatePillOverflow();
  }

  // Pencarian cepat pada tabel di halaman aktif (topbar & logbook search)
  function filterTables(query) {
    var q = (query || '').trim().toLowerCase();
    document.querySelectorAll('table.tabel tbody tr').forEach(function (row) {
      if (!q) {
        row.style.display = '';
      } else {
        row.style.display = row.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      }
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

  // Toggle tampil/sembunyikan kata sandi di halaman login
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
=======
// Interaksi dasar: buka/tutup sidebar di ponsel dan dialog konfirmasi keluar.
(function () {
  var sidebar = document.getElementById('sidebar');
  var btnMenu = document.getElementById('btnMenu');
  if (btnMenu && sidebar) {
    btnMenu.addEventListener('click', function () {
      sidebar.classList.toggle('terbuka');
    });
  }

  var dialog = document.getElementById('dialogKeluar');
  var btnKeluar = document.getElementById('btnKeluar');
  var btnBatal = document.getElementById('btnBatalKeluar');
  if (dialog && btnKeluar) {
    btnKeluar.addEventListener('click', function () { dialog.showModal(); });
  }
  if (dialog && btnBatal) {
    btnBatal.addEventListener('click', function () { dialog.close(); });
  }
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
})();
