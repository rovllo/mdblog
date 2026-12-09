<?php

namespace MdBlog;

/**
 * تنظیماتی که از پنل بلاگ قابل تغییرند (فعلاً Pixabay).
 *
 * - در data_dir/settings.json ذخیره می‌شن (بیرون از وب، بدون تغییر دیتابیس).
 * - مقدار ذخیره‌شده در پنل بر مقدار داخل کد (Blog::boot) اولویت داره؛
 *   اگه در پنل خالی باشه، مقدار کد استفاده می‌شه.
 */
final class Settings
{
    private const FILE = 'settings.json';

    public static function path(string $dataDir): string
    {
        return rtrim($dataDir, '/\\') . '/' . self::FILE;
    }

    public static function load(string $dataDir): array
    {
        $file = self::path($dataDir);
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    public static function save(string $dataDir, array $data): bool
    {
        if (!is_dir($dataDir) && !@mkdir($dataDir, 0775, true)) {
            return false;
        }
        $merged = array_replace_recursive(self::load($dataDir), $data);
        $json = json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return @file_put_contents(self::path($dataDir), $json, LOCK_EX) !== false;
    }

    /** کلید را برای نمایش در فرم می‌پوشاند: فقط ۴ حرف آخر */
    public static function mask(string $secret): string
    {
        $len = strlen($secret);
        return $len <= 4 ? str_repeat('•', $len) : str_repeat('•', min(12, $len - 4)) . substr($secret, -4);
    }
}
