<?php

namespace MdBlog;

/** ابزارهای سئو: آدرس کامل، slug، متن متا، JSON-LD */
final class Seo
{
    public static function baseUrl(): string
    {
        return Blog::config('url');
    }

    public static function abs(string $path): string
    {
        if ($path === '' || preg_match('#^https?://#', $path)) {
            return $path;
        }
        return self::baseUrl() . '/' . ltrim($path, '/');
    }

    public static function isValidSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
            && !ctype_digit($slug)
            && strlen($slug) <= 120;
    }

    public static function normalizeSlug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[\s_]+/', '-', $slug);
        $slug = preg_replace('/[^a-z0-9-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }

    /** متن کوتاه برای توضیح متا */
    public static function metaText(?string $text, int $max = 160): string
    {
        $plain = html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8');
        $text  = trim((string) (preg_replace('/\s+/u', ' ', $plain) ?? preg_replace('/\s+/', ' ', $plain)));
        if (preg_last_error() !== PREG_NO_ERROR) {
            error_log('mdblog metaText: ' . preg_last_error_msg());
        }
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);
        $sp  = mb_strrpos($cut, ' ');
        return rtrim($sp > $max * 0.6 ? mb_substr($cut, 0, $sp) : $cut, ' ،,.') . '…';
    }

    public static function breadcrumb(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $i => [$name, $url]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => self::abs($url)];
        }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    public static function jsonLd(array $items): string
    {
        $items = array_values(array_filter($items));
        if (!$items) {
            return '';
        }
        $data = count($items) === 1
            ? ['@context' => 'https://schema.org'] + $items[0]
            : ['@context' => 'https://schema.org', '@graph' => $items];
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        return '<script type="application/ld+json">' . $json . '</script>';
    }
}
