<?php

namespace MdBlog;

/**
 * افزونه‌ی مخصوص هر سایت — هر چیزی که بین سایت‌ها فرق داره اینجا تعریف می‌شه.
 * همه‌ی متدها اختیاری‌اند؛ فقط همون‌هایی رو بازنویسی کن که لازم داری.
 */
abstract class Extension
{
    /**
     * کدهای کوتاه داخل متن: ['product' => fn(string $arg, ?int $count, bool $preview): string, ...]
     * شکل کد در متن: [name] یا [name:arg] یا [name:arg|N] — هر کدوم در یک خط جدا.
     * arg فقط حروف کوچک انگلیسی، عدد و «-».
     */
    public function shortcodes(): array
    {
        return [];
    }

    /** توضیح کدهای کوتاه برای راهنمای نوشتن: [['[product:12]', 'کارت یک محصول'], ...] */
    public function shortcodeDocs(): array
    {
        return [];
    }

    /**
     * «مرتبط‌ها» که زیر پست نمایش داده می‌شن (مثلاً محصولات یا آلبوم‌ها). فقط یک افزونه می‌تونه تعریفش کنه.
     * [
     *   'key'     => 'related_products',          // اسم فیلد در front matter
     *   'label'   => 'محصولات مرتبط',
     *   'options' => fn(): array => [['value' => '12', 'label' => '...', 'hint' => '#12'], ...],
     *   'resolve' => fn(string $token): ?string,   // شناسه یا نام → value (یا null اگه پیدا نشد)
     *   'render'  => fn(array $values): string,    // HTML بخش زیر پست
     *   'doc'     => 'توضیح فیلد برای راهنما',
     * ]
     */
    public function related(): ?array
    {
        return null;
    }

    /**
     * فیلدهای اضافه‌ی front matter موقع وارد کردن فایل (مثلاً cover_photo نوریک).
     * می‌تونه $data (cover, cover_alt, ...) رو تغییر بده و هشدار اضافه کنه.
     */
    public function importMeta(array $meta, array &$data, array &$warnings, int $postId): void
    {
    }

    /** ردیف‌های اضافه‌ی جدول فیلدها در راهنما: [['cover_photo', '', 'توضیح'], ...] */
    public function guideFields(): array
    {
        return [];
    }

    /** بخش‌های اضافه‌ی راهنمای نوشتن (Markdown) — قوانین تصاویر، فهرست محصولات و ... */
    public function guideRules(): string
    {
        return '';
    }

    public function guideCatalog(): string
    {
        return '';
    }

    /** نامزدهای پیشنهاد لینک داخلی: [['phrase' => ..., 'url' => ..., 'title' => ..., 'type' => 'محصول'], ...] */
    public function linkCandidates(): array
    {
        return [];
    }

    /** الگوهای آدرس صفحه‌های تبدیل (سفارش، محصول، ...) برای بررسی سئو */
    public function conversionPatterns(): array
    {
        return [];
    }

    /** @return ImageSource[] منابع تصویر انتخابگر ویرایشگر */
    public function imageSources(): array
    {
        return [];
    }

    /** CSS اضافه برای بلوک‌های کدهای کوتاه در صفحه‌ی پست */
    public function frontCss(): string
    {
        return '';
    }
}
