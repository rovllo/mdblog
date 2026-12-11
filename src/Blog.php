<?php

namespace MdBlog;

/**
 * نقطه‌ی ورود mdblog.
 *
 *   MdBlog\Blog::boot(require 'blog.config.php');
 *   if (MdBlog\Blog::front()->handle($path)) exit;      // بخش عمومی
 *   MdBlog\Blog::admin()->handle();                     // پنل (فقط برای مدیر)
 *
 * همه‌ی تفاوت‌های هر سایت از طریق تنظیمات (config) و افزونه‌ها (Extension) داده می‌شه؛
 * توضیح کامل کلیدها در README.
 */
final class Blog
{
    public const VERSION = '1.1.1';

    private static ?array $config = null;
    private static ?\PDO $pdo = null;
    /** @var Extension[] */
    private static array $extensions = [];
    private static array $sources = [];

    private const DEFAULTS = [
        'pdo'              => null,
        'tables'           => ['posts' => 'posts', 'categories' => 'post_categories'],
        'url'              => '',
        'site_name'        => '',
        'title_suffix'     => '',
        'blog_path'        => '/blog',
        'blog_title'       => 'بلاگ',
        'blog_description' => '',
        'per_page'         => 12,
        'upload_dir'       => '',
        'upload_url'       => '/uploads/blog',
        'data_dir'         => '',
        'default_categories' => [],
        'is_admin'         => null,
        'admin_url'        => '/admin/blog',
        'admin_layout'     => null,
        'csrf_token'       => null,
        'front_layout'     => null,
        'og_image'         => null,
        'author'           => null,
        'publisher_id'     => null,
        'home_crumb'       => null,
        'cta'              => [],
        'conversion'       => ['label' => 'صفحه‌ی سفارش', 'patterns' => []],
        'link_phrases'     => [],
        'main_pages'       => [],
        'guide'            => ['intro' => '', 'rules' => '', 'audience_example' => '', 'filename' => 'blog-writing-guide.md'],
        'pixabay'          => ['key' => '', 'proxy' => ''],
        'theme'            => [],
        'require_images_before_publish' => true,
        'extensions'       => [],
    ];

    public static function boot(array $config): void
    {
        $c = array_replace(self::DEFAULTS, $config);
        foreach (['tables', 'conversion', 'guide', 'pixabay'] as $k) {
            $c[$k] = array_replace(self::DEFAULTS[$k], $config[$k] ?? []);
        }
        // تنظیمات ذخیره‌شده از پنل (data_dir/settings.json) بر مقدار کد اولویت دارند
        if ($c['data_dir'] !== '') {
            $saved = Settings::load((string) $c['data_dir']);
            $c['pixabay_code'] = $c['pixabay'];
            foreach (['key', 'proxy'] as $k) {
                if (isset($saved['pixabay'][$k]) && $saved['pixabay'][$k] !== '') {
                    $c['pixabay'][$k] = (string) $saved['pixabay'][$k];
                }
            }
        }
        $c['url']       = rtrim((string) $c['url'], '/');
        $c['blog_path'] = '/' . trim((string) $c['blog_path'], '/');
        $c['admin_url'] = (string) $c['admin_url'];
        if ($c['upload_dir'] === '' || $c['data_dir'] === '') {
            throw new \InvalidArgumentException('mdblog: upload_dir و data_dir لازم است.');
        }
        foreach (['tables' => ['posts', 'categories']] as $k => $keys) {
            foreach ($keys as $t) {
                if (!preg_match('/^[a-z0-9_]+$/', (string) $c[$k][$t])) {
                    throw new \InvalidArgumentException("mdblog: نام جدول نامعتبر ({$t}).");
                }
            }
        }

        self::$config = $c;
        self::$pdo = null;
        self::$extensions = array_values(array_filter($c['extensions'], fn ($e) => $e instanceof Extension));

        self::$sources = [];
        foreach (self::$extensions as $ext) {
            foreach ($ext->imageSources() as $src) {
                self::$sources[$src->key()] = $src;
            }
        }
        if (!empty($c['pixabay']['key'])) {
            $px = new Sources\Pixabay($c['pixabay']['key'], (string) $c['pixabay']['proxy'], $c['data_dir'] . '/pixabay-cache');
            self::$sources[$px->key()] = $px;
        }
    }

    public static function config(?string $key = null, $default = null)
    {
        if (self::$config === null) {
            throw new \LogicException('mdblog: اول Blog::boot() را صدا بزنید.');
        }
        return $key === null ? self::$config : (self::$config[$key] ?? $default);
    }

    public static function pdo(): \PDO
    {
        if (self::$pdo === null) {
            $p = self::config('pdo');
            $pdo = is_callable($p) ? $p() : $p;
            if (!$pdo instanceof \PDO) {
                throw new \LogicException('mdblog: کلید pdo باید PDO یا تابعی باشد که PDO برمی‌گرداند.');
            }
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            // ساعت دیتابیس هم‌سو با PHP: تاریخ انتشار با date() نوشته و با NOW() مقایسه می‌شه
            try {
                $pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (\Throwable $e) {
            }
            self::$pdo = $pdo;
            Schema::ensure();
        }
        return self::$pdo;
    }

    public static function table(string $name): string
    {
        return '`' . self::config('tables')[$name] . '`';
    }

    /** @return Extension[] */
    public static function extensions(): array
    {
        return self::$extensions;
    }

    /** @return array<string, ImageSource> */
    public static function sources(): array
    {
        return self::$sources;
    }

    public static function isAdmin(): bool
    {
        $f = self::config('is_admin');
        return is_callable($f) && (bool) $f();
    }

    /** آدرس یک عمل در پنل: adminUrl('edit', ['id' => 3]) */
    public static function adminUrl(string $action = '', array $params = []): string
    {
        $base = self::config('admin_url');
        if ($action !== '') {
            $params = ['a' => $action] + $params;
        }
        return $params ? $base . (str_contains($base, '?') ? '&' : '?') . http_build_query($params) : $base;
    }

    public static function front(): Http\Front
    {
        return new Http\Front();
    }

    public static function admin(): Http\Admin
    {
        return new Http\Admin();
    }

    /** برای نقشه‌ی سایت میزبان: [['loc' => آدرس کامل, 'lastmod' => Y-m-d], ...] */
    public static function sitemapUrls(): array
    {
        $out = [['loc' => Seo::abs(self::config('blog_path')), 'lastmod' => null]];
        foreach (Category::all() as $c) {
            if ((int) $c['post_count'] > 0) {
                $out[] = ['loc' => Seo::abs(Category::url($c)), 'lastmod' => null];
            }
        }
        foreach (Post::sitemapRows() as $p) {
            $out[] = ['loc' => Seo::abs(Post::url($p)), 'lastmod' => date('Y-m-d', strtotime($p['updated_at']))];
        }
        return $out;
    }

    /** آخرین پست‌های منتشرشده (مثلاً برای صفحه‌ی اول سایت) */
    public static function latest(int $limit = 3): array
    {
        return Post::published(1, null, $limit);
    }

    /** مسیر فایل‌های نمای پکیج */
    public static function view(string $name, array $vars = []): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . '/views/' . $name . '.php';
        return (string) ob_get_clean();
    }
}
