<?php

declare(strict_types=1);

namespace Hesabam\Support;

final class Jalali
{
    private const MONTH_NAMES = [
        1 => 'فروردین',
        2 => 'اردیبهشت',
        3 => 'خرداد',
        4 => 'تیر',
        5 => 'مرداد',
        6 => 'شهریور',
        7 => 'مهر',
        8 => 'آبان',
        9 => 'آذر',
        10 => 'دی',
        11 => 'بهمن',
        12 => 'اسفند',
    ];

    /**
     * Convert Gregorian (Y, m, d) to Jalali [jy, jm, jd].
     *
     * @return array{0:int,1:int,2:int}
     */
    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $gDaysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $jDaysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

        $gy -= 1600;
        $gm -= 1;
        $gd -= 1;

        $gDayNo = 365 * $gy + intdiv($gy + 3, 4) - intdiv($gy + 99, 100) + intdiv($gy + 399, 400);
        for ($i = 0; $i < $gm; ++$i) {
            $gDayNo += $gDaysInMonth[$i];
        }
        if ($gm > 1 && (($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0))) {
            ++$gDayNo;
        }
        $gDayNo += $gd;

        $jDayNo = $gDayNo - 79;
        $jNp = intdiv($jDayNo, 12053);
        $jDayNo %= 12053;

        $jy = 979 + 33 * $jNp + 4 * intdiv($jDayNo, 1461);
        $jDayNo %= 1461;

        if ($jDayNo >= 366) {
            $jy += intdiv($jDayNo - 1, 365);
            $jDayNo = ($jDayNo - 1) % 365;
        }

        for ($i = 0; $i < 11 && $jDayNo >= $jDaysInMonth[$i]; ++$i) {
            $jDayNo -= $jDaysInMonth[$i];
        }
        $jm = $i + 1;
        $jd = $jDayNo + 1;

        return [$jy, $jm, $jd];
    }

    /**
     * Convert Jalali (jy, jm, jd) to Gregorian [gy, gm, gd].
     *
     * @return array{0:int,1:int,2:int}
     */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $gDaysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $jDaysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

        $jy -= 979;
        $jm -= 1;
        $jd -= 1;

        $jDayNo = 365 * $jy + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4);
        for ($i = 0; $i < $jm; ++$i) {
            $jDayNo += $jDaysInMonth[$i];
        }
        $jDayNo += $jd;

        $gDayNo = $jDayNo + 79;

        $gy = 1600 + 400 * intdiv($gDayNo, 146097);
        $gDayNo %= 146097;

        $leap = true;
        if ($gDayNo >= 36525) {
            --$gDayNo;
            $gy += 100 * intdiv($gDayNo, 36524);
            $gDayNo %= 36524;

            if ($gDayNo >= 365) {
                ++$gDayNo;
            } else {
                $leap = false;
            }
        }

        $gy += 4 * intdiv($gDayNo, 1461);
        $gDayNo %= 1461;

        if ($gDayNo >= 366) {
            $leap = false;
            --$gDayNo;
            $gy += intdiv($gDayNo, 365);
            $gDayNo %= 365;
        }

        for ($i = 0; $gDayNo >= $gDaysInMonth[$i] + ($i === 1 && $leap ? 1 : 0); ++$i) {
            $gDayNo -= $gDaysInMonth[$i] + ($i === 1 && $leap ? 1 : 0);
        }
        $gm = $i + 1;
        $gd = $gDayNo + 1;

        return [$gy, $gm, $gd];
    }

    public static function toLatinDigits(string $input): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($arabic, $latin, str_replace($persian, $latin, $input));
    }

    public static function toPersianDigits(string|int|float $input): string
    {
        $latin   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($latin, $persian, (string) $input);
    }

    public static function formatDigits(string|int|float $input, bool $persianDigits = true): string
    {
        return $persianDigits ? self::toPersianDigits($input) : (string) $input;
    }

    /**
     * Format a Gregorian YYYY-MM-DD (or timestamp) date into Jalali or Gregorian string.
     */
    public static function format(
        string $gregorianDate,
        string $calendar = 'jalali',
        bool $withMonthName = false,
        bool $persianDigits = true
    ): string {
        $dateOnly = substr(trim($gregorianDate), 0, 10);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateOnly, $m)) {
            return $gregorianDate;
        }
        if ($calendar === 'gregorian') {
            if ($withMonthName) {
                $gMonths = [
                    1 => 'ژانویه', 2 => 'فوریه', 3 => 'مارس', 4 => 'آوریل',
                    5 => 'مه', 6 => 'ژوئن', 7 => 'ژوئیه', 8 => 'اوت',
                    9 => 'سپتامبر', 10 => 'اکتبر', 11 => 'نوامبر', 12 => 'دسامبر',
                ];
                $gm = (int) $m[2];
                $gd = (int) $m[3];
                $gy = (int) $m[1];
                $text = sprintf('%d %s %d', $gd, $gMonths[$gm] ?? (string) $gm, $gy);
                return self::formatDigits($text, $persianDigits);
            }
            return self::formatDigits($dateOnly, $persianDigits);
        }
        [$jy, $jm, $jd] = self::toJalali((int) $m[1], (int) $m[2], (int) $m[3]);
        if ($withMonthName) {
            $month = self::MONTH_NAMES[$jm] ?? (string) $jm;
            return self::formatDigits(sprintf('%d %s %d', $jd, $month, $jy), $persianDigits);
        }
        return self::formatDigits(sprintf('%04d/%02d/%02d', $jy, $jm, $jd), $persianDigits);
    }

    public static function formatInputJalali(string $gregorianDate): string
    {
        $dateOnly = substr(trim($gregorianDate), 0, 10);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateOnly, $m)) {
            return '';
        }
        [$jy, $jm, $jd] = self::toJalali((int) $m[1], (int) $m[2], (int) $m[3]);
        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    /**
     * Parse either a Jalali date (1405/09/09) or Gregorian date (2026-11-30) into Gregorian YYYY-MM-DD.
     */
    public static function parseToGregorian(string $input, ?string $fallback = null): string
    {
        $clean = trim(self::toLatinDigits($input));
        $clean = str_replace('-', '/', $clean);
        if (preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $clean, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if ($y >= 1300 && $y <= 1600 && $mo >= 1 && $mo <= 12 && $d >= 1 && $d <= 31) {
                [$gy, $gm, $gd] = self::toGregorian($y, $mo, $d);
                if (checkdate($gm, $gd, $gy)) {
                    return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
                }
            }
            if ($y >= 1970 && $y <= 2150 && checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }
        return $fallback ?? date('Y-m-d');
    }

    /**
     * Current Jalali month boundaries [startGregorian, endGregorian, jy, jm].
     *
     * @return array{0:string,1:string,2:int,3:int}
     */
    public static function currentJalaliMonthRange(?string $todayGregorian = null): array
    {
        $today = $todayGregorian ?? date('Y-m-d');
        [$gy, $gm, $gd] = array_map('intval', explode('-', $today));
        [$jy, $jm] = self::toJalali($gy, $gm, $gd);
        [$sGy, $sGm, $sGd] = self::toGregorian($jy, $jm, 1);

        $nextJy = $jm === 12 ? $jy + 1 : $jy;
        $nextJm = $jm === 12 ? 1 : $jm + 1;
        [$eGy, $eGm, $eGd] = self::toGregorian($nextJy, $nextJm, 1);
        $endDate = date('Y-m-d', strtotime(sprintf('%04d-%02d-%02d -1 day', $eGy, $eGm, $eGd)));

        return [
            sprintf('%04d-%02d-%02d', $sGy, $sGm, $sGd),
            $endDate,
            $jy,
            $jm,
        ];
    }

    /**
     * Current month range [startGregorian, endGregorian, monthLabel] for either jalali or gregorian.
     *
     * @return array{0:string,1:string,2:string}
     */
    public static function currentMonthRange(string $calendar = 'jalali', ?string $todayGregorian = null, bool $persianDigits = true): array
    {
        $today = $todayGregorian ?? date('Y-m-d');
        if ($calendar === 'gregorian') {
            $ts = strtotime($today) ?: time();
            $start = date('Y-m-01', $ts);
            $end = date('Y-m-t', $ts);
            $gMonths = [
                1 => 'ژانویه', 2 => 'فوریه', 3 => 'مارس', 4 => 'آوریل',
                5 => 'مه', 6 => 'ژوئن', 7 => 'ژوئیه', 8 => 'اوت',
                9 => 'سپتامبر', 10 => 'اکتبر', 11 => 'نوامبر', 12 => 'دسامبر',
            ];
            $m = (int) date('n', $ts);
            $y = date('Y', $ts);
            $label = self::formatDigits(($gMonths[$m] ?? $m) . ' ' . $y, $persianDigits);
            return [$start, $end, $label];
        }

        [$start, $end, $jy, $jm] = self::currentJalaliMonthRange($today);
        $label = self::monthName($jm) . ' ' . self::formatDigits($jy, $persianDigits);
        return [$start, $end, $label];
    }

    public static function monthName(int $jm): string
    {
        return self::MONTH_NAMES[$jm] ?? '';
    }

    public static function parseAmount(string|int|float $raw): int
    {
        if (is_int($raw)) {
            return $raw;
        }
        $clean = self::toLatinDigits((string) $raw);
        $clean = str_replace([',', '٬', ' '], '', $clean);
        $clean = preg_replace('/[^0-9.\-]/', '', $clean) ?? '';
        if ($clean === '' || !is_numeric($clean)) {
            return 0;
        }
        $val = round((float) $clean);
        if (!is_finite($val) || $val < 0 || $val > 100000000000000.0) {
            return 0;
        }
        return (int) $val;
    }

    public static function formatMoney(int $amount, string $currency = 'تومان', bool $persianDigits = true): string
    {
        $abs = number_format(abs($amount));
        $sign = $amount < 0 ? '-' : '';
        $text = "{$sign}{$abs}";
        if ($persianDigits) {
            $text = self::toPersianDigits($text);
        }
        return $currency !== '' ? "{$text} {$currency}" : $text;
    }
}
