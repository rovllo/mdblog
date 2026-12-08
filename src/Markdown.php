<?php

namespace MdBlog;

/**
 * تبدیل Markdown پست به HTML.
 * ─────────────────────────────────────────────────────────
 * علاوه بر Markdown استاندارد (با جدول):
 *   [cta] / [cta:kind]                 کادر دعوت به اقدام (متن‌ها از تنظیمات cta)
 *   [name:arg|N]                       کدهای کوتاه افزونه‌ها (product، album، ...)
 *   [image: توضیح فارسی | english]     جای خالی تصویر؛ در سایت نمایش داده نمی‌شه
 *   [photo-slot: توضیح]                همون (شکل قدیمی نوریک)
 * هر کد در یک خط جدا. HTML خام داخل متن escape می‌شه.
 */
final class Markdown
{
    public const PLACEHOLDER_RE = '/^[ \t]*\[(?:image|photo-slot):\s*([^\]|\n]*?)\s*(?:\|\s*([^\]\n]*?)\s*)?\][ \t]*$/mu';
    private const CODE_RE = '[a-z][a-z0-9_-]*';

    /**
     * @param bool $preview  جای خالی تصاویر به‌صورت کادر دیده می‌شه (پیش‌نمایش مدیر)
     * @return array{html: string, toc: array<int, array{level:int, id:string, text:string}>}
     */
    public static function render(string $markdown, bool $preview = false): array
    {
        $parser = new Parsedown();
        $parser->setMarkupEscaped(true);
        $parser->setBreaksEnabled(false);
        $parser->setUrlsLinked(true);

        // H1 داخل متن مجاز نیست (عنوان پست خودش H1 است)
        $markdown = preg_replace('/^#\s+(?=\S)/m', '## ', $markdown);

        $placeholders = [];
        $markdown = preg_replace_callback(self::PLACEHOLDER_RE, function ($m) use (&$placeholders) {
            $placeholders[] = trim($m[1]);
            return "\n\nMDBIMGSLOT" . (count($placeholders) - 1) . "\n\n";
        }, $markdown);

        // هر کد کوتاه یک پاراگراف جدا
        $markdown = preg_replace('/^[ \t]*(\[' . self::CODE_RE . '(?::[a-z0-9\-]+)?(?:\|\d+)?\])[ \t]*$/mi', "\n$1\n", $markdown);

        $html = $parser->text($markdown);
        $toc  = [];
        $html = self::headings($html, $toc);
        $html = self::links($html);
        $html = self::images($html);
        $html = preg_replace('#<table>(.*?)</table>#s', '<div class="table-wrap"><table>$1</table></div>', $html);
        $html = self::shortcodes($html, $preview);

        $html = preg_replace_callback('#<p>MDBIMGSLOT(\d+)</p>#', function ($m) use ($placeholders, $preview) {
            return $preview
                ? '<div class="mdb-img-todo">تصویر انتخاب نشده: ' . htmlspecialchars($placeholders[(int) $m[1]] ?? '') . '</div>'
                : '';
        }, $html);

        return ['html' => $html, 'toc' => $toc];
    }

    /** جای خالی تصاویر: [['line' => خط کامل, 'desc' => ..., 'query' => ...], ...] */
    public static function placeholders(string $markdown): array
    {
        preg_match_all(self::PLACEHOLDER_RE, $markdown, $mm, PREG_SET_ORDER);
        return array_map(fn ($m) => ['line' => trim($m[0]), 'desc' => trim($m[1]), 'query' => trim($m[2] ?? '')], $mm);
    }

    /** «توضیح | query» → [desc, query] (برای cover_slot) */
    public static function splitSlot(?string $slot): array
    {
        $parts = array_map('trim', explode('|', (string) $slot, 2));
        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    private static function headings(string $html, array &$toc): string
    {
        $n = 0;
        return preg_replace_callback('#<h([23])>(.*?)</h\1>#s', function ($m) use (&$toc, &$n) {
            $n++;
            $id   = 'h-' . $n;
            $toc[] = ['level' => (int) $m[1], 'id' => $id, 'text' => trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'))];
            return '<h' . $m[1] . ' id="' . $id . '">' . $m[2] . '</h' . $m[1] . '>';
        }, $html);
    }

    /** لینک‌های بیرونی در تب جدید */
    private static function links(string $html): string
    {
        $host = parse_url(Seo::baseUrl(), PHP_URL_HOST) ?: '';
        return preg_replace_callback('#<a href="(https?://[^"]+)"#', function ($m) use ($host) {
            $h = parse_url(html_entity_decode($m[1]), PHP_URL_HOST) ?: '';
            if ($host !== '' && ($h === $host || $h === 'www.' . $host)) {
                return $m[0];
            }
            return '<a href="' . $m[1] . '" target="_blank" rel="noopener"';
        }, $html);
    }

    /** lazy-load و تبدیل عکس دارای عنوان به figure با زیرنویس */
    private static function images(string $html): string
    {
        $html = preg_replace('#<img #', '<img loading="lazy" decoding="async" ', $html);
        return preg_replace_callback('#<p>(<img [^>]*title="([^"]*)"[^>]*>)</p>#', fn ($m) => '<figure>' . $m[1] . '<figcaption>' . $m[2] . '</figcaption></figure>', $html);
    }

    /** همه‌ی کدهای کوتاه: cta + افزونه‌ها */
    public static function handlers(): array
    {
        $h = ['cta' => fn (string $arg) => self::cta($arg)];
        foreach (Blog::extensions() as $ext) {
            foreach ($ext->shortcodes() as $name => $fn) {
                $h[strtolower($name)] = $fn;
            }
        }
        return $h;
    }

    private static function shortcodes(string $html, bool $preview): string
    {
        $handlers = self::handlers();
        return preg_replace_callback(
            '#<p>\s*\[(' . self::CODE_RE . ')(?::([a-z0-9\-]+))?(?:\|(\d+))?\]\s*</p>#i',
            function ($m) use ($handlers, $preview) {
                $name = strtolower($m[1]);
                if (!isset($handlers[$name])) {
                    return $m[0];
                }
                try {
                    return (string) $handlers[$name]($m[2] ?? '', isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null, $preview);
                } catch (\Throwable $e) {
                    return '';
                }
            },
            $html
        );
    }

    /** کادر دعوت به اقدام؛ cta در تنظیمات: ['' => ['text' => ..., 'label' => ..., 'url' => ...], 'upload' => [...]] */
    public static function cta(string $kind): string
    {
        $all = Blog::config('cta');
        $c = $all[$kind] ?? $all[''] ?? null;
        if (!$c) {
            return '';
        }
        return '<aside class="post-cta"><p>' . htmlspecialchars($c['text']) . '</p>'
             . '<a href="' . htmlspecialchars($c['url']) . '">' . htmlspecialchars($c['label']) . '</a></aside>';
    }
}
