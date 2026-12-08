<?php

namespace MdBlog;

/**
 * توکن CSRF فرم‌ها و درخواست‌های AJAX پنل (فیلد _csrf یا هدر X-CSRF-Token).
 * اگه سایت توکن خودش رو داره (csrf_token در تنظیمات)، همون استفاده می‌شه تا با middleware سایت یکی باشه.
 */
final class Csrf
{
    public static function token(): string
    {
        $host = Blog::config('csrf_token');
        if (is_callable($host)) {
            return (string) $host();
        }
        if (empty($_SESSION['mdblog_csrf'])) {
            $_SESSION['mdblog_csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['mdblog_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token()) . '">';
    }

    public static function valid(): bool
    {
        $sent = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return $sent !== '' && hash_equals(self::token(), $sent);
    }
}
