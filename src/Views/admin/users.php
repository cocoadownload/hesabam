<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;
?>
<section class="page-head">
    <div>
        <h1>مدیریت کاربران سیستم</h1>
        <p class="muted">ساخت، ویرایش، صدور رمز اولیه ۴ رقمی و تعیین نحوه ثبت‌نام کاربران (<?= Jalali::toPersianDigits(count($users)) ?> کاربر)</p>
    </div>
    <div class="row-actions">
        <a href="<?= Security::e(Response::url('/settings')) ?>" class="btn btn-outline">تنظیمات سامانه</a>
        <a href="<?= Security::e(Response::url('/')) ?>" class="btn btn-ghost">بازگشت به خانه</a>
    </div>
</section>

<?php require __DIR__ . '/_users_panel.php'; ?>
