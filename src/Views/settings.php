<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

$uCur = (string) ($user['default_currency'] ?? 'تومان');
$uCal = ($user['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
$uDig = ($user['number_digits'] ?? 'persian') === 'latin' ? 'latin' : 'persian';

$sMode = (string) ($systemSettings['registration_mode'] ?? 'open');
$sCur = (string) ($systemSettings['default_currency'] ?? 'تومان');
$sCal = ($systemSettings['default_calendar'] ?? 'jalali') === 'gregorian' ? 'gregorian' : 'jalali';
$sDig = ($systemSettings['number_digits'] ?? 'persian') === 'latin' ? 'latin' : 'persian';
$availableTabs = is_array($availableTabs ?? null) ? $availableTabs : ['general' => ['label' => '⚙️ تنظیمات کلی']];
$currentTab = (string) ($activeTab ?? 'general');
if (!array_key_exists($currentTab, $availableTabs)) {
    $currentTab = (string) array_key_first($availableTabs);
}
?>
<section class="page-head">
    <div>
        <h1>تنظیمات</h1>
        <p class="muted">تنظیمات کلی حساب شخصی شما<?= $isSuperAdmin ? '، تنظیمات سامانه و مدیریت کاربران' : ' (واحد پولی، تقویم و نمایش اعداد)' ?></p>
    </div>
    <div class="row-actions">
        <a href="<?= Security::e(Response::url('/profile')) ?>" class="btn btn-outline">پروفایل و رمز عبور</a>
    </div>
</section>

<?php if (count($availableTabs) > 1): ?>
    <div class="card tag-filter-bar mb-md" role="tablist" aria-label="بخش‌های تنظیمات">
        <?php foreach ($availableTabs as $tabKey => $tabMeta): ?>
            <a href="<?= Security::e(Response::url('/settings?tab=' . $tabKey)) ?>" class="preset-pill <?= $currentTab === $tabKey ? 'active' : '' ?>" role="tab" aria-selected="<?= $currentTab === $tabKey ? 'true' : 'false' ?>"><?= Security::e($tabMeta['label']) ?></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($isSuperAdmin && $currentTab === 'users'): ?>
    <?php require __DIR__ . '/admin/_users_panel.php'; ?>
<?php else: ?>
    <div class="<?= $isSuperAdmin ? 'grid-2' : '' ?>">
        <div class="card">
            <h2>تنظیمات کلی حساب شما</h2>
            <p class="muted small">این تنظیمات به‌صورت کلی برای تمام بخش‌های شخصی شما (مخارج روزمره، گزارش‌ها و پیش‌فرض ساخت گروه‌های جدید) اعمال می‌شود.</p>
            <form method="post" action="<?= Security::e(Response::url('/settings/user')) ?>" class="stack-md mt-sm">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label for="u_default_currency">واحد پولی پیش‌فرض</label>
                    <div class="radio-tabs mb-xs">
                        <?php foreach ($currencyPresets as $preset): ?>
                            <button type="button" class="preset-pill <?= $uCur === $preset ? 'active' : '' ?>" data-currency-target="u_default_currency" data-currency-value="<?= Security::e($preset) ?>"><?= Security::e($preset) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <input type="text" name="default_currency" id="u_default_currency" value="<?= Security::e($uCur) ?>" required placeholder="مثلاً: تومان، ریال، دلار، یورو...">
                </div>

                <div class="field">
                    <label for="u_default_calendar">تقویم پیش‌فرض</label>
                    <select name="default_calendar" id="u_default_calendar">
                        <option value="jalali" <?= $uCal === 'jalali' ? 'selected' : '' ?>>شمسی (جلالی)</option>
                        <option value="gregorian" <?= $uCal === 'gregorian' ? 'selected' : '' ?>>میلادی</option>
                    </select>
                </div>

                <div class="field">
                    <label for="u_number_digits">نمایش اعداد</label>
                    <select name="number_digits" id="u_number_digits">
                        <option value="persian" <?= $uDig === 'persian' ? 'selected' : '' ?>>اعداد فارسی (۱۲۳٬۴۵۶)</option>
                        <option value="latin" <?= $uDig === 'latin' ? 'selected' : '' ?>>اعداد انگلیسی (123,456)</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">ذخیره تنظیمات حساب من</button>
            </form>
        </div>

        <?php if ($isSuperAdmin): ?>
        <div class="card">
            <h2>تنظیمات کل سامانه (مدیر سیستم)</h2>
            <p class="muted small">تنظیمات ثبت‌نام کاربران جدید و مقادیر پیش‌فرض اولیه برای کاربرانی که تازه ثبت‌نام یا ساخته می‌شوند.</p>
            <form method="post" action="<?= Security::e(Response::url('/settings/system')) ?>" class="stack-md mt-sm">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label for="s_registration_mode">وضعیت ثبت‌نام کاربران جدید</label>
                    <select name="registration_mode" id="s_registration_mode">
                        <option value="open" <?= $sMode === 'open' ? 'selected' : '' ?>>آزاد برای همه</option>
                        <option value="invite_only" <?= $sMode === 'invite_only' ? 'selected' : '' ?>>فقط ایمیل یا نام کاربری تاییدشده توسط مدیر</option>
                        <option value="disabled" <?= $sMode === 'disabled' ? 'selected' : '' ?>>غیرفعال (فقط ایجاد کاربر توسط مدیر)</option>
                    </select>
                    <small class="hint">در حالت «فقط تاییدشده توسط مدیر»، ایمیل‌ها یا نام‌های کاربری مجاز را در تب <a href="<?= Security::e(Response::url('/settings?tab=users')) ?>">مدیریت کاربران</a> وارد کنید.</small>
                </div>

                <div class="field">
                    <label for="s_default_currency">واحد پولی پیش‌فرض سامانه</label>
                    <div class="radio-tabs mb-xs">
                        <?php foreach ($currencyPresets as $preset): ?>
                            <button type="button" class="preset-pill <?= $sCur === $preset ? 'active' : '' ?>" data-currency-target="s_default_currency" data-currency-value="<?= Security::e($preset) ?>"><?= Security::e($preset) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <input type="text" name="default_currency" id="s_default_currency" value="<?= Security::e($sCur) ?>" required>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="s_default_calendar">تقویم پیش‌فرض سامانه</label>
                        <select name="default_calendar" id="s_default_calendar">
                            <option value="jalali" <?= $sCal === 'jalali' ? 'selected' : '' ?>>شمسی (جلالی)</option>
                            <option value="gregorian" <?= $sCal === 'gregorian' ? 'selected' : '' ?>>میلادی</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="s_number_digits">نمایش اعداد پیش‌فرض</label>
                        <select name="number_digits" id="s_number_digits">
                            <option value="persian" <?= $sDig === 'persian' ? 'selected' : '' ?>>فارسی (۱۲۳)</option>
                            <option value="latin" <?= $sDig === 'latin' ? 'selected' : '' ?>>انگلیسی (123)</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-outline">ذخیره تنظیمات سامانه</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
