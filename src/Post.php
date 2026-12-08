<?php

namespace MdBlog;

/**
 * پست‌های بلاگ.
 * «منتشرشده» یعنی status = published و published_at <= الان
 * (published_at آینده = انتشار زمان‌بندی‌شده).
 */
final class Post
{
    private const LIVE = "p.status = 'published' AND p.published_at <= NOW()";

    public static function url(array $post): string
    {
        return Blog::config('blog_path') . '/' . $post['slug'];
    }

    public static function isLive(array $post): bool
    {
        return ($post['status'] ?? '') === 'published'
            && !empty($post['published_at'])
            && strtotime($post['published_at']) <= time();
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM {posts} WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Db::one('
            SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM {posts} p LEFT JOIN {categories} c ON c.id = p.category_id
            WHERE p.slug = ?
        ', [$slug]);
    }

    public static function allForAdmin(): array
    {
        return Db::all('
            SELECT p.id, p.slug, p.title, p.status, p.published_at, p.updated_at, p.seo_score,
                   p.word_count, p.views, p.focus_keyword, c.name AS category_name
            FROM {posts} p LEFT JOIN {categories} c ON c.id = p.category_id
            ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
        ');
    }

    public static function published(int $page = 1, ?int $categoryId = null, ?int $perPage = null): array
    {
        $perPage ??= (int) Blog::config('per_page');
        $offset = max(0, ($page - 1) * $perPage);
        return Db::all('
            SELECT p.id, p.slug, p.title, p.excerpt, p.meta_desc, p.cover, p.cover_alt, p.published_at, p.updated_at,
                   p.reading_minutes, c.name AS category_name, c.slug AS category_slug
            FROM {posts} p LEFT JOIN {categories} c ON c.id = p.category_id
            WHERE ' . self::LIVE . ($categoryId ? ' AND p.category_id = ' . (int) $categoryId : '') . '
            ORDER BY p.published_at DESC, p.id DESC
            LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset);
    }

    public static function countPublished(?int $categoryId = null): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM {posts} p WHERE ' . self::LIVE . ($categoryId ? ' AND p.category_id = ' . (int) $categoryId : ''));
    }

    /** پست‌های مرتبط: اول هم‌دسته، بعد جدیدترین‌ها */
    public static function related(array $post, int $limit = 3): array
    {
        return Db::all('
            SELECT p.id, p.slug, p.title, p.cover, p.cover_alt, p.published_at, p.reading_minutes
            FROM {posts} p
            WHERE ' . self::LIVE . ' AND p.id <> ?
            ORDER BY (p.category_id <=> ?) DESC, p.published_at DESC
            LIMIT ' . (int) $limit, [(int) $post['id'], $post['category_id']]);
    }

    public static function allLiveBrief(): array
    {
        return Db::all('SELECT p.id, p.slug, p.title, p.focus_keyword FROM {posts} p WHERE ' . self::LIVE . ' ORDER BY p.published_at DESC');
    }

    public static function sitemapRows(): array
    {
        return Db::all('SELECT p.slug, p.updated_at FROM {posts} p WHERE ' . self::LIVE . ' ORDER BY p.published_at DESC');
    }

    public static function slugTaken(string $slug, int $exceptId = 0): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM {posts} WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }

    public static function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        Db::run('INSERT INTO {posts} (slug, title, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?)', [$data['slug'], $data['title'], 'draft', $now, $now]);
        $id = Db::insertId();
        self::update($id, $data);
        return $id;
    }

    /**
     * ذخیره‌ی فیلدها + ساخت دوباره‌ی HTML و آمار متن.
     * کلیدها: slug, title, seo_title, meta_desc, focus_keyword, excerpt, content_md, cover, cover_alt,
     * cover_slot, cover_credit, category_id, related (رشته‌ی با کاما یا آرایه), faq (آرایه), status, published_at
     */
    public static function update(int $id, array $data): void
    {
        $row = array_merge(self::find($id) ?? [], $data);

        $md     = (string) ($row['content_md'] ?? '');
        $html   = Markdown::render($md)['html'];
        $words  = PersianText::wordCount(strip_tags($html));
        $faq    = $row['faq'] ?? null;
        $faq    = is_array($faq) ? ($faq ? json_encode(array_values($faq), JSON_UNESCAPED_UNICODE) : null) : $faq;
        $rel    = $row['related'] ?? null;
        $rel    = is_array($rel) ? implode(',', array_unique(array_filter(array_map('strval', $rel), 'strlen'))) : $rel;

        $status = in_array($row['status'] ?? 'draft', ['draft', 'published'], true) ? $row['status'] : 'draft';
        $publishedAt = $row['published_at'] ?? null;
        if ($status === 'published' && empty($publishedAt)) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $n = fn ($v) => ($v === null || (is_string($v) && trim($v) === '')) ? null : trim((string) $v);

        Db::run('
            UPDATE {posts} SET
                slug = ?, title = ?, seo_title = ?, meta_desc = ?, focus_keyword = ?, excerpt = ?,
                content_md = ?, content_html = ?, cover = ?, cover_alt = ?, cover_slot = ?, cover_credit = ?,
                category_id = ?, related = ?, faq = ?, status = ?, published_at = ?, updated_at = NOW(),
                word_count = ?, reading_minutes = ?, seo_score = ?
            WHERE id = ?
        ', [
            $row['slug'], $row['title'],
            $n($row['seo_title'] ?? null), $n($row['meta_desc'] ?? null), $n($row['focus_keyword'] ?? null), $n($row['excerpt'] ?? null),
            $md, $html,
            $n($row['cover'] ?? null), $n($row['cover_alt'] ?? null), $n($row['cover_slot'] ?? null), $n($row['cover_credit'] ?? null),
            !empty($row['category_id']) ? (int) $row['category_id'] : null,
            $n($rel), $faq ?: null,
            $status, $publishedAt ?: null,
            $words, PersianText::readingMinutes($words),
            isset($row['seo_score']) ? (int) $row['seo_score'] : null,
            $id,
        ]);
    }

    public static function setScore(int $id, int $score): void
    {
        Db::run('UPDATE {posts} SET seo_score = ? WHERE id = ?', [$score, $id]);
    }

    public static function incrementViews(int $id): void
    {
        Db::run('UPDATE {posts} SET views = views + 1 WHERE id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::run('DELETE FROM {posts} WHERE id = ?', [$id]);
        $dir = self::uploadDir($id);
        if (is_dir($dir)) {
            foreach (glob($dir . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }

    public static function uploadDir(int $id): string
    {
        return rtrim(Blog::config('upload_dir'), '/') . '/' . $id;
    }

    public static function uploadUrl(int $id, string $file): string
    {
        return rtrim(Blog::config('upload_url'), '/') . '/' . $id . '/' . $file;
    }

    /** تصاویر آپلودشده‌ی پست، جدیدترین اول */
    public static function images(int $id): array
    {
        $files = glob(self::uploadDir($id) . '/*.webp') ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        return array_map(fn ($f) => ['name' => basename($f), 'url' => self::uploadUrl($id, basename($f))], $files);
    }

    public static function faqList(array $post): array
    {
        $faq = json_decode((string) ($post['faq'] ?? ''), true);
        if (!is_array($faq)) {
            return [];
        }
        return array_values(array_filter($faq, fn ($f) => is_array($f) && trim($f['q'] ?? '') !== '' && trim($f['a'] ?? '') !== ''));
    }

    /** مقدارهای «مرتبط» (شناسه‌ی محصول، slug آلبوم، ...) */
    public static function relatedValues(array $post): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) ($post['related'] ?? ''))), 'strlen'));
    }
}
