<?php

namespace MdBlog;

/**
 * مبدل تاریخ میلادی به شمسی — بدون نیاز به هیچ کتابخانه‌ی بیرونی
 * (چون Composer در دسترس نیست). الگوریتم استاندارد تبدیل جلالی.
 */
class Jalali
{
    private static array $monthNames = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
        5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
        9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    private static array $persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];

    /**
     * تبدیل یک تاریخ (رشته‌ی قابل‌فهم strtotime، یا timestamp) به شمسی.
     * فرمت‌های پشتیبانی‌شده تو $format: Y (سال ۴رقمی)، m (ماه ۲رقمی)،
     * d (روز ۲رقمی)، H:i (ساعت:دقیقه، از همون میلادی)، F (نام ماه فارسی)
     */
    public static function format($date, string $format = 'Y/m/d'): string
    {
        $timestamp = is_numeric($date) ? (int) $date : strtotime((string) $date);
        if (!$timestamp) {
            return '';
        }

        [$jy, $jm, $jd] = self::gregorianToJalali(
            (int) date('Y', $timestamp),
            (int) date('n', $timestamp),
            (int) date('j', $timestamp)
        );

        $replacements = [
            'Y' => (string) $jy,
            'm' => str_pad((string) $jm, 2, '0', STR_PAD_LEFT),
            'd' => str_pad((string) $jd, 2, '0', STR_PAD_LEFT),
            'F' => self::$monthNames[$jm],
            'H' => date('H', $timestamp),
            'i' => date('i', $timestamp),
        ];

        return strtr($format, array_map(fn($v) => $v, $replacements));
    }

    /**
     * مثل format() ولی اعداد رو به رقم فارسی هم تبدیل می‌کنه.
     */
    public static function formatFa($date, string $format = 'Y/m/d'): string
    {
        $result = self::format($date, $format);
        return strtr($result, array_combine(range('0', '9'), self::$persianDigits));
    }

    private static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $gDaysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = $gy <= 1600 ? 0 : 979;
        $gy -= $gy <= 1600 ? 621 : 1600;
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = (365 * $gy) + (int) floor(($gy2 + 3) / 4) - (int) floor(($gy2 + 99) / 100)
            + (int) floor(($gy2 + 399) / 400) - 80 + $gd + $gDaysInMonth[$gm - 1];

        $jy += 33 * (int) floor($days / 12053);
        $days %= 12053;
        $jy += 4 * (int) floor($days / 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += (int) floor(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + (int) floor($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int) floor(($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }
}
