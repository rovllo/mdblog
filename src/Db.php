<?php

namespace MdBlog;

/** کمک‌تابع‌های کوچک روی PDO بلاگ. نام جدول‌ها با {posts} و {categories} نوشته می‌شن. */
final class Db
{
    private static function sql(string $sql): string
    {
        return strtr($sql, ['{posts}' => Blog::table('posts'), '{categories}' => Blog::table('categories')]);
    }

    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = Blog::pdo()->prepare(self::sql($sql));
        $stmt->execute(array_values($params));
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public static function value(string $sql, array $params = [])
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insertId(): int
    {
        return (int) Blog::pdo()->lastInsertId();
    }

    public static function raw(string $sql): void
    {
        Blog::pdo()->exec(self::sql($sql));
    }
}
