<?php

namespace MdBlog;

/**
 * ابزارهای متن فارسی برای تحلیل سئو:
 * یکسان‌سازی حروف (ي/ی، ك/ک)، نیم‌فاصله، شمارش کلمه و جمله.
 */
final class PersianText
{
    /** یکسان‌سازی برای مقایسه (نه برای نمایش) */
    public static function normalize(string $text): string
    {
        $text = strtr($text, [
            'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ۀ' => 'ه', 'ة' => 'ه', 'أ' => 'ا', 'إ' => 'ا', 'ؤ' => 'و',
            "\u{200C}" => ' ', "\u{200F}" => '', "\u{200E}" => '', 'ـ' => '',
        ]);
        // حذف اعراب
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text);
        $text = mb_strtolower($text);
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** کلمه‌ها (نیم‌فاصله جزو کلمه حساب می‌شه، نه جداکننده) */
    public static function words(string $text): array
    {
        $text = preg_replace('/[^\p{L}\p{N}\x{200C}\s\-]/u', ' ', $text);
        return array_values(array_filter(preg_split('/\s+/u', $text), fn ($w) => $w !== '' && $w !== '-'));
    }

    public static function wordCount(string $text): int
    {
        return count(self::words($text));
    }

    /** جمله‌ها بر اساس . ! ؟ ? و پایان خط */
    public static function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[\.\!\?؟…])\s+|\n+/u', $text);
        return array_values(array_filter(array_map('trim', $parts), fn ($s) => mb_strlen($s) > 2));
    }

    /** تعداد تکرار یک عبارت در متن (بعد از یکسان‌سازی، روی مرز کلمه) */
    public static function countPhrase(string $haystack, string $phrase): int
    {
        $h = ' ' . self::normalize($haystack) . ' ';
        $p = self::normalize($phrase);
        if ($p === '') {
            return 0;
        }
        $h = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $h);
        $h = preg_replace('/\s+/u', ' ', $h);
        return substr_count($h, ' ' . $p . ' ');
    }

    public static function contains(string $haystack, string $phrase): bool
    {
        return self::countPhrase($haystack, $phrase) > 0;
    }

    /** خوندن تقریبی: ۲۰۰ کلمه در دقیقه برای فارسی */
    public static function readingMinutes(int $words): int
    {
        return max(1, (int) ceil($words / 200));
    }
}
