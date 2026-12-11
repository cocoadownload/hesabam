<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f766e">
    <title>نصب و راه‌اندازی حسابم</title>
    <link rel="manifest" href="<?= Security::e(Response::url('/manifest.webmanifest')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= Security::e(Response::url('/assets/icons/icon.svg')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= Security::e(Response::url('/assets/icons/favicon-32.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= Security::e(Response::url('/assets/icons/icon-180.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Security::e(Response::url('/assets/css/app.css')) ?>">
    <script>(function(){try{var t=localStorage.getItem('hesabam_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches){t='dark';}if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');var m=document.querySelector('meta[name="theme-color"]');if(m)m.setAttribute('content','#0b1120');}}catch(e){}})();</script>
</head>
<body class="auth-body" data-base-path="<?= Security::e(Response::basePath()) ?>">
<div class="setup-wrap">
    <div class="card setup-card">
        <button type="button" class="theme-toggle-btn auth-theme-toggle js-theme-toggle" aria-label="تغییر به حالت شب" aria-pressed="false" title="تغییر به حالت شب">
            <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
        </button>
        <div class="auth-header">
            <img src="<?= Security::e(Response::url('/assets/icons/icon.svg')) ?>" alt="لوگوی حسابم" class="brand-logo lg">
            <h1>راه‌اندازی اولیه حسابم</h1>
            <p class="muted">نوع دیتابیس (MySQL یا PostgreSQL) را انتخاب کنید، اتصال را تست کنید و حساب کاربری خود را بسازید.</p>
        </div>

        <?php if (isset($storageWritable) && !$storageWritable): ?>
            <div class="alert alert-error">
                پوشه <code>storage/</code> برای وب‌سرور قابل نوشتن نیست. پیش از نصب، دسترسی نوشتن روی پوشه <code>storage</code> را فعال کنید (مثلاً <code>chown -R www-data:www-data storage</code> یا <code>chmod -R 775 storage</code>).
            </div>
        <?php endif; ?>

        <?php if (!empty($isReconfigure)): ?>
            <div class="alert alert-warning">
                حالت راه‌اندازی مجدد فعال است. ابتدا اتصال به دیتابیس را تست کنید؛ اگر دیتابیس دارای داده قبلی باشد می‌توانید فقط اتصال را بازگردانی کنید یا نصب جدید انجام دهید.
            </div>
        <?php endif; ?>

        <?php if (!empty($flashes)): ?>
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= Security::e($flash['type']) ?>"><?= Security::e($flash['message']) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <form method="post" action="<?= Security::e(Response::url('/setup')) ?>" id="setupForm" class="stack-md">
            <?= Security::csrfField() ?>

            <section class="fieldset">
                <h2>۱. تنظیمات دیتابیس</h2>
                <div class="grid-2">
                    <div class="field">
                        <label for="db_driver">نوع دیتابیس</label>
                        <select name="db_driver" id="db_driver">
                            <option value="pgsql" <?= $defaults['driver'] === 'pgsql' ? 'selected' : '' ?>>PostgreSQL</option>
                            <option value="mysql" <?= $defaults['driver'] === 'mysql' ? 'selected' : '' ?>>MySQL / MariaDB</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="db_host">آدرس سرور (Host)</label>
                        <input type="text" name="db_host" id="db_host" dir="ltr" value="<?= Security::e($defaults['host']) ?>" required>
                        <small class="hint">در cPanel معمولاً <code>localhost</code> و در Docker مقدار <code>host.docker.internal</code> است.</small>
                    </div>
                    <div class="field">
                        <label for="db_port">پورت</label>
                        <input type="text" name="db_port" id="db_port" dir="ltr" value="<?= Security::e($defaults['port']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="db_name">نام دیتابیس</label>
                        <input type="text" name="db_name" id="db_name" dir="ltr" value="<?= Security::e($defaults['name']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="db_user">نام کاربری دیتابیس</label>
                        <input type="text" name="db_user" id="db_user" dir="ltr" value="<?= Security::e($defaults['user']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="db_pass">رمز عبور دیتابیس</label>
                        <input type="password" name="db_pass" id="db_pass" dir="ltr" value="">
                    </div>
                </div>
                <div class="row-actions">
                    <button type="button" id="testDbBtn" class="btn btn-outline">تست اتصال به دیتابیس</button>
                    <span id="testDbResult" class="muted"></span>
                </div>

                <div id="dbExistingBox" class="alert alert-warning hidden mt-sm">
                    <p id="dbExistingSummary" class="mb-xs" style="margin-top:0"></p>
                    <div class="stack-sm mt-xs">
                        <label class="choice-card">
                            <input type="radio" name="install_mode" value="restore" checked>
                            <div>
                                <strong>بازگردانی (حفظ اطلاعات قبلی)</strong>
                                <div class="small muted">فقط اطلاعات ارتباط با دیتابیس جایگزین می‌شود و کاربران و حساب‌های قبلی دست‌نخورده باقی می‌مانند.</div>
                            </div>
                        </label>
                        <label class="choice-card">
                            <input type="radio" name="install_mode" value="fresh">
                            <div>
                                <strong>نصب مجدد (پاک کردن اطلاعات قبلی و ساخت جدید)</strong>
                                <div class="small muted">تمام جدول‌ها و داده‌های قبلی حسابم در این دیتابیس حذف شده و از نو ساخته می‌شوند.</div>
                            </div>
                        </label>
                    </div>
                </div>
            </section>

            <section class="fieldset" id="adminSetupSection">
                <h2>۲. حساب کاربری اصلی (مدیر)</h2>
                <div class="grid-2">
                    <div class="field">
                        <label for="admin_name">نام و نام خانوادگی</label>
                        <input type="text" name="admin_name" id="admin_name" value="مدیر سیستم" required>
                    </div>
                    <div class="field">
                        <label for="admin_username">نام کاربری</label>
                        <input type="text" name="admin_username" id="admin_username" dir="ltr" value="admin" pattern="[a-zA-Z0-9_.-]{3,60}" required>
                    </div>
                    <div class="field">
                        <label for="admin_email">ایمیل (اختیاری)</label>
                        <input type="email" name="admin_email" id="admin_email" dir="ltr">
                    </div>
                    <div class="field">
                        <label for="admin_password">رمز عبور (حداقل ۴ کاراکتر)</label>
                        <input type="password" name="admin_password" id="admin_password" dir="ltr" required minlength="4">
                    </div>
                </div>
            </section>

            <div class="stack-sm">
                <button type="submit" id="setupSubmitBtn" class="btn btn-primary btn-block" disabled>نصب، ساخت جدول‌ها و ورود به حساب شخصی</button>
                <p id="setupVerifyHint" class="hint" style="text-align:center;margin:0">ابتدا اتصال به دیتابیس را با دکمه «تست اتصال به دیتابیس» تایید کنید تا دکمه نصب فعال شود.</p>
            </div>
        </form>
    </div>
</div>
<script src="<?= Security::e(Response::url('/assets/js/app.js')) ?>"></script>
</body>
</html>
