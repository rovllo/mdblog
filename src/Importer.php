<?php

namespace MdBlog;

/**
 * وارد کردن پست از فایل Markdown (+ تصاویر همراهش).
 * ─────────────────────────────────────────────────────────
 * - مشخصات از front matter خونده می‌شه (راهنما: پنل ← بلاگ ← راهنمای نوشتن)
 * - تصاویر به WebP تبدیل و در uploads/blog/{id}/ ذخیره می‌شن
 * - ارجاع‌های نسبی در متن (مثل ![...](image-1.jpg)) به آدرس واقعی تبدیل می‌شن
 * - اگه پستی با همین slug وجود داشته باشه، همون به‌روزرسانی می‌شه
 * - پست همیشه به‌صورت پیش‌نویس وارد می‌شه، مگه این‌که publish = true باشه
 * - جای خالی تصاویر ([image: ...]) دست‌نخورده می‌مونن تا در ویرایشگر پر بشن
 */
final class Importer
{
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * @param array $images  آرایه‌ی ['name' => ..., 'tmp_name' => ...]
     * @return array{id:int, created:bool, warnings:string[]}
     */
    public static function import(string $source, array $images = [], bool $publish = false, ?int $targetId = null): array
    {
        [$meta, $body] = FrontMatter::split($source);
        $warnings = [];

        $title = trim((string) ($meta['title'] ?? ''));
        if ($title === '' && preg_match('/^#\s+(.+)$/m', $body, $h)) {
            // اگه title نبود، اولین تیتر # رو عنوان بگیر و از متن حذفش کن
            $title = trim($h[1]);
            $body  = preg_replace('/^#\s+.+\n?/m', '', $body, 1);
        }
        if ($title === '') {
            throw new \RuntimeException('فایل عنوان (title) نداره.');
        }

        $slug = Seo::normalizeSlug((string) ($meta['slug'] ?? ''));
        if (!Seo::isValidSlug($slug)) {
            $slug = 'post-' . date('ymd-His');
            $warnings[] = 'slug معتبر در فایل نبود؛ آدرس موقت «' . $slug . '» گذاشته شد. حتماً یک آدرس انگلیسی توصیفی بنویس.';
        }

        $existing = $targetId ? Post::find($targetId) : Post::findBySlug($slug);
        if ($targetId && !$existing) {
            throw new \RuntimeException('پست مقصد پیدا نشد.');
        }
        if ($existing && $targetId && $existing['slug'] !== $slug && Post::slugTaken($slug, (int) $existing['id'])) {
            $warnings[] = 'slug فایل برای پست دیگه‌ای استفاده شده؛ آدرس فعلی پست حفظ شد.';
            $slug = $existing['slug'];
        }

        $created = !$existing;
        $id = $existing ? (int) $existing['id'] : Post::create(['slug' => $slug, 'title' => $title]);
        if ($existing && !$targetId) {
            $warnings[] = 'پستی با همین آدرس وجود داشت و به‌روزرسانی شد.';
        }

        // ───── تصاویر ─────
        $map = self::storeImages($id, $images, $warnings);
        // تصاویری که قبلاً برای همین پست آپلود شدن هم قابل ارجاع‌ان (برای آپلود دوباره‌ی فقط md)
        foreach (Post::images($id) as $img) {
            $base = pathinfo($img['name'], PATHINFO_FILENAME);
            $map[$base] ??= $img['url'];
        }
        $resolve = function (string $src) use ($map): ?string {
            $key  = strtolower(basename($src));
            $stem = pathinfo($key, PATHINFO_FILENAME);
            return $map[$key] ?? $map[$stem] ?? $map[Seo::normalizeSlug($stem)] ?? null;
        };

        $body = preg_replace_callback('/!\[([^\]]*)\]\(\s*([^)\s]+)(\s+"[^"]*")?\s*\)/u', function ($m) use ($resolve, &$warnings) {
            $src = $m[2];
            if (preg_match('#^(https?:)?//#', $src) || str_starts_with($src, '/')) {
                return $m[0];
            }
            $url = $resolve($src);
            if (!$url) {
                $warnings[] = "تصویر «{$src}» در متن هست ولی آپلود نشده.";
                return $m[0];
            }
            return '![' . $m[1] . '](' . $url . ($m[3] ?? '') . ')';
        }, $body);

        // ───── کاور ─────
        $cover = $existing['cover'] ?? null;
        if (!empty($meta['cover'])) {
            $cover = $resolve((string) $meta['cover']);
            if (!$cover) {
                $warnings[] = 'تصویر کاور «' . $meta['cover'] . '» آپلود نشده.';
                $cover = $existing['cover'] ?? null;
            }
        }

        // ───── دسته ─────
        $categoryId = $existing['category_id'] ?? null;
        if (!empty($meta['category'])) {
            $cat = Category::findByKey((string) $meta['category']);
            if ($cat) {
                $categoryId = (int) $cat['id'];
            } else {
                $warnings[] = 'دسته‌ی «' . $meta['category'] . '» پیدا نشد.';
            }
        }

        // ───── مرتبط‌ها (محصولات، آلبوم‌ها، ... — بسته به افزونه) ─────
        $related = Post::relatedValues($existing ?? []);
        $spec = self::relatedSpec();
        if ($spec && (isset($meta[$spec['key']]) || isset($meta['related']))) {
            $related = [];
            foreach ((array) ($meta[$spec['key']] ?? $meta['related']) as $token) {
                $token = trim((string) $token);
                if ($token === '') {
                    continue;
                }
                $v = ($spec['resolve'])($token);
                if ($v !== null && $v !== '') {
                    $related[] = (string) $v;
                } else {
                    $warnings[] = "«{$token}» در {$spec['label']} پیدا نشد.";
                }
            }
        }

        // ───── FAQ ─────
        $faq = [];
        foreach ((array) ($meta['faq'] ?? []) as $item) {
            if (is_array($item) && trim($item['q'] ?? '') !== '' && trim($item['a'] ?? '') !== '') {
                $faq[] = ['q' => trim($item['q']), 'a' => trim($item['a'])];
            }
        }

        $todo = count(Markdown::placeholders($body));
        if ($todo) {
            $warnings[] = "{$todo} جای خالی تصویر در متن هست؛ در ویرایشگر برای هر کدوم تصویر انتخاب کن.";
        }

        $publishedAt = $existing['published_at'] ?? null;
        if (!empty($meta['date']) && ($ts = strtotime((string) $meta['date']))) {
            $publishedAt = date('Y-m-d H:i:s', $ts);
        }

        $data = [
            'slug'          => $slug,
            'title'         => $title,
            'seo_title'     => $meta['seo_title'] ?? null,
            'meta_desc'     => $meta['description'] ?? ($meta['meta_desc'] ?? null),
            'focus_keyword' => $meta['focus_keyword'] ?? ($meta['keyword'] ?? null),
            'excerpt'       => $meta['excerpt'] ?? null,
            'content_md'    => trim($body) . "\n",
            'cover'         => $cover,
            'cover_alt'     => $meta['cover_alt'] ?? ($existing['cover_alt'] ?? null),
            'cover_credit'  => $cover !== ($existing['cover'] ?? null) ? null : ($existing['cover_credit'] ?? null),
            'cover_slot'    => $existing['cover_slot'] ?? null,
            'category_id'   => $categoryId,
            'related'       => $related,
            'faq'           => $faq,
            'status'        => $publish ? 'published' : ($existing['status'] ?? 'draft'),
            'published_at'  => $publishedAt,
        ];

        foreach (Blog::extensions() as $ext) {
            $ext->importMeta($meta, $data, $warnings, $id);
        }

        // کاور پیشنهادی (cover_slot: «توضیح | english query») تا وقتی عکس واقعی انتخاب بشه
        if (!empty($data['cover'])) {
            $data['cover_slot'] = null;
        } elseif (!empty($meta['cover_slot'])) {
            $data['cover_slot'] = trim((string) $meta['cover_slot']);
            $warnings[] = 'کاور هنوز انتخاب نشده؛ از ویرایشگر برای «' . Markdown::splitSlot($data['cover_slot'])[0] . '» عکس انتخاب کن.';
        }
        if (empty($data['cover_alt']) && !empty($data['cover_slot'])) {
            $data['cover_alt'] = Markdown::splitSlot($data['cover_slot'])[0];
        }

        Post::update($id, $data);

        $analysis = SeoAnalyzer::analyze(Post::find($id));
        Post::setScore($id, $analysis['score']);

        return ['id' => $id, 'created' => $created, 'warnings' => array_values(array_unique($warnings))];
    }

    /**
     * ذخیره‌ی تصاویر آپلودی پست به WebP.
     * @return array<string, string> نگاشت اسم فایل اصلی (و بدون پسوند) → آدرس وب
     */
    public static function storeImages(int $postId, array $images, array &$warnings): array
    {
        $map = [];
        $dir = Post::uploadDir($postId);
        foreach ($images as $img) {
            $name = (string) ($img['name'] ?? '');
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, self::IMAGE_EXT, true) || !is_file($img['tmp_name'] ?? '')) {
                if ($name !== '') {
                    $warnings[] = "فایل «{$name}» تصویر معتبر نیست.";
                }
                continue;
            }
            $base = Seo::normalizeSlug(pathinfo($name, PATHINFO_FILENAME)) ?: 'image-' . substr(md5($name), 0, 6);
            $file = $base . '.webp';
            if (!Image::toWebp($img['tmp_name'], $dir . '/' . $file, 82, 1600)) {
                $warnings[] = "تبدیل تصویر «{$name}» ناموفق بود.";
                continue;
            }
            $url = Post::uploadUrl($postId, $file);
            $map[strtolower($name)] = $url;
            $map[strtolower(pathinfo($name, PATHINFO_FILENAME))] = $url;
        }
        return $map;
    }

    /** تعریف «مرتبط‌ها» از اولین افزونه‌ای که داره */
    public static function relatedSpec(): ?array
    {
        foreach (Blog::extensions() as $ext) {
            if ($r = $ext->related()) {
                return $r;
            }
        }
        return null;
    }
}
