<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

$selfId = (int) $user['id'];
$regMode = $registrationMode ?? 'open';
?>
<?php if (!empty($createdCredentials)): ?>
    <div class="card cred-card mb-md">
        <h3>مشخصات ورود ساخته شده (فقط همین یک بار نمایش داده می‌شود)</h3>
        <p class="muted small">نام کاربری و رمز اولیه ۴ رقمی زیر را به فرد مربوطه بدهید. در اولین ورود، سیستم او را ملزم به تغییر رمز می‌کند.</p>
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

<div class="grid-2 mb-md">
    <div class="card">
        <h2>حالت ثبت‌نام کاربران جدید</h2>
        <p class="muted small">تعیین کنید افراد جدید چگونه بتوانند از صفحه ثبت‌نام حساب بسازند:</p>
        <form method="post" action="<?= Security::e(Response::url('/admin/registration-mode')) ?>" class="stack-sm mt-sm">
            <?= Security::csrfField() ?>
            <label class="check-pill">
                <input type="radio" name="registration_mode" value="open" <?= $regMode === 'open' ? 'checked' : '' ?>>
                <span>آزاد برای همه</span>
            </label>
            <label class="check-pill">
                <input type="radio" name="registration_mode" value="invite_only" <?= $regMode === 'invite_only' ? 'checked' : '' ?>>
                <span>فقط ایمیل یا نام کاربری از قبل اضافه‌شده توسط مدیر</span>
            </label>
            <label class="check-pill">
                <input type="radio" name="registration_mode" value="disabled" <?= $regMode === 'disabled' ? 'checked' : '' ?>>
                <span>غیرفعال (فقط ساخت کاربر توسط مدیر)</span>
            </label>
            <div>
                <button type="submit" class="btn btn-primary btn-sm">ذخیره حالت ثبت‌نام</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>فهرست ایمیل‌ها و نام‌های کاربری مجاز ثبت‌نام</h2>
        <p class="muted small">در حالت «فقط تاییدشده توسط مدیر»، تنها افرادی که ایمیل یا نام کاربری آن‌ها اینجا ثبت شده باشد امکان ثبت‌نام دارند.</p>
        <form method="post" action="<?= Security::e(Response::url('/admin/invites')) ?>" class="stack-sm mt-sm">
            <?= Security::csrfField() ?>
            <div class="grid-2">
                <div class="field">
                    <label for="inv_ids">ایمیل یا نام کاربری مجاز (با کاما یا خط جدید)</label>
                    <input type="text" name="identifiers" id="inv_ids" dir="ltr" required placeholder="ali@example.com, reza_k">
                </div>
                <div class="field">
                    <label for="inv_note">یادداشت (اختیاری)</label>
                    <input type="text" name="note" id="inv_note" placeholder="مثلاً: تیم حسابداری">
                </div>
            </div>
            <div>
                <button type="submit" class="btn btn-outline btn-sm">+ افزودن به فهرست مجاز</button>
            </div>
        </form>

        <?php if (!empty($invites)): ?>
            <div class="table-card mt-sm">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ایمیل / نام کاربری</th>
                            <th>یادداشت</th>
                            <th>وضعیت</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invites as $inv): ?>
                            <tr>
                                <td dir="ltr"><code><?= Security::e($inv['identifier']) ?></code></td>
                                <td class="muted small"><?= Security::e($inv['note'] ?? '—') ?></td>
                                <td>
                                    <?php if (!empty($inv['used_at'])): ?>
                                        <span class="badge badge-success">ثبت‌نام شده (<?= Security::e($inv['used_username'] ?? '') ?>)</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">در انتظار ثبت‌نام</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="post" action="<?= Security::e(Response::url("/admin/invites/{$inv['id']}/delete")) ?>" class="inline-form">
                                        <?= Security::csrfField() ?>
                                        <button type="submit" class="btn btn-xs btn-danger-ghost">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-md">
    <h2>ایجاد کاربر جدید</h2>
    <form method="post" action="<?= Security::e(Response::url('/admin/users')) ?>" class="stack-md mt-sm">
        <?= Security::csrfField() ?>
        <div class="grid-4">
            <div class="field">
                <label for="u_name">نام و نام خانوادگی</label>
                <input type="text" name="name" id="u_name" required placeholder="مثلاً: سارا محمدی">
            </div>
            <div class="field">
                <label for="u_username">نام کاربری (اختیاری)</label>
                <input type="text" name="username" id="u_username" dir="ltr" pattern="[a-zA-Z0-9_.-]{3,60}" placeholder="خودکار (مثل u4821)">
                <small class="hint">خالی = ساخت خودکار نام کاربری</small>
            </div>
            <div class="field">
                <label for="u_email">ایمیل (اختیاری)</label>
                <input type="email" name="email" id="u_email" dir="ltr" placeholder="name@example.com">
            </div>
            <div class="field">
                <label for="u_password">رمز عبور (اختیاری)</label>
                <input type="text" name="password" id="u_password" dir="ltr" placeholder="خالی = رمز ۴ رقمی تصادفی">
                <small class="hint">اگر خالی بگذارید رمز ۴ رقمی شانسی ساخته می‌شود</small>
            </div>
        </div>
        <div class="checkbox-grid">
            <label class="check-pill">
                <input type="checkbox" name="must_change_password" value="1" checked>
                <span>اجبار تغییر رمز در اولین ورود</span>
            </label>
            <label class="check-pill">
                <input type="checkbox" name="is_super_admin" value="1">
                <span>دسترسی مدیر کل سیستم</span>
            </label>
        </div>
        <div class="row-actions">
            <button type="submit" class="btn btn-primary">+ ساخت کاربر</button>
        </div>
    </form>
</div>

<section class="section-block">
    <div class="section-head">
        <h2>فهرست کاربران</h2>
    </div>
    <div class="card table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>نام</th>
                    <th>نام کاربری</th>
                    <th>ایمیل</th>
                    <th>تعداد گروه</th>
                    <th>نقش</th>
                    <th>وضعیت رمز</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u):
                    $uid = (int) $u['id'];
                    $isAdminRow = ((int) ($u['is_super_admin'] ?? 0)) === 1;
                    $mustChange = ((int) ($u['must_change_password'] ?? 0)) === 1;
                ?>
                    <tr>
                        <td>
                            <strong><?= Security::e($u['name']) ?></strong>
                            <?php if ($uid === $selfId): ?>
                                <span class="pill pill-type">شما</span>
                            <?php endif; ?>
                        </td>
                        <td dir="ltr"><code><?= Security::e($u['username']) ?></code></td>
                        <td dir="ltr"><?= $u['email'] ? Security::e($u['email']) : '—' ?></td>
                        <td class="num"><?= Jalali::toPersianDigits((int) ($u['group_count'] ?? 0)) ?></td>
                        <td>
                            <?php if ($isAdminRow): ?>
                                <span class="badge badge-success">مدیر سیستم</span>
                            <?php else: ?>
                                <span class="badge badge-neutral">کاربر</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($mustChange): ?>
                                <span class="badge badge-warning">نیاز به تغییر رمز اولیه</span>
                            <?php else: ?>
                                <span class="badge badge-neutral">فعال</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <details class="details-edit">
                                    <summary class="btn btn-xs btn-outline">ویرایش</summary>
                                    <form method="post" action="<?= Security::e(Response::url("/admin/users/{$uid}/update")) ?>" class="card edit-popover stack-sm">
                                        <?= Security::csrfField() ?>
                                        <div class="field">
                                            <label>نام</label>
                                            <input type="text" name="name" value="<?= Security::e($u['name']) ?>" required>
                                        </div>
                                        <div class="field">
                                            <label>نام کاربری</label>
                                            <input type="text" name="username" dir="ltr" pattern="[a-zA-Z0-9_.-]{3,60}" value="<?= Security::e($u['username']) ?>" required>
                                        </div>
                                        <div class="field">
                                            <label>ایمیل</label>
                                            <input type="email" name="email" dir="ltr" value="<?= Security::e($u['email'] ?? '') ?>">
                                        </div>
                                        <?php if ($uid !== $selfId): ?>
                                            <label class="check-pill">
                                                <input type="checkbox" name="is_super_admin" value="1" <?= $isAdminRow ? 'checked' : '' ?>>
                                                <span>مدیر کل سیستم</span>
                                            </label>
                                        <?php else: ?>
                                            <input type="hidden" name="is_super_admin" value="1">
                                        <?php endif; ?>
                                        <button type="submit" class="btn btn-xs btn-primary">ذخیره تغییرات</button>
                                    </form>
                                </details>

                                <?php if ($uid !== $selfId): ?>
                                    <form method="post" action="<?= Security::e(Response::url("/admin/users/{$uid}/reset-pin")) ?>" class="inline-form" onsubmit="return confirm('رمز عبور «<?= Security::e($u['name']) ?>» به یک عدد ۴ رقمی تصادفی تغییر یابد؟');">
                                        <?= Security::csrfField() ?>
                                        <button type="submit" class="btn btn-xs btn-outline">رمز ۴ رقمی جدید</button>
                                    </form>
                                    <form method="post" action="<?= Security::e(Response::url("/admin/users/{$uid}/delete")) ?>" class="inline-form" onsubmit="return confirm('کاربر «<?= Security::e($u['name']) ?>» حذف شود؟ تمام سوابق مرتبط با او نیز ممکن است حذف شود.');">
                                        <?= Security::csrfField() ?>
                                        <button type="submit" class="btn btn-xs btn-danger-ghost">حذف</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
