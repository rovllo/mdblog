<?php

namespace MdBlog\Http;

use MdBlog\Blog;
use MdBlog\Category;
use MdBlog\Csrf;
use MdBlog\Image;
use MdBlog\Importer;
use MdBlog\Markdown;
use MdBlog\Post;
use MdBlog\Seo;
use MdBlog\SeoAnalyzer;
use MdBlog\Settings;
use MdBlog\WritingGuide;

/**
 * پنل مدیریت بلاگ — همه‌ی عمل‌ها از یک آدرس (admin_url) با پارامتر a:
 *
 *   GET   (خالی)          لیست پست‌ها + آپلود فایل md
 *   GET   edit&id=        ویرایشگر
 *   GET   categories      دسته‌ها
 *   GET   settings        تنظیمات (کلید Pixabay و پراکسی)
 *   GET   guide           راهنمای نوشتن (guide_download برای فایل)
 *   GET   export&id=      خروجی md پست
 *   GET   thumb&src=&u=   تصویر کوچک از طریق سرور (برای منابعی مثل Pixabay)
 *   POST  import | new | save | reimport | delete | cat_save | cat_delete | settings_save
 *   POST  analyze | images | image_delete | img_search | img_pick   (AJAX، JSON)
 *
 * صفحه‌ها به‌صورت تکه HTML به admin_layout سایت داده می‌شن تا داخل منو و ظاهر پنل خود سایت نمایش داده بشن.
 */
final class Admin
{
    private const AJAX = ['analyze', 'images', 'image_delete', 'img_search', 'img_pick'];

    public static function thumbUrl(string $source, string $ref): string
    {
        return Blog::adminUrl('thumb', ['src' => $source, 'u' => $ref]);
    }

    public function handle(): void
    {
        $a  = (string) ($_GET['a'] ?? $_POST['a'] ?? '');
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

        if (!Blog::isAdmin()) {
            http_response_code(403);
            in_array($a, self::AJAX, true) ? $this->json(['error' => 'دسترسی ندارید.'], 403) : print('دسترسی ندارید.');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::valid()) {
                if (in_array($a, self::AJAX, true)) {
                    $this->json(['error' => 'توکن امنیتی نامعتبر است؛ صفحه را تازه کنید.'], 403);
                }
                $this->flash('err', 'توکن امنیتی نامعتبر بود؛ دوباره امتحان کن.');
                $this->redirect(Blog::adminUrl());
            }
            $this->post($a, $id);
            return;
        }

        match ($a) {
            'edit'           => $this->edit($id),
            'categories'     => $this->categories(),
            'settings'       => $this->settings(),
            'guide'          => $this->guide(),
            'guide_download' => $this->download(WritingGuide::markdown(), (string) Blog::config('guide')['filename']),
            'export'         => $this->export($id),
            'thumb'          => $this->thumb(),
            default          => $this->index(),
        };
    }

    // ───────────────────────── صفحه‌ها ─────────────────────────

    private function index(): void
    {
        $this->page('بلاگ', 'admin/list', [
            'posts'   => Post::allForAdmin(),
            'sources' => Blog::sources(),
        ]);
    }

    private function edit(int $id): void
    {
        $post = Post::find($id);
        if (!$post) {
            $this->redirect(Blog::adminUrl());
        }
        $spec = Importer::relatedSpec();
        $this->page('ویرایش پست', 'admin/edit', [
            'post'       => $post,
            'analysis'   => SeoAnalyzer::analyze($post),
            'categories' => Category::all(),
            'images'     => Post::images($id),
            'faqText'    => self::faqToText(Post::faqList($post)),
            'spec'       => $spec,
            'relOptions' => $spec ? (array) ($spec['options'])() : [],
            'related'    => Post::relatedValues($post),
            'sources'    => array_map(fn ($s) => ['key' => $s->key(), 'label' => $s->label(), 'hint' => $s->hint(), 'query' => $s->prefersQuery()], array_values(Blog::sources())),
            'codes'      => array_keys(Markdown::handlers()),
        ]);
    }

    private function categories(): void
    {
        $this->page('دسته‌های بلاگ', 'admin/categories', ['categories' => Category::all()]);
    }

    private function settings(): void
    {
        $saved = Settings::load((string) Blog::config('data_dir'));
        $this->page('تنظیمات بلاگ', 'admin/settings', [
            'px'       => Blog::config('pixabay'),
            'pxSaved'  => $saved['pixabay'] ?? [],
            'pxCode'   => Blog::config('pixabay_code', []),
            'writable' => is_writable((string) Blog::config('data_dir')),
        ]);
    }

    private function guide(): void
    {
        $pd = new \MdBlog\Parsedown();
        $pd->setMarkupEscaped(true);
        $md = WritingGuide::markdown();
        $this->page('راهنمای نوشتن برای هوش مصنوعی', 'admin/guide', ['guide' => $md, 'rendered' => $pd->text($md)]);
    }

    private function export(int $id): void
    {
        $post = Post::find($id);
        if (!$post) {
            $this->redirect(Blog::adminUrl());
        }
        $cat = $post['category_id'] ? Category::find((int) $post['category_id']) : null;
        $q = fn ($v) => '"' . str_replace('"', '\\"', (string) $v) . '"';
        $out = "---\n";
        $out .= 'title: ' . $q($post['title']) . "\n";
        $out .= 'slug: ' . $post['slug'] . "\n";
        if ($post['seo_title'])     $out .= 'seo_title: ' . $q($post['seo_title']) . "\n";
        if ($post['meta_desc'])     $out .= 'description: ' . $q($post['meta_desc']) . "\n";
        if ($post['focus_keyword']) $out .= 'focus_keyword: ' . $q($post['focus_keyword']) . "\n";
        if ($cat)                   $out .= 'category: ' . $cat['slug'] . "\n";
        if ($post['excerpt'])       $out .= 'excerpt: ' . $q($post['excerpt']) . "\n";
        if ($post['cover_alt'])     $out .= 'cover_alt: ' . $q($post['cover_alt']) . "\n";
        if (empty($post['cover']) && !empty($post['cover_slot'])) $out .= 'cover_slot: ' . $q($post['cover_slot']) . "\n";
        $spec = Importer::relatedSpec();
        if ($spec && ($rel = Post::relatedValues($post))) {
            $out .= $spec['key'] . ': [' . implode(', ', $rel) . "]\n";
        }
        if ($faq = Post::faqList($post)) {
            $out .= "faq:\n";
            foreach ($faq as $f) {
                $out .= '  - q: ' . $q($f['q']) . "\n    a: " . $q($f['a']) . "\n";
            }
        }
        $this->download($out . "---\n\n" . $post['content_md'], $post['slug'] . '.md');
    }

    private function thumb(): void
    {
        $src = Blog::sources()[(string) ($_GET['src'] ?? '')] ?? null;
        try {
            $img = $src ? $src->thumb((string) ($_GET['u'] ?? '')) : null;
        } catch (\Throwable $e) {
            $img = null;
        }
        if ($img === null) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: image/jpeg');
        header('Cache-Control: private, max-age=86400');
        echo $img;
        exit;
    }

    // ───────────────────────── عمل‌ها (POST) ─────────────────────────

    private function post(string $a, int $id): void
    {
        $post = $id ? Post::find($id) : null;
        $needsPost = !in_array($a, ['import', 'new', 'cat_save', 'cat_delete', 'settings_save', 'settings_test'], true);
        if ($needsPost && !$post) {
            in_array($a, self::AJAX, true) ? $this->json(['error' => 'پست پیدا نشد.'], 404) : $this->redirect(Blog::adminUrl());
        }
        $edit = Blog::adminUrl('edit', ['id' => $id]);

        switch ($a) {
            case 'import':
                $md = $this->uploadedMarkdown('md_file');
                if ($md === null) {
                    $this->flash('err', 'فایل Markdown (پسوند .md) انتخاب نشده یا خالیه.');
                    $this->redirect(Blog::adminUrl());
                }
                try {
                    $r = Importer::import($md, $this->uploadedImages('images'), !empty($_POST['publish']));
                } catch (\Throwable $e) {
                    $this->flash('err', 'وارد کردن فایل ناموفق بود: ' . $e->getMessage());
                    $this->redirect(Blog::adminUrl());
                }
                $this->flash('ok', $r['created'] ? 'پست ساخته شد. قبل از انتشار، تصاویر و تحلیل سئو رو چک کن.' : 'پست به‌روزرسانی شد.', $r['warnings']);
                $this->redirect(Blog::adminUrl('edit', ['id' => $r['id']]));

            case 'new':
                $newId = Post::create(['slug' => 'draft-' . date('ymd-His'), 'title' => 'پست جدید', 'content_md' => "مقدمه‌ی پست...\n\n## اولین زیرتیتر\n\nمتن...\n"]);
                $this->redirect(Blog::adminUrl('edit', ['id' => $newId]));

            case 'reimport':
                $md = $this->uploadedMarkdown('md_file');
                if ($md === null) {
                    $this->flash('err', 'فایل Markdown انتخاب نشده.');
                } else {
                    try {
                        $r = Importer::import($md, $this->uploadedImages('images'), false, $id);
                        $this->flash('ok', 'متن پست از فایل جدید جایگزین شد.', $r['warnings']);
                    } catch (\Throwable $e) {
                        $this->flash('err', 'وارد کردن فایل ناموفق بود: ' . $e->getMessage());
                    }
                }
                $this->redirect($edit);

            case 'delete':
                Post::delete($id);
                $this->flash('ok', 'پست حذف شد.');
                $this->redirect(Blog::adminUrl());

            case 'analyze':
                $this->json(SeoAnalyzer::analyze(['id' => $id] + $this->formData($post) + $post));

            case 'images':
                $w = [];
                Importer::storeImages($id, $this->uploadedImages('images'), $w);
                $this->json(['images' => Post::images($id), 'warnings' => $w]);

            case 'image_delete':
                $name = basename((string) ($_POST['name'] ?? ''));
                $file = Post::uploadDir($id) . '/' . $name;
                if ($name !== '' && str_ends_with($name, '.webp') && is_file($file)) {
                    @unlink($file);
                }
                $this->json(['images' => Post::images($id)]);

            case 'img_search':
                $src = Blog::sources()[(string) ($_POST['src'] ?? '')] ?? null;
                if (!$src) {
                    $this->json(['error' => 'منبع تصویر نامعتبر است.'], 400);
                }
                try {
                    $this->json($src->search(trim((string) ($_POST['q'] ?? '')), max(1, (int) ($_POST['page'] ?? 1)), (string) ($_POST['orientation'] ?? 'all')));
                } catch (\Throwable $e) {
                    $this->json(['error' => $e->getMessage()], 502);
                }

            case 'img_pick':
                $src = Blog::sources()[(string) ($_POST['src'] ?? '')] ?? null;
                $hit = json_decode((string) ($_POST['hit'] ?? ''), true);
                if (!$src || !is_array($hit)) {
                    $this->json(['error' => 'درخواست نامعتبر است.'], 400);
                }
                $alt = trim(mb_substr(strip_tags((string) ($_POST['alt'] ?? '')), 0, 200));
                $target = ($_POST['target'] ?? '') === 'cover' ? 'cover' : 'inline';
                try {
                    $r = $src->pick($hit, $id, $alt, $target);
                } catch (\Throwable $e) {
                    $this->json(['error' => $e->getMessage()], 502);
                }
                if ($target === 'cover' && !empty($r['cover'])) {
                    Post::update($id, ['cover' => $r['cover'], 'cover_credit' => $r['credit'] ?? null, 'cover_slot' => null,
                        'cover_alt' => $post['cover_alt'] ?: ($r['alt'] ?? $alt)]);
                }
                $this->json($r + ['images' => Post::images($id)]);

            case 'cat_save':
                $cid  = (int) ($_POST['cat_id'] ?? 0) ?: null;
                $name = trim((string) ($_POST['name'] ?? ''));
                $slug = Seo::normalizeSlug((string) ($_POST['slug'] ?? ''));
                if ($name === '' || !Seo::isValidSlug($slug)) {
                    $this->flash('err', 'نام و آدرس انگلیسی معتبر لازمه.');
                } elseif (Category::slugTaken($slug, (int) $cid)) {
                    $this->flash('err', 'این آدرس برای دسته‌ی دیگه‌ای استفاده شده.');
                } else {
                    Category::save($cid, $slug, $name, trim((string) ($_POST['description'] ?? '')));
                    $this->flash('ok', 'دسته ذخیره شد.');
                }
                $this->redirect(Blog::adminUrl('categories'));

            case 'settings_save':
                $back = Blog::adminUrl('settings');
                $old  = Settings::load((string) Blog::config('data_dir'))['pixabay'] ?? [];
                $key  = trim((string) ($_POST['px_key'] ?? ''));
                $proxy = trim((string) ($_POST['px_proxy'] ?? ''));
                if (!empty($_POST['px_clear'])) {
                    $key = '';
                } elseif ($key === '') {
                    $key = (string) ($old['key'] ?? '');   // فیلد خالی = کلید قبلی بمونه
                }
                if ($key !== '' && !preg_match('/^[A-Za-z0-9\-]{10,80}$/', $key)) {
                    $this->flash('err', 'کلید API معتبر به نظر نمی‌رسه.');
                    $this->redirect($back);
                }
                if ($proxy !== '' && !preg_match('#^(socks5h?|socks4a?|https?)://[^\s]+$#i', $proxy)) {
                    $this->flash('err', 'آدرس پراکسی باید مثل socks5h://127.0.0.1:1080 باشه.');
                    $this->redirect($back);
                }
                if (!Settings::save((string) Blog::config('data_dir'), ['pixabay' => ['key' => $key, 'proxy' => $proxy]])) {
                    $this->flash('err', 'ذخیره نشد؛ پوشه‌ی data_dir قابل نوشتن نیست.');
                    $this->redirect($back);
                }
                $this->flash('ok', 'تنظیمات ذخیره شد.');
                $this->redirect($back);

            case 'settings_test':
                $src = Blog::sources()['pixabay'] ?? null;
                if (!$src) {
                    $this->flash('err', 'اول کلید Pixabay رو ذخیره کن.');
                } else {
                    try {
                        $r = $src->search('nature', 1, 'all');
                        $this->flash('ok', 'اتصال به Pixabay برقراره (' . count($r['hits'] ?? []) . ' نتیجه).');
                    } catch (\Throwable $e) {
                        $this->flash('err', $e->getMessage());
                    }
                }
                $this->redirect(Blog::adminUrl('settings'));

            case 'cat_delete':
                Category::delete((int) ($_POST['cat_id'] ?? 0));
                $this->flash('ok', 'دسته حذف شد؛ پست‌هاش بدون دسته شدن.');
                $this->redirect(Blog::adminUrl('categories'));

            default: // save / publish / unpublish
                $this->save($post);
        }
    }

    private function save(array $post): void
    {
        $id = (int) $post['id'];
        $data = $this->formData($post);
        $warnings = [];

        if (!Seo::isValidSlug($data['slug'])) {
            $warnings[] = 'آدرس انگلیسی نامعتبر بود؛ آدرس قبلی حفظ شد.';
            $data['slug'] = $post['slug'];
        } elseif (Post::slugTaken($data['slug'], $id)) {
            $warnings[] = 'این آدرس برای پست دیگه‌ای استفاده شده؛ آدرس قبلی حفظ شد.';
            $data['slug'] = $post['slug'];
        }

        if (!empty($_FILES['cover_file']['tmp_name']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $file = 'cover-' . substr(md5(uniqid('', true)), 0, 6) . '.webp';
            if (Image::toWebp($_FILES['cover_file']['tmp_name'], Post::uploadDir($id) . '/' . $file, 82, 1600)) {
                $data['cover'] = Post::uploadUrl($id, $file);
                $data['cover_credit'] = null;
                $data['cover_slot'] = null;
            } else {
                $warnings[] = 'تصویر کاور پردازش نشد.';
            }
        }
        if (!empty($_POST['remove_cover'])) {
            $data['cover'] = null;
            $data['cover_credit'] = null;
        }

        $do = (string) ($_POST['do'] ?? 'save');
        $open = count(Markdown::placeholders($data['content_md']));
        if ($do === 'publish' && $open && Blog::config('require_images_before_publish')) {
            $warnings[] = "{$open} جای خالی تصویر هنوز پر نشده؛ اول برای همه تصویر انتخاب کن، بعد منتشر کن. تغییرات ذخیره شد.";
            $do = 'save';
        }
        if ($do === 'publish') {
            $data['status'] = 'published';
        } elseif ($do === 'unpublish') {
            $data['status'] = 'draft';
        }

        Post::update($id, $data);
        $fresh = Post::find($id);
        Post::setScore($id, SeoAnalyzer::analyze($fresh)['score']);

        $msg = match ($do) {
            'publish'   => Post::isLive($fresh) ? 'پست منتشر شد.' : 'پست برای انتشار در تاریخ تعیین‌شده زمان‌بندی شد.',
            'unpublish' => 'پست به پیش‌نویس برگشت.',
            default     => 'تغییرات ذخیره شد.',
        };
        $this->flash($warnings ? 'warn' : 'ok', $msg, $warnings);
        $this->redirect(Blog::adminUrl('edit', ['id' => $id]));
    }

    // ───────────────────────── کمکی‌ها ─────────────────────────

    private function formData(array $post): array
    {
        $p = fn ($k, $d = '') => (string) ($_POST[$k] ?? $d);
        $publishedAt = trim($p('published_at'));
        $ts = $publishedAt !== '' ? strtotime(str_replace('T', ' ', $publishedAt)) : false;
        $related = array_values(array_unique(array_filter(array_map(
            fn ($v) => preg_replace('/[^\p{L}\p{N}_\-]/u', '', (string) $v),
            (array) ($_POST['related'] ?? [])
        ), 'strlen')));

        return [
            'title'         => trim($p('title', $post['title'])) ?: $post['title'],
            'slug'          => Seo::normalizeSlug($p('slug', $post['slug'])),
            'seo_title'     => trim($p('seo_title')),
            'meta_desc'     => trim(preg_replace('/\s+/u', ' ', $p('meta_desc'))),
            'focus_keyword' => trim($p('focus_keyword')),
            'excerpt'       => trim($p('excerpt')),
            'content_md'    => str_replace("\r\n", "\n", $p('content_md', $post['content_md'] ?? '')),
            'cover_alt'     => trim($p('cover_alt')),
            'category_id'   => (int) $p('category_id', '0') ?: null,
            'related'       => $related,
            'faq'           => self::textToFaq($p('faq_text')),
            'published_at'  => $ts ? date('Y-m-d H:i:s', $ts) : ($post['published_at'] ?? null),
        ];
    }

    public static function textToFaq(string $text): array
    {
        $out = [];
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $text))) as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), 'strlen'));
            if (count($lines) >= 2) {
                $out[] = ['q' => $lines[0], 'a' => implode(' ', array_slice($lines, 1))];
            }
        }
        return $out;
    }

    public static function faqToText(array $faq): string
    {
        return implode("\n\n", array_map(fn ($f) => $f['q'] . "\n" . $f['a'], $faq));
    }

    private function uploadedMarkdown(string $field): ?string
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['md', 'markdown', 'txt'], true) || $f['size'] > 2 * 1024 * 1024) {
            return null;
        }
        $content = (string) file_get_contents($f['tmp_name']);
        return trim($content) === '' ? null : $content;
    }

    private function uploadedImages(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || !is_array($f['name'])) {
            return [];
        }
        $out = [];
        foreach ($f['name'] as $i => $name) {
            if ($f['error'][$i] === UPLOAD_ERR_OK) {
                $out[] = ['name' => $name, 'tmp_name' => $f['tmp_name'][$i]];
            }
        }
        return $out;
    }

    private function page(string $title, string $view, array $vars): void
    {
        $flash = $_SESSION['mdblog_flash'] ?? null;
        unset($_SESSION['mdblog_flash']);
        $html = Blog::view('admin/_style') . Blog::view('admin/_flash', ['flash' => $flash]) . Blog::view($view, $vars);
        $layout = Blog::config('admin_layout');
        if (!is_callable($layout)) {
            throw new \LogicException('mdblog: admin_layout تعریف نشده.');
        }
        $layout($title, '<div class="mdba">' . $html . '</div>');
    }

    private function flash(string $type, string $message, array $details = []): void
    {
        $_SESSION['mdblog_flash'] = ['type' => $type, 'message' => $message, 'details' => array_values(array_unique($details))];
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    private function download(string $body, string $filename): never
    {
        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '', $filename) . '"');
        echo $body;
        exit;
    }
}
