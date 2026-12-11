<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <title>عدم ارتباط با دیتابیس | حسابم</title>
    <link rel="icon" type="image/svg+xml" href="<?= Security::e(Response::url('/assets/icons/icon.svg')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= Security::e(Response::url('/assets/icons/favicon-32.png')) ?>">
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
            <h1>عدم ارتباط با دیتابیس</h1>
            <p class="muted">امکان برقراری ارتباط با پایگاه داده یا خواندن جدول‌های برنامه وجود ندارد.</p>
        </div>

        <?php if (!empty($flashes)): ?>
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= Security::e($flash['type']) ?>"><?= Security::e($flash['message']) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="alert alert-error">
            ارتباط با دیتابیس برقرار نشد. در صورت تغییر تنظیمات دیتابیس یا پاک‌شدن دیتابیس قبلی، می‌توانید از گزینه «راه‌اندازی مجدد» استفاده کنید.
        </div>

        <?php if (!empty($showDebug)): ?>
            <div class="card mb-md" style="background: var(--surface-soft); padding: 12px;">
                <?php if (!empty($dbError)): ?>
                    <p class="small"><strong>جزئیات خطا:</strong> <code dir="ltr"><?= Security::e($dbError) ?></code></p>
                <?php endif; ?>
                <?php if (!empty($hasLocalConfig)): ?>
                    <p class="small muted">فایل <code>storage/config.php</code> روی دیسک وجود دارد.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="stack-sm">
            <a href="<?= Security::e(Response::url('/')) ?>" class="btn btn-outline btn-block">تلاش مجدد برای اتصال</a>
            <form method="post" action="<?= Security::e(Response::url('/setup/reset')) ?>">
                <?= Security::csrfField() ?>
                <button type="submit" class="btn btn-primary btn-block">راه‌اندازی مجدد</button>
            </form>
        </div>
    </div>
</div>
<script src="<?= Security::e(Response::url('/assets/js/app.js')) ?>"></script>
</body>
</html>
