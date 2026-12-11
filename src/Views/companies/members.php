<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

$cid = (int) $company['id'];
$gtype = (string) ($company['group_type'] ?? 'گروه');
?>
<section class="page-head">
    <div>
        <div class="breadcrumb"><a href="<?= Security::e(Response::url('/groups')) ?>">گروه‌ها و دُنگی</a> / <a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>"><?= Security::e($company['name']) ?></a> / اعضا و تنظیمات</div>
        <h1>مدیریت اعضا و تنظیمات <?= Security::e($company['name']) ?></h1>
    </div>
</section>

<?php if (!empty($createdCredentials)): ?>
    <div class="card cred-card mb-md">
        <h3>مشخصات ورود اعضای جدید (فقط همین یک بار نمایش داده می‌شود)</h3>
        <p class="muted small">هر عضو با نام کاربری و رمز اولیه زیر می‌تواند وارد حساب خود شده، گروه را ببیند و در اولین ورود رمز خود را تغییر دهد:</p>
        <div class="table-card mt-sm">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>نام کاربری</th>
                        <th>رمز اولیه</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($createdCredentials as $cred): ?>
                        <tr>
                            <td><strong><?= Security::e($cred['name']) ?></strong></td>
                            <td dir="ltr"><code><?= Security::e($cred['username']) ?></code></td>
                            <td dir="ltr"><span class="badge badge-warning pin-code"><?= Security::e($cred['pin']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h2>اعضای فعلی (<?= \Hesabam\Support\Jalali::toPersianDigits(count($members)) ?> نفر)</h2>
        <div class="table-card mt-sm">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>نام کاربری</th>
                        <th>نقش</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td>
                                <?= Security::e($m['name']) ?>
                                <?php if (((int) ($m['must_change_password'] ?? 0)) === 1): ?>
                                    <span class="badge badge-warning">رمز اولیه</span>
                                <?php endif; ?>
                            </td>
                            <td dir="ltr"><code><?= Security::e($m['username']) ?></code></td>
                            <td><span class="pill"><?= $m['role'] === 'admin' ? 'مدیر' : 'عضو' ?></span></td>
                            <td>
                                <?php if ((int) $m['id'] !== (int) $user['id']): ?>
                                    <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/members/{$m['id']}/remove")) ?>" onsubmit="return confirm('این عضو حذف شود؟');">
                                        <?= Security::csrfField() ?>
                                        <button type="submit" class="btn btn-xs btn-danger-ghost">حذف</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="stack-md">
        <div class="card">
            <h2>افزودن سریع نفرات (با رمز اولیه ۴ رقمی)</h2>
            <p class="muted small">اسم‌ها را با کاما یا در خط‌های جداگانه بنویسید. برای هر نفر یک نام کاربری و رمز ۴ رقمی تصادفی ساخته می‌شود تا بتوانند وارد حساب خود شوند و بعد از اولین ورود رمز را تغییر دهند.</p>
            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/members")) ?>" class="stack-sm mt-sm">
                <?= Security::csrfField() ?>
                <input type="hidden" name="mode" value="quick_batch">
                <div class="field">
                    <label for="quick_names">اسامی افراد</label>
                    <textarea name="quick_names" id="quick_names" rows="2" required placeholder="مثلاً: علی، رضا، سارا"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">افزودن سریع و ساخت رمز ۴ رقمی</button>
            </form>
        </div>

        <div class="card">
            <h2>ساخت کاربر جدید و افزودن به گروه</h2>
            <p class="muted small">اگر نام کاربری یا رمز را خالی بگذارید، به صورت خودکار نام کاربری و رمز ۴ رقمی تصادفی ساخته می‌شود.</p>
            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/members")) ?>" class="stack-sm mt-sm">
                <?= Security::csrfField() ?>
                <input type="hidden" name="mode" value="new_user">
                <div class="grid-2">
                    <div class="field">
                        <label for="new_name">نام و نام خانوادگی</label>
                        <input type="text" name="name" id="new_name" required>
                    </div>
                    <div class="field">
                        <label for="new_username">نام کاربری (اختیاری)</label>
                        <input type="text" name="username" id="new_username" dir="ltr" pattern="[a-zA-Z0-9_.-]{3,60}" placeholder="خودکار (مثل u4821)">
                    </div>
                    <div class="field">
                        <label for="new_email">ایمیل (اختیاری)</label>
                        <input type="email" name="email" id="new_email" dir="ltr" placeholder="name@example.com">
                    </div>
                    <div class="field">
                        <label for="new_password">رمز عبور (اختیاری)</label>
                        <input type="text" name="password" id="new_password" dir="ltr" placeholder="خالی = رمز ۴ رقمی تصادفی">
                    </div>
                    <div class="field">
                        <label for="new_role">نقش در گروه</label>
                        <select name="role" id="new_role">
                            <option value="member">عضو</option>
                            <option value="admin">مدیر گروه</option>
                        </select>
                    </div>
                    <div class="field align-end">
                        <label class="check-pill">
                            <input type="checkbox" name="must_change_password" value="1" checked>
                            <span>اجبار تغییر رمز در اولین ورود</span>
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-outline">ساخت کاربر و افزودن به گروه</button>
            </form>
        </div>

        <?php if ($availableUsers !== []): ?>
        <div class="card">
            <h2>افزودن از کاربران موجود سیستم</h2>
            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/members")) ?>" class="stack-sm mt-sm">
                <?= Security::csrfField() ?>
                <input type="hidden" name="mode" value="existing">
                <div class="checkbox-grid">
                    <?php foreach ($availableUsers as $u): ?>
                        <label class="check-pill">
                            <input type="checkbox" name="user_ids[]" value="<?= (int) $u['id'] ?>">
                            <span><?= Security::e($u['name']) ?> (<?= Security::e($u['username']) ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="existing_role">نقش</label>
                        <select name="role" id="existing_role">
                            <option value="member">عضو</option>
                            <option value="admin">مدیر گروه</option>
                        </select>
                    </div>
                    <div class="field align-end">
                        <button type="submit" class="btn btn-outline btn-block">افزودن افراد انتخاب‌شده</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php
        $currentTags = (array) ($company['tags'] ?? []);
        $presetTags = $groupTypePresets ?? [];
        $extraTags = array_values(array_diff($currentTags, $presetTags));
        ?>
        <div class="card">
            <h2>تنظیمات و تگ‌های گروه</h2>
            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/settings")) ?>" class="stack-sm mt-sm">
                <?= Security::csrfField() ?>
                <div class="field">
                    <label>تگ‌های گروه</label>
                    <div class="checkbox-grid mb-xs">
                        <?php foreach ($presetTags as $preset): ?>
                            <label class="check-pill">
                                <input type="checkbox" name="tags[]" value="<?= Security::e($preset) ?>" <?= in_array($preset, $currentTags, true) ? 'checked' : '' ?>>
                                <span># <?= Security::e($preset) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <label for="edit_custom_tags">تگ‌های دلخواه دیگر (با کاما جدا کنید)</label>
                    <input type="text" name="custom_tags" id="edit_custom_tags" value="<?= Security::e(implode('، ', $extraTags)) ?>" placeholder="مثلاً: خانوادگی، باشگاه...">
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="set_name">نام گروه / حساب</label>
                        <input type="text" name="name" id="set_name" value="<?= Security::e($company['name']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="set_cur">واحد پول</label>
                        <input type="text" name="currency" id="set_cur" value="<?= Security::e($company['currency']) ?>">
                    </div>
                    <div class="field">
                        <label for="set_cal">تقویم</label>
                        <select name="calendar" id="set_cal">
                            <option value="jalali" <?= $company['calendar'] === 'jalali' ? 'selected' : '' ?>>شمسی</option>
                            <option value="gregorian" <?= $company['calendar'] === 'gregorian' ? 'selected' : '' ?>>میلادی</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="set_desc">توضیحات</label>
                        <input type="text" name="description" id="set_desc" value="<?= Security::e($company['description']) ?>">
                    </div>
                </div>
                <div class="row-actions">
                    <button type="submit" class="btn btn-outline">ذخیره تنظیمات</button>
                </div>
            </form>

            <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/delete")) ?>" class="mt-sm" onsubmit="return confirm('کل این گروه و تمام خریدها و واریزی‌های آن حذف شود؟ این عملیات قابل بازگشت نیست.');">
                <?= Security::csrfField() ?>
                <button type="submit" class="btn btn-xs btn-danger-ghost">حذف کامل این گروه</button>
            </form>
        </div>
    </div>
</div>
