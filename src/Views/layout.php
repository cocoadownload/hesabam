<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

$pageTitle = isset($title) ? Security::e($title) . ' | حسابم' : 'حسابم';
$currentPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="حسابم">
    <title><?= $pageTitle ?></title>
    <link rel="manifest" href="<?= Security::e(Response::url('/manifest.webmanifest')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= Security::e(Response::url('/assets/icons/icon.svg')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= Security::e(Response::url('/assets/icons/favicon-32.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= Security::e(Response::url('/assets/icons/icon-180.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Security::e(Response::url('/assets/css/app.css')) ?>">
</head>
<body data-base-path="<?= Security::e(Response::basePath()) ?>">
<header class="topbar">
    <div class="container topbar-inner">
        <a href="<?= Security::e(Response::url('/')) ?>" class="brand">
            <img src="<?= Security::e(Response::url('/assets/icons/icon.svg')) ?>" alt="لوگوی حسابم" class="brand-logo">
            <span>حسابم</span>
        </a>
        <nav class="top-nav">
            <a href="<?= Security::e(Response::url('/')) ?>" class="<?= $currentPath === '/' || str_starts_with($currentPath, '/personal') ? 'active' : '' ?>">هزینه‌های من</a>
            <a href="<?= Security::e(Response::url('/groups')) ?>" class="<?= str_starts_with($currentPath, '/groups') || str_starts_with($currentPath, '/companies') ? 'active' : '' ?>">گروه‌ها و دُنگی</a>
            <a href="<?= Security::e(Response::url('/settings')) ?>" class="<?= str_starts_with($currentPath, '/settings') || str_starts_with($currentPath, '/admin') ? 'active' : '' ?>">تنظیمات</a>
            <a href="<?= Security::e(Response::url('/profile')) ?>" class="<?= str_starts_with($currentPath, '/profile') ? 'active' : '' ?>">پروفایل</a>
            <button type="button" id="pwaInstallBtn" class="btn btn-sm btn-ghost hidden">نصب اپ</button>
            <?php if (isset($user)): ?>
                <form method="post" action="<?= Security::e(Response::url('/logout')) ?>" class="inline-form">
                    <?= Security::csrfField() ?>
                    <button type="submit" class="btn btn-sm btn-outline">خروج (<?= Security::e($user['name']) ?>)</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main-content">
    <?php if (!empty($flashes)): ?>
        <div class="flash-stack">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= Security::e($flash['type']) ?>">
                    <?= Security::e($flash['message']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<nav class="bottom-nav" aria-label="ناوبری موبایل">
    <a href="<?= Security::e(Response::url('/')) ?>" class="<?= $currentPath === '/' || str_starts_with($currentPath, '/personal') ? 'active' : '' ?>">
        <span>🧾</span>
        <small>هزینه‌های من</small>
    </a>
    <a href="<?= Security::e(Response::url('/groups')) ?>" class="<?= str_starts_with($currentPath, '/groups') || str_starts_with($currentPath, '/companies') ? 'active' : '' ?>">
        <span>👥</span>
        <small>گروه‌ها و دُنگی</small>
    </a>
    <a href="<?= Security::e(Response::url('/settings')) ?>" class="<?= str_starts_with($currentPath, '/settings') || str_starts_with($currentPath, '/admin') ? 'active' : '' ?>">
        <span>⚙️</span>
        <small>تنظیمات</small>
    </a>
    <a href="<?= Security::e(Response::url('/profile')) ?>" class="<?= str_starts_with($currentPath, '/profile') ? 'active' : '' ?>">
        <span>👤</span>
        <small>پروفایل</small>
    </a>
</nav>

<script src="<?= Security::e(Response::url('/assets/js/app.js')) ?>"></script>
</body>
</html>
