(() => {
  const basePath = (document.body?.dataset.basePath || '').replace(/\/$/, '');

  // Dark / Light mode toggle
  const THEME_KEY = 'hesabam_theme';
  const themeButtons = document.querySelectorAll('.js-theme-toggle');
  const applyTheme = (theme, persist = false) => {
    const isDark = theme === 'dark';
    if (isDark) {
      document.documentElement.setAttribute('data-theme', 'dark');
    } else {
      document.documentElement.removeAttribute('data-theme');
    }
    const metaTheme = document.querySelector('meta[name="theme-color"]');
    if (metaTheme) {
      metaTheme.setAttribute('content', isDark ? '#0b1120' : '#0f766e');
    }
    themeButtons.forEach((btn) => {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      const label = isDark ? 'تغییر به حالت روز' : 'تغییر به حالت شب';
      btn.setAttribute('title', label);
      btn.setAttribute('aria-label', label);
      const txt = btn.querySelector('.theme-toggle-label');
      if (txt) txt.textContent = isDark ? 'روز' : 'شب';
    });
    if (persist) {
      try {
        localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
      } catch (_) {}
    }
  };

  let initialTheme = 'light';
  try {
    const saved = localStorage.getItem(THEME_KEY);
    if (saved === 'dark' || saved === 'light') {
      initialTheme = saved;
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
      initialTheme = 'dark';
    }
  } catch (_) {}
  applyTheme(initialTheme, false);

  themeButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next, true);
    });
  });

  // Register PWA Service Worker
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register(`${basePath}/sw.js`).catch(() => {});
  }

  // PWA install prompt button
  let deferredPrompt = null;
  const installBtn = document.getElementById('pwaInstallBtn');
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    if (installBtn) installBtn.classList.remove('hidden');
  });
  if (installBtn) {
    installBtn.addEventListener('click', async () => {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      await deferredPrompt.userChoice;
      deferredPrompt = null;
      installBtn.classList.add('hidden');
    });
  }

  // Generic toggle buttons
  document.querySelectorAll('[data-toggle-target]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.getAttribute('data-toggle-target'));
      if (target) target.classList.toggle('hidden');
    });
  });

  // Normalize Persian/Arabic digits to integer
  const parseAmount = (val) => {
    if (!val) return 0;
    const map = {
      '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
      '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
      '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
      '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9'
    };
    const normalized = String(val)
      .replace(/[۰-۹٠-٩]/g, (ch) => map[ch] || ch)
      .replace(/[,٬\s]/g, '');
    const n = parseInt(normalized, 10);
    return Number.isFinite(n) && n > 0 ? n : 0;
  };

  // Setup wizard: DB driver port auto-switch, mandatory connection test, and restore/fresh mode toggle
  const dbDriver = document.getElementById('db_driver');
  const dbPort = document.getElementById('db_port');
  const dbUser = document.getElementById('db_user');
  const testDbBtn = document.getElementById('testDbBtn');
  const testDbResult = document.getElementById('testDbResult');
  const setupForm = document.getElementById('setupForm');
  const setupSubmitBtn = document.getElementById('setupSubmitBtn');
  const setupVerifyHint = document.getElementById('setupVerifyHint');
  const dbExistingBox = document.getElementById('dbExistingBox');
  const dbExistingSummary = document.getElementById('dbExistingSummary');
  const adminSetupSection = document.getElementById('adminSetupSection');
  const modeChoiceRadios = document.querySelectorAll('input[name="install_mode"]');
  const adminRequiredIds = ['admin_name', 'admin_username', 'admin_password'];

  let dbHasExistingData = false;

  const syncInstallModeUI = () => {
    const selectedMode = dbHasExistingData
      ? (document.querySelector('input[name="install_mode"]:checked')?.value || 'restore')
      : 'fresh';
    const isRestore = dbHasExistingData && selectedMode === 'restore';

    if (adminSetupSection) {
      adminSetupSection.classList.toggle('hidden', isRestore);
    }
    adminRequiredIds.forEach((id) => {
      const inp = document.getElementById(id);
      if (inp) inp.required = !isRestore;
    });
    if (setupSubmitBtn) {
      if (isRestore) {
        setupSubmitBtn.textContent = 'بازگردانی اتصال دیتابیس و رفتن به صفحه ورود';
      } else if (dbHasExistingData) {
        setupSubmitBtn.textContent = 'حذف داده‌های قبلی، نصب مجدد و ورود';
      } else {
        setupSubmitBtn.textContent = 'نصب، ساخت جدول‌ها و ورود به حساب شخصی';
      }
    }
  };

  const resetDbVerification = () => {
    dbHasExistingData = false;
    if (setupSubmitBtn) setupSubmitBtn.disabled = true;
    if (setupVerifyHint) setupVerifyHint.classList.remove('hidden');
    if (dbExistingBox) dbExistingBox.classList.add('hidden');
    if (testDbResult) {
      testDbResult.textContent = '';
      testDbResult.className = 'muted';
    }
    syncInstallModeUI();
  };

  if (dbDriver && dbPort) {
    dbDriver.addEventListener('change', () => {
      if (dbDriver.value === 'pgsql') {
        if (dbPort.value === '3306' || dbPort.value === '') dbPort.value = '5432';
        if (dbUser && dbUser.value === 'root') dbUser.value = 'postgres';
      } else {
        if (dbPort.value === '5432' || dbPort.value === '') dbPort.value = '3306';
        if (dbUser && dbUser.value === 'postgres') dbUser.value = 'root';
      }
      resetDbVerification();
    });
  }

  ['db_host', 'db_port', 'db_name', 'db_user', 'db_pass'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', resetDbVerification);
  });

  modeChoiceRadios.forEach((r) => r.addEventListener('change', syncInstallModeUI));
  syncInstallModeUI();

  if (testDbBtn && setupForm && testDbResult) {
    testDbBtn.addEventListener('click', async () => {
      testDbResult.textContent = 'در حال بررسی اتصال...';
      testDbResult.className = 'muted';
      if (setupSubmitBtn) setupSubmitBtn.disabled = true;
      const fd = new FormData(setupForm);
      try {
        const res = await fetch(`${basePath}/setup/test`, { method: 'POST', body: fd });
        const data = await res.json();
        testDbResult.textContent = data.message || '';
        testDbResult.className = data.ok ? 'badge badge-success' : 'badge badge-danger';
        if (data.ok) {
          dbHasExistingData = Boolean(data.has_data);
          if (dbExistingBox) {
            dbExistingBox.classList.toggle('hidden', !dbHasExistingData);
          }
          if (dbHasExistingData && dbExistingSummary) {
            const usersText = typeof data.user_count === 'number' ? `${data.user_count.toLocaleString('fa-IR')} کاربر` : '';
            const tablesText = typeof data.table_count === 'number' ? `${data.table_count.toLocaleString('fa-IR')} جدول` : '';
            const details = [tablesText, usersText].filter(Boolean).join(' و ');
            dbExistingSummary.textContent = `نرم‌افزار قبلاً روی این دیتابیس نصب شده است (${details}). بازگردانی انجام شود یا نصب مجدد؟`;
            const restoreRadio = document.querySelector('input[name="install_mode"][value="restore"]');
            const freshRadio = document.querySelector('input[name="install_mode"][value="fresh"]');
            if (restoreRadio && freshRadio) {
              if (data.has_users) {
                restoreRadio.disabled = false;
                restoreRadio.checked = true;
              } else {
                restoreRadio.disabled = true;
                freshRadio.checked = true;
              }
            }
          }
          if (setupSubmitBtn) setupSubmitBtn.disabled = false;
          if (setupVerifyHint) setupVerifyHint.classList.add('hidden');
          syncInstallModeUI();
        } else {
          dbHasExistingData = false;
          if (dbExistingBox) dbExistingBox.classList.add('hidden');
          if (setupVerifyHint) setupVerifyHint.classList.remove('hidden');
          syncInstallModeUI();
        }
      } catch (err) {
        testDbResult.textContent = 'خطا در ارتباط با سرور';
        testDbResult.className = 'badge badge-danger';
        if (setupSubmitBtn) setupSubmitBtn.disabled = true;
      }
    });
  }

  // Expense form: payment mode toggles & live multi-payer sum check
  const modeRadios = document.querySelectorAll('input[name="payment_mode"]');
  const modeSingle = document.getElementById('modeSingleUser');
  const modeShared = document.getElementById('modeSharedFund');
  const modeMulti = document.getElementById('modeMulti');
  if (modeRadios.length > 0 && modeSingle && modeShared && modeMulti) {
    const syncMode = () => {
      const selected = document.querySelector('input[name="payment_mode"]:checked')?.value || 'single_user';
      modeSingle.classList.toggle('hidden', selected !== 'single_user');
      modeShared.classList.toggle('hidden', selected !== 'shared_fund');
      modeMulti.classList.toggle('hidden', selected !== 'multi');
    };
    modeRadios.forEach((r) => r.addEventListener('change', syncMode));
    syncMode();
  }

  const totalInput = document.getElementById('total_amount');
  const multiInputs = document.querySelectorAll('.multi-pay-input');
  const multiRemaining = document.getElementById('multiRemaining');
  if (totalInput && multiInputs.length > 0 && multiRemaining) {
    const updateRemaining = () => {
      const total = parseAmount(totalInput.value);
      let paid = 0;
      multiInputs.forEach((inp) => { paid += parseAmount(inp.value); });
      const diff = total - paid;
      multiRemaining.textContent = diff.toLocaleString('fa-IR');
      multiRemaining.style.color = diff === 0 ? 'var(--success)' : 'var(--danger)';
    };
    totalInput.addEventListener('input', updateRemaining);
    multiInputs.forEach((inp) => inp.addEventListener('input', updateRemaining));
    updateRemaining();
  }

  // Deposit form: target type toggle
  const targetRadios = document.querySelectorAll('input[name="target_type"]');
  const depositPersonBox = document.getElementById('depositPersonBox');
  if (targetRadios.length > 0 && depositPersonBox) {
    const syncTarget = () => {
      const val = document.querySelector('input[name="target_type"]:checked')?.value || 'shared_fund';
      depositPersonBox.classList.toggle('hidden', val !== 'person');
    };
    targetRadios.forEach((r) => r.addEventListener('change', syncTarget));
    syncTarget();
  }

  // Group type preset pills -> populate #group_type
  const groupTypeInput = document.getElementById('group_type');
  const presetPills = document.querySelectorAll('[data-group-type]');
  if (groupTypeInput && presetPills.length > 0) {
    const syncPills = () => {
      const current = groupTypeInput.value.trim();
      presetPills.forEach((btn) => {
        btn.classList.toggle('active', btn.getAttribute('data-group-type') === current);
      });
    };
    presetPills.forEach((btn) => {
      btn.addEventListener('click', () => {
        groupTypeInput.value = btn.getAttribute('data-group-type') || '';
        syncPills();
      });
    });
    groupTypeInput.addEventListener('input', syncPills);
    syncPills();
  }

  // Settings currency preset pills
  document.querySelectorAll('[data-currency-target]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-currency-target');
      const val = btn.getAttribute('data-currency-value') || '';
      const input = targetId ? document.getElementById(targetId) : null;
      if (input) {
        input.value = val;
        document.querySelectorAll(`[data-currency-target="${targetId}"]`).forEach((b) => {
          b.classList.toggle('active', b === btn);
        });
      }
    });
  });
})();
