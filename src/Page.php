<?php

namespace MdBlog;

/**
 * یک صفحه‌ی عمومی بلاگ که به قالب سایت (front_layout) داده می‌شه.
 * قالب سایت باید title، description، canonical، robots، og و jsonLd رو در <head> بذاره
 * و html رو در بدنه‌ی صفحه چاپ کنه.
 */
final class Page
{
    public int $status = 200;
    public string $title = '';          // بدون پسوند نام سایت
    public string $description = '';
    public string $canonical = '';      // آدرس کامل
    public string $robots = '';         // مثلاً «noindex, nofollow» برای پیش‌نمایش
    public string $ogType = 'website';
    public ?string $ogImage = null;     // آدرس کامل
    public string $ogImageAlt = '';
    public array $jsonLd = [];          // آیتم‌های schema.org (بدون @context)
    public string $html = '';
    public string $type = 'list';       // list | post | not_found
    public ?array $post = null;

    /** تگ‌های head آماده، برای سایت‌هایی که قالبشون خودش این‌ها رو نمی‌سازه */
    public function headTags(): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $out = '<meta name="description" content="' . $e($this->description) . '">' . "\n";
        if ($this->canonical !== '') {
            $out .= '<link rel="canonical" href="' . $e($this->canonical) . '">' . "\n";
        }
        if ($this->robots !== '') {
            $out .= '<meta name="robots" content="' . $e($this->robots) . '">' . "\n";
        }
        $out .= '<meta property="og:type" content="' . $e($this->ogType) . '">' . "\n";
        $out .= '<meta property="og:title" content="' . $e($this->title) . '">' . "\n";
        $out .= '<meta property="og:description" content="' . $e($this->description) . '">' . "\n";
        if ($this->canonical !== '') {
            $out .= '<meta property="og:url" content="' . $e($this->canonical) . '">' . "\n";
        }
        if ($this->ogImage) {
            $out .= '<meta property="og:image" content="' . $e($this->ogImage) . '">' . "\n";
            $out .= '<meta property="og:image:alt" content="' . $e($this->ogImageAlt) . '">' . "\n";
            $out .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
        }
        $out .= '<link rel="alternate" type="application/rss+xml" title="' . $e(Blog::config('blog_title')) . '" href="' . $e(Seo::abs(Blog::config('blog_path') . '/feed')) . '">' . "\n";
        return $out . Seo::jsonLd($this->jsonLd);
    }
}
