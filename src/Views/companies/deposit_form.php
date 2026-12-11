<?php

declare(strict_types=1);

use Hesabam\Support\Response;
use Hesabam\Support\Security;

$cid = (int) $company['id'];
$cur = (string) ($company['currency'] ?? 'تومان');
$defaultDate = ($company['calendar'] ?? 'jalali') === 'gregorian' ? $todayGregorian : $todayJalali;
?>
<section class="page-head">
    <div>
        <div class="breadcrumb"><a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>"><?= Security::e($company['name']) ?></a> / اعلام واریزی</div>
        <h1>اعلام واریزی</h1>
    </div>
</section>

<div class="card form-card">
    <form method="post" action="<?= Security::e(Response::url("/companies/{$cid}/deposits")) ?>" class="stack-md">
        <?= Security::csrfField() ?>

        <div class="grid-2">
            <div class="field">
                <label for="from_user_id">چه کسی واریز کرده؟</label>
                <select name="from_user_id" id="from_user_id">
                    <?php foreach ($members as $m): ?>
                        <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === (int) $user['id'] ? 'selected' : '' ?>>
                            <?= Security::e($m['name']) ?> (<?= Security::e($m['username']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="amount">مبلغ واریزی (<?= Security::e($cur) ?>)</label>
                <input type="text" name="amount" id="amount" inputmode="numeric" dir="ltr" required placeholder="1000000">
            </div>
        </div>

        <fieldset class="fieldset">
            <legend>واریز به کجا انجام شده است؟</legend>
            <div class="radio-tabs">
                <label class="radio-pill">
                    <input type="radio" name="target_type" value="shared_fund" checked>
                    <span>به حساب مشترک</span>
                </label>
                <label class="radio-pill">
                    <input type="radio" name="target_type" value="person">
                    <span>مستقیم به یک شخص</span>
                </label>
            </div>

            <div id="depositPersonBox" class="mt-sm hidden">
                <div class="field">
                    <label for="to_user_id">واریز به حساب کدام عضو؟</label>
                    <select name="to_user_id" id="to_user_id">
                        <?php foreach ($members as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"><?= Security::e($m['name']) ?> (<?= Security::e($m['username']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </fieldset>

        <div class="grid-2">
            <div class="field">
                <label for="title">عنوان / بابت</label>
                <input type="text" name="title" id="title" placeholder="مثلاً: شارژ تنخواه یا تسویه حساب">
            </div>
            <div class="field">
                <label for="deposit_date">تاریخ واریز</label>
                <input type="text" name="deposit_date" id="deposit_date" dir="ltr" value="<?= Security::e($defaultDate) ?>" required>
            </div>
        </div>

        <div class="field">
            <label for="notes">شماره پیگیری / توضیحات (اختیاری)</label>
            <textarea name="notes" id="notes" rows="2"></textarea>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary">ثبت واریزی</button>
            <a href="<?= Security::e(Response::url("/companies/{$cid}")) ?>" class="btn btn-ghost">انصراف</a>
        </div>
    </form>
</div>
