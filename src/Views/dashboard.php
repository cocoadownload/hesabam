<?php

declare(strict_types=1);

use Hesabam\Support\Jalali;
use Hesabam\Support\Response;
use Hesabam\Support\Security;

$curDefault = $defaultCurrency ?? 'تومان';
$calDefault = $defaultCalendar ?? 'jalali';
$pDigits = $persianDigits ?? true;
$currentTag = $activeTag ?? '';
$showFormByDefault = ($companyCards === [] && $currentTag === '');
?>
<section class="page-head">
    <div>
        <h1>گروه‌ها و حساب‌های مشترک</h1>
        <p class="muted">امروز <?= Security::e($todayJalali) ?> — برای گروه‌ها نام دلخواه بنویسید، تگ بگذارید و بر اساس تگ فیلتر کنید</p>
    </div>
    <div class="row-actions">
        <button type="button" class="btn btn-primary" data-toggle-target="newCompanyBox">+ ساخت گروه جدید</button>
        <a href="<?= Security::e(Response::url('/')) ?>" class="btn btn-ghost">بازگشت به هزینه‌های من</a>
    </div>
</section>

<div id="newCompanyBox" class="card <?= $showFormByDefault ? '' : 'hidden' ?> mb-md">
    <h2>ایجاد گروه / حساب مشترک جدید</h2>
    <form method="post" action="<?= Security::e(Response::url('/groups')) ?>" class="stack-md mt-sm">
        <?= Security::csrfField() ?>

        <div class="grid-3">
            <div class="field">
                <label for="company_name">نام گروه / حساب (دلخواه)</label>
                <input type="text" name="name" id="company_name" required placeholder="مثلاً: سفر شمال، شرکت آلفا، دورهمی جمعه...">
            </div>
            <div class="field">
                <label for="company_currency">واحد پول</label>
                <input type="text" name="currency" id="company_currency" value="<?= Security::e($curDefault) ?>">
            </div>
            <div class="field">
                <label for="company_calendar">تقویم نمایش</label>
                <select name="calendar" id="company_calendar">
                    <option value="jalali" <?= $calDefault === 'jalali' ? 'selected' : '' ?>>شمسی (جلالی)</option>
                    <option value="gregorian" <?= $calDefault === 'gregorian' ? 'selected' : '' ?>>میلادی</option>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>تگ‌های گروه (می‌توانید یک یا چند تگ انتخاب کنید)</label>
                <div class="checkbox-grid">
                    <?php foreach ($groupTypePresets as $preset): ?>
                        <label class="check-pill">
                            <input type="checkbox" name="tags[]" value="<?= Security::e($preset) ?>">
                            <span># <?= Security::e($preset) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="field">
                <label for="custom_tags">تگ دلخواه اضافه (اختیاری - با کاما جدا کنید)</label>
                <input type="text" name="custom_tags" id="custom_tags" placeholder="مثلاً: خانوادگی، باشگاه، کوهنوردی">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="quick_members">افزودن سریع نفرات جدید (اختیاری - با کاما یا خط جدید جدا کنید)</label>
                <input type="text" name="quick_members" id="quick_members" placeholder="مثلاً: علی، رضا، سارا، مریم">
                <small class="hint">برای هر نفر یک نام کاربری و رمز اولیه ۴ رقمی تصادفی ساخته می‌شود تا در صورت نیاز وارد حساب خود شده و پس از اولین ورود رمز را تغییر دهد.</small>
            </div>
            <div class="field">
                <label for="company_desc">توضیحات (اختیاری)</label>
                <input type="text" name="description" id="company_desc" placeholder="توضیح کوتاه درباره این حساب...">
            </div>
        </div>

        <?php if (!empty($otherUsers)): ?>
            <div class="field">
                <label>انتخاب از کاربران موجود سیستم (اختیاری)</label>
                <div class="checkbox-grid">
                    <?php foreach ($otherUsers as $ou): ?>
                        <label class="check-pill">
                            <input type="checkbox" name="existing_members[]" value="<?= (int) $ou['id'] ?>">
                            <span><?= Security::e($ou['name']) ?> (<span dir="ltr"><?= Security::e($ou['username']) ?></span>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary">ساخت گروه و شروع ثبت هزینه</button>
        </div>
    </form>
</div>

<?php if (!empty($allTags)): ?>
<section class="card tag-filter-bar mb-md">
    <span class="muted small">فیلتر بر اساس تگ:</span>
    <div class="tag-filter-list">
        <a href="<?= Security::e(Response::url('/groups')) ?>" class="preset-pill <?= $currentTag === '' ? 'active' : '' ?>">همه</a>
        <?php foreach ($allTags as $tRow):
            $tName = (string) $tRow['tag_name'];
            $tCount = (int) $tRow['group_count'];
            $isActive = ($currentTag === $tName);
        ?>
            <a href="<?= Security::e(Response::url('/groups?tag=' . urlencode($tName))) ?>" class="preset-pill <?= $isActive ? 'active' : '' ?>">
                # <?= Security::e($tName) ?> (<?= Jalali::formatDigits($tCount, $pDigits) ?>)
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section-block">
    <?php if ($companyCards === []): ?>
        <div class="card empty-state">
            <?php if ($currentTag !== ''): ?>
                <p>هیچ گروهی با تگ «<strong><?= Security::e($currentTag) ?></strong>» پیدا نشد.</p>
                <a href="<?= Security::e(Response::url('/groups')) ?>" class="btn btn-outline btn-sm">نمایش همه گروه‌ها</a>
            <?php else: ?>
                <p>هنوز هیچ گروه یا حساب مشترکی ندارید. از فرم بالا اولین گروه خود را با نام دلخواه و تگ‌های مناسب بسازید.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($companyCards as $card):
                $c = $card['company'];
                $cur = (string) ($c['currency'] ?? $curDefault);
                $tags = (array) ($c['tags'] ?? []);
                $bal = (int) $card['my_balance'];
                $balClass = $bal > 0 ? 'badge-success' : ($bal < 0 ? 'badge-danger' : 'badge-neutral');
                $balLabel = $bal > 0
                    ? 'طلبکار: ' . Jalali::formatMoney($bal, $cur, $pDigits)
                    : ($bal < 0 ? 'بدهکار: ' . Jalali::formatMoney(abs($bal), $cur, $pDigits) : 'تسویه کامل');
                $cid = (int) $c['id'];
            ?>
                <div class="card company-card">
                    <div class="card-top">
                        <div>
                            <h3><a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>"><?= Security::e($c['name']) ?></a></h3>
                            <?php if ($tags !== []): ?>
                                <div class="tag-pills mt-xs">
                                    <?php foreach ($tags as $tag): ?>
                                        <a href="<?= Security::e(Response::url('/groups?tag=' . urlencode((string) $tag))) ?>" class="pill pill-type"># <?= Security::e($tag) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <small class="muted"><?= Jalali::formatDigits((int) ($c['member_count'] ?? 0), $pDigits) ?> نفر • <?= ($c['member_role'] ?? '') === 'admin' ? 'مدیر' : 'عضو' ?></small>
                        </div>
                        <span class="badge <?= $balClass ?>"><?= Security::e($balLabel) ?></span>
                    </div>

                    <div class="mini-metrics">
                        <div>
                            <small>کل خریدها</small>
                            <strong><?= Security::e(Jalali::formatMoney((int) $card['summary']['total_expenses'], $cur, $pDigits)) ?></strong>
                        </div>
                        <div>
                            <small>حساب مشترک</small>
                            <strong><?= Security::e(Jalali::formatMoney((int) $card['summary']['shared_fund_balance'], $cur, $pDigits)) ?></strong>
                        </div>
                        <div>
                            <small>سهم شما</small>
                            <strong><?= Security::e(Jalali::formatMoney((int) $card['my_share'], $cur, $pDigits)) ?></strong>
                        </div>
                    </div>

                    <div class="card-actions">
                        <a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>" class="btn btn-sm btn-primary">ورود به حساب</a>
                        <a href="<?= Security::e(Response::url("/companies/{$cid}/expenses/create")) ?>" class="btn btn-sm btn-outline">+ خرید مشترک</a>
                        <a href="<?= Security::e(Response::url("/companies/{$cid}/deposits/create")) ?>" class="btn btn-sm btn-outline">+ واریزی</a>
                        <a href="<?= Security::e(Response::url("/companies/{$cid}/settlement")) ?>" class="btn btn-sm btn-ghost">تسویه</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
