<?php

namespace MdBlog;

/**
 * ساخت و به‌روزرسانی جدول‌های بلاگ — خودکار، با اولین اتصال به دیتابیس.
 * با جدول‌های قدیمی نوریک و روشنا سازگاره: ستون‌های جدید اضافه و داده‌ها منتقل می‌شن،
 * ستون‌های قدیمی (related_products / related_albums) دست نمی‌خورن.
 * نتیجه با یک فایل نشانه در data_dir ثبت می‌شه تا هر درخواست دوباره بررسی نکنه.
 */
final class Schema
{
    public const VERSION = 1;

    public static function ensure(): void
    {
        $t = Blog::config('tables');
        $flag = rtrim(Blog::config('data_dir'), '/') . '/.mdblog-schema-v' . self::VERSION . '-' . $t['posts'];
        if (is_file($flag)) {
            return;
        }
        self::migrate();
        if (!is_dir(dirname($flag))) {
            @mkdir(dirname($flag), 0775, true);
        }
        @file_put_contents($flag, date('c'));
    }

    public static function migrate(): void
    {
        $pdo = Blog::pdo();
        $created = !self::tableExists(Blog::config('tables')['categories']);

        Db::raw("
            CREATE TABLE IF NOT EXISTS {categories} (
                `id`          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `slug`        VARCHAR(120) NOT NULL,
                `name`        VARCHAR(150) NOT NULL,
                `description` TEXT NULL,
                `sort_order`  INT NOT NULL DEFAULT 0,
                UNIQUE KEY `uniq_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        Db::raw("
            CREATE TABLE IF NOT EXISTS {posts} (
                `id`              INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `slug`            VARCHAR(120) NOT NULL,
                `title`           VARCHAR(255) NOT NULL,
                `seo_title`       VARCHAR(255) NULL,
                `meta_desc`       VARCHAR(400) NULL,
                `focus_keyword`   VARCHAR(150) NULL,
                `excerpt`         TEXT NULL,
                `content_md`      LONGTEXT NULL,
                `content_html`    LONGTEXT NULL,
                `cover`           VARCHAR(255) NULL,
                `cover_alt`       VARCHAR(255) NULL,
                `cover_slot`      VARCHAR(500) NULL,
                `cover_credit`    VARCHAR(255) NULL,
                `category_id`     INT NULL,
                `related`         VARCHAR(500) NULL,
                `faq`             TEXT NULL,
                `status`          ENUM('draft','published') NOT NULL DEFAULT 'draft',
                `published_at`    DATETIME NULL,
                `created_at`      DATETIME NOT NULL,
                `updated_at`      DATETIME NOT NULL,
                `word_count`      INT NOT NULL DEFAULT 0,
                `reading_minutes` INT NOT NULL DEFAULT 1,
                `seo_score`       INT NULL,
                `views`           INT NOT NULL DEFAULT 0,
                UNIQUE KEY `uniq_slug` (`slug`),
                KEY `idx_status_date` (`status`, `published_at`),
                KEY `idx_category` (`category_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // جدول‌های قدیمی: ستون‌های تازه
        $posts = Blog::config('tables')['posts'];
        foreach ([
            'cover_slot'   => "VARCHAR(500) NULL AFTER `cover_alt`",
            'cover_credit' => "VARCHAR(255) NULL AFTER `cover_alt`",
            'related'      => "VARCHAR(500) NULL AFTER `category_id`",
        ] as $col => $def) {
            if (!self::columnExists($posts, $col)) {
                Db::raw("ALTER TABLE {posts} ADD `{$col}` {$def}");
            }
        }
        // انتقال «مرتبط‌ها» از ستون‌های قدیمی هر سایت
        foreach (['related_products', 'related_albums'] as $old) {
            if (self::columnExists($posts, $old)) {
                Db::raw("UPDATE {posts} SET `related` = `{$old}` WHERE (`related` IS NULL OR `related` = '') AND `{$old}` IS NOT NULL AND `{$old}` <> ''");
            }
        }

        if ($created) {
            $stmt = $pdo->prepare('INSERT IGNORE INTO ' . Blog::table('categories') . ' (slug, name, sort_order) VALUES (?, ?, ?)');
            foreach (array_values(Blog::config('default_categories')) as $i => $c) {
                $stmt->execute([$c[0], $c[1], $i + 1]);
            }
        }
    }

    private static function tableExists(string $table): bool
    {
        $stmt = Blog::pdo()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $stmt->execute([$table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function columnExists(string $table, string $column): bool
    {
        $stmt = Blog::pdo()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
