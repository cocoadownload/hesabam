<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

$isForced = !empty($mustChangePassword);
$isSuperAdmin = ((int) ($user['is_super_admin'] ?? 0)) === 1;
?>
<section class="page-head">
    <div>
        <h1>پروفایل و امنیت</h1>
        <p class="muted">
            <?= Security::e($user['name']) ?> (<span dir="ltr"><?= Security::e($user['username']) ?></span>)
            <?php if ($isSuperAdmin): ?>
                • <span class="pill pill-type">مدیر سیستم</span>
            <?php endif; ?>
        </p>
    </div>
</section>

<?php if ($isSuperAdmin && !empty($newToken)): ?>
    <div class="card alert-box mb-md">
        <h3>توکن جدید API برای اپلیکیشن موبایل</h3>
        <p class="muted">این توکن فقط یک بار نمایش داده می‌شود. آن را کپی و ذخیره کنید:</p>
        <code class="token-box" dir="ltr"><?= Security::e($newToken) ?></code>
    </div>
<?php endif; ?>

<?php if ($isForced): ?>
    <div class="card cred-card mb-md">
        <h2>تغییر اجباری رمز عبور اولیه و تکمیل حساب</h2>
        <p class="muted">
            شما با رمز اولیه ۴ رقمی وارد شده‌اید. پیش از دسترسی به هزینه‌ها و گروه‌ها، لطفاً رمز عبور جدید خود را تنظیم کنید (در صورت تمایل می‌توانید نام کاربری خود را نیز به نام دلخواه تغییر دهید).
        </p>
        <form method="post" action="<?= Security::e(Response::url('/profile/first-login')) ?>" class="stack-md mt-sm">
            <?= Security::csrfField() ?>
            <div class="grid-3">
                <div class="field">
                    <label for="fl_name">نام و نام خانوادگی</label>
                    <input type="text" name="name" id="fl_name" value="<?= Security::e($user['name']) ?>" required>
                </div>
                <div class="field">
                    <label for="fl_username">نام کاربری</label>
                    <input type="text" name="username" id="fl_username" dir="ltr" pattern="[a-zA-Z0-9_.-]{3,60}" value="<?= Security::e($user['username']) ?>" required>
                    <small class="hint">حروف انگلیسی، عدد، نقطه، _ یا -</small>
                </div>
                <div class="field">
                    <label for="fl_email">ایمیل (اختیاری)</label>
                    <input type="email" name="email" id="fl_email" dir="ltr" value="<?= Security::e($user['email'] ?? '') ?>">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="fl_new_password">رمز عبور جدید (حداقل ۴ کاراکتر)</label>
                    <input type="password" name="new_password" id="fl_new_password" dir="ltr" autocomplete="new-password" minlength="4" required autofocus>
                </div>
                <div class="field">
                    <label for="fl_new_password_confirm">تکرار رمز عبور جدید</label>
                    <input type="password" name="new_password_confirm" id="fl_new_password_confirm" dir="ltr" autocomplete="new-password" minlength="4" required>
                </div>
            </div>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">ذخیره و ورود به برنامه</button>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="grid-2">
        <div class="card">
            <h2>ویرایش مشخصات و نام کاربری</h2>
            <form method="post" action="<?= Security::e(Response::url('/profile/account')) ?>" class="stack-md mt-sm">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label for="acc_name">نام و نام خانوادگی</label>
                    <input type="text" name="name" id="acc_name" value="<?= Security::e($user['name']) ?>" required>
                </div>
                <div class="field">
                    <label for="acc_username">نام کاربری</label>
                    <input type="text" name="username" id="acc_username" dir="ltr" pattern="[a-zA-Z0-9_.-]{3,60}" value="<?= Security::e($user['username']) ?>" required>
                    <small class="hint">حداقل ۳ کاراکتر انگلیسی، عدد، نقطه، آندرلاین یا خط تیره</small>
                </div>
                <div class="field">
                    <label for="acc_email">ایمیل (اختیاری)</label>
                    <input type="email" name="email" id="acc_email" dir="ltr" value="<?= Security::e($user['email'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-primary">ذخیره مشخصات</button>
            </form>
        </div>

        <div class="card">
            <h2>تغییر رمز عبور</h2>
            <form method="post" action="<?= Security::e(Response::url('/profile/password')) ?>" class="stack-md mt-sm">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label for="current_password">رمز عبور فعلی</label>
                    <input type="password" name="current_password" id="current_password" dir="ltr" autocomplete="current-password" required>
                </div>
                <div class="field">
                    <label for="new_password">رمز عبور جدید (حداقل ۴ کاراکتر)</label>
                    <input type="password" name="new_password" id="new_password" dir="ltr" autocomplete="new-password" minlength="4" required>
                </div>
                <div class="field">
                    <label for="new_password_confirm">تکرار رمز عبور جدید</label>
                    <input type="password" name="new_password_confirm" id="new_password_confirm" dir="ltr" autocomplete="new-password" minlength="4" required>
                </div>
                <button type="submit" class="btn btn-outline">ذخیره رمز جدید</button>
            </form>
        </div>
    </div>

    <?php if ($isSuperAdmin): ?>
        <div class="card mt-sm" style="margin-top: 16px;">
            <h2>توکن API (برای اپ موبایل آینده)</h2>
            <p class="muted">این بخش فقط برای مدیر سیستم فعال است. اتصال با هدر <code>Authorization: Bearer ...</code> انجام می‌شود.</p>
            <form method="post" action="<?= Security::e(Response::url('/profile/tokens')) ?>" class="grid-2 mt-sm">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label for="device_name">نام دستگاه / کلاینت</label>
                    <input type="text" name="device_name" id="device_name" value="mobile-app" required>
                </div>
                <div class="field align-end">
                    <button type="submit" class="btn btn-outline">ساخت توکن جدید</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
<?php endif; ?>
