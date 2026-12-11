(() => {
  const basePath = (document.body?.dataset.basePath || '').replace(/\/$/, '');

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

  // Setup wizard: DB driver port auto-switch & connection test
  const dbDriver = document.getElementById('db_driver');
  const dbPort = document.getElementById('db_port');
  const dbUser = document.getElementById('db_user');
  if (dbDriver && dbPort) {
    dbDriver.addEventListener('change', () => {
      if (dbDriver.value === 'pgsql') {
        if (dbPort.value === '3306' || dbPort.value === '') dbPort.value = '5432';
        if (dbUser && dbUser.value === 'root') dbUser.value = 'postgres';
      } else {
        if (dbPort.value === '5432' || dbPort.value === '') dbPort.value = '3306';
        if (dbUser && dbUser.value === 'postgres') dbUser.value = 'root';
      }
    });
  }

  const testDbBtn = document.getElementById('testDbBtn');
  const testDbResult = document.getElementById('testDbResult');
  const setupForm = document.getElementById('setupForm');
  if (testDbBtn && setupForm && testDbResult) {
    testDbBtn.addEventListener('click', async () => {
      testDbResult.textContent = 'در حال بررسی اتصال...';
      testDbResult.className = 'muted';
      const fd = new FormData(setupForm);
      try {
        const res = await fetch(`${basePath}/setup/test`, { method: 'POST', body: fd });
        const data = await res.json();
        testDbResult.textContent = data.message || '';
        testDbResult.className = data.ok ? 'badge badge-success' : 'badge badge-danger';
      } catch (err) {
        testDbResult.textContent = 'خطا در ارتباط با سرور';
        testDbResult.className = 'badge badge-danger';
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
      multiRemaining.style.color = diff === 0 ? '#15803d' : '#b91c1c';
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
