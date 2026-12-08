<?php

namespace MdBlog;

final class Category
{
    public static function all(): array
    {
        return Db::all("
            SELECT c.*, (SELECT COUNT(*) FROM {posts} p WHERE p.category_id = c.id AND p.status = 'published' AND p.published_at <= NOW()) AS post_count
            FROM {categories} c ORDER BY c.sort_order ASC, c.id ASC
        ");
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM {categories} WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Db::one('SELECT * FROM {categories} WHERE slug = ?', [$slug]);
    }

    /** با slug یا نام فارسی */
    public static function findByKey(string $key): ?array
    {
        $c = self::findBySlug(Seo::normalizeSlug($key));
        if ($c) {
            return $c;
        }
        foreach (self::all() as $row) {
            if (PersianText::normalize($row['name']) === PersianText::normalize($key)) {
                return $row;
            }
        }
        return null;
    }

    public static function url(array $c): string
    {
        return Blog::config('blog_path') . '/category/' . $c['slug'];
    }

    public static function save(?int $id, string $slug, string $name, string $description): void
    {
        if ($id) {
            Db::run('UPDATE {categories} SET slug = ?, name = ?, description = ? WHERE id = ?', [$slug, $name, $description, $id]);
        } else {
            Db::run('INSERT INTO {categories} (slug, name, description, sort_order) VALUES (?, ?, ?, 99)', [$slug, $name, $description]);
        }
    }

    public static function delete(int $id): void
    {
        Db::run('UPDATE {posts} SET category_id = NULL WHERE category_id = ?', [$id]);
        Db::run('DELETE FROM {categories} WHERE id = ?', [$id]);
    }

    public static function slugTaken(string $slug, int $exceptId = 0): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM {categories} WHERE slug = ? AND id <> ?', [$slug, $exceptId]) > 0;
    }
}
