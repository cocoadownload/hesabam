<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

$regMode = $registrationMode ?? 'open';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <title>ثبت‌نام | حسابم</title>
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
<div class="auth-wrap">
    <div class="card auth-card">
        <button type="button" class="theme-toggle-btn auth-theme-toggle js-theme-toggle" aria-label="تغییر به حالت شب" aria-pressed="false" title="تغییر به حالت شب">
            <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
        </button>
        <div class="auth-header">
            <img src="<?= Security::e(Response::url('/assets/icons/icon.svg')) ?>" alt="لوگوی حسابم" class="brand-logo lg">
            <h1>ثبت‌نام در حسابم</h1>
            <p class="muted">ساخت حساب شخصی برای مدیریت مخارج روزمره و عضویت در گروه‌ها</p>
        </div>

        <?php if (!empty($flashes)): ?>
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= Security::e($flash['type']) ?>"><?= Security::e($flash['message']) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($regMode === 'disabled'): ?>
            <div class="alert alert-error">
                ثبت‌نام کاربران جدید در حال حاضر توسط مدیر سیستم غیرفعال شده است. برای دریافت حساب کاربری با مدیر تماس بگیرید.
            </div>
            <a href="<?= Security::e(Response::url('/login')) ?>" class="btn btn-primary btn-block">بازگشت به صفحه ورود</a>
        <?php else: ?>
            <?php if ($regMode === 'invite_only'): ?>
                <div class="alert alert-warning">
                    ثبت‌نام محدود است: فقط افرادی که ایمیل یا نام کاربری آن‌ها از قبل توسط مدیر سیستم اضافه شده باشد می‌توانند ثبت‌نام کنند.
                </div>
            <?php endif; ?>

            <form method="post" action="<?= Security::e(Response::url('/register')) ?>" class="stack-md">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label for="name">نام و نام خانوادگی</label>
                    <input type="text" name="name" id="name" required autofocus placeholder="مثلاً: علی رضایی">
                </div>
                <div class="field">
                    <label for="username">نام کاربری</label>
                    <input type="text" name="username" id="username" dir="ltr" autocomplete="username" pattern="[a-zA-Z0-9_.-]{3,60}" required placeholder="ali_rezaei">
                    <small class="hint">حداقل ۳ کاراکتر انگلیسی، عدد، نقطه، آندرلاین یا خط تیره</small>
                </div>
                <div class="field">
                    <label for="email">ایمیل <?= $regMode === 'invite_only' ? '(در صورت تایید با ایمیل، دقیقاً ایمیل تاییدشده را وارد کنید)' : '(اختیاری)' ?></label>
                    <input type="email" name="email" id="email" dir="ltr" autocomplete="email" placeholder="name@example.com">
                </div>
                <div class="field">
                    <label for="password">رمز عبور (حداقل ۴ کاراکتر)</label>
                    <input type="password" name="password" id="password" dir="ltr" autocomplete="new-password" minlength="4" required>
                </div>
                <div class="field">
                    <label for="password_confirm">تکرار رمز عبور</label>
                    <input type="password" name="password_confirm" id="password_confirm" dir="ltr" autocomplete="new-password" minlength="4" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">ایجاد حساب کاربری</button>
            </form>

            <div class="auth-footer">
                <span class="muted small">قبلاً حساب دارید؟</span>
                <a href="<?= Security::e(Response::url('/login')) ?>" class="small">وارد شوید</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= Security::e(Response::url('/assets/js/app.js')) ?>"></script>
</body>
</html>
