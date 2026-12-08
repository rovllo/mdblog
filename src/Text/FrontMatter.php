<?php

namespace MdBlog;

/**
 * خواندن بخش مشخصات (front matter) بالای فایل Markdown.
 * ─────────────────────────────────────────────────────────
 * یک زیرمجموعه‌ی ساده از YAML که برای پست‌ها کافیه:
 *
 *   ---
 *   title: عنوان پست
 *   tags: [a, b]                 ← لیست یک‌خطی
 *   related_albums:              ← لیست چندخطی
 *     - portrait-mina
 *   faq:                         ← لیستی از آبجکت‌ها
 *     - q: سؤال؟
 *       a: جواب.
 *   excerpt: |                   ← متن چندخطی
 *     خط اول
 *     خط دوم
 *   ---
 */
final class FrontMatter
{
    /**
     * @return array{0: array, 1: string} [مشخصات, بدنه‌ی Markdown]
     */
    public static function split(string $source): array
    {
        $source = preg_replace('/^\xEF\xBB\xBF/', '', $source); // BOM
        $source = str_replace(["\r\n", "\r"], "\n", $source);

        if (!preg_match('/^---[ \t]*\n(.*?)\n---[ \t]*(?:\n|$)(.*)$/s', $source, $m)) {
            return [[], $source];
        }

        return [self::parse($m[1]), ltrim($m[2], "\n")];
    }

    public static function parse(string $yaml): array
    {
        $lines  = explode("\n", $yaml);
        $data   = [];
        $count  = count($lines);
        $i      = 0;

        while ($i < $count) {
            $line = $lines[$i];
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                $i++;
                continue;
            }

            if (!preg_match('/^([A-Za-z0-9_\-]+)\s*:\s*(.*)$/u', $line, $m)) {
                $i++;
                continue;
            }

            $key   = strtolower($m[1]);
            $value = trim($m[2]);
            $i++;

            // متن چندخطی: key: |  یا  key: >
            if ($value === '|' || $value === '>') {
                $buf = [];
                while ($i < $count && (trim($lines[$i]) === '' || preg_match('/^\s+/', $lines[$i]))) {
                    $buf[] = trim($lines[$i]);
                    $i++;
                }
                $data[$key] = trim(implode($value === '|' ? "\n" : ' ', $buf));
                continue;
            }

            // لیست چندخطی
            if ($value === '') {
                $items = [];
                $current = null;
                while ($i < $count && (trim($lines[$i]) === '' || preg_match('/^\s+/', $lines[$i]))) {
                    $raw = $lines[$i];
                    $i++;
                    if (trim($raw) === '') {
                        continue;
                    }
                    if (preg_match('/^\s*-\s*(.*)$/u', $raw, $lm)) {
                        if ($current !== null) {
                            $items[] = $current;
                        }
                        $item = trim($lm[1]);
                        if (preg_match('/^([A-Za-z0-9_\-]+)\s*:\s*(.*)$/u', $item, $km)) {
                            $current = [strtolower($km[1]) => self::scalar($km[2])];
                        } else {
                            $items[] = self::scalar($item);
                            $current = null;
                        }
                    } elseif ($current !== null && preg_match('/^\s+([A-Za-z0-9_\-]+)\s*:\s*(.*)$/u', $raw, $km)) {
                        $current[strtolower($km[1])] = self::scalar($km[2]);
                    }
                }
                if ($current !== null) {
                    $items[] = $current;
                }
                $data[$key] = $items;
                continue;
            }

            $data[$key] = self::scalar($value);
        }

        return $data;
    }

    private static function scalar(string $value): mixed
    {
        $value = trim($value);

        // لیست یک‌خطی [a, b, "c"]
        if (str_starts_with($value, '[') && str_ends_with($value, ']')) {
            $inner = trim(substr($value, 1, -1));
            if ($inner === '') {
                return [];
            }
            return array_map(fn ($v) => self::unquote(trim($v)), str_getcsv($inner, ',', '"'));
        }

        // حذف کامنت انتهای خط (فقط وقتی مقدار داخل کوتیشن نیست)
        if (!preg_match('/^["\']/', $value)) {
            $value = preg_replace('/\s+#.*$/', '', $value);
        }

        return self::unquote($value);
    }

    private static function unquote(string $v): string
    {
        if (strlen($v) >= 2 && (($v[0] === '"' && str_ends_with($v, '"')) || ($v[0] === "'" && str_ends_with($v, "'")))) {
            $v = substr($v, 1, -1);
            $v = str_replace(['\\"', "''"], ['"', "'"], $v);
        }
        return $v;
    }
}
