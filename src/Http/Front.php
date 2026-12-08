<?php

namespace MdBlog\Http;

use MdBlog\Blog;
use MdBlog\Category;
use MdBlog\Importer;
use MdBlog\Markdown;
use MdBlog\Page;
use MdBlog\Post;
use MdBlog\Seo;

/**
 * بخش عمومی بلاگ:
 *   {blog_path}                    لیست پست‌ها (?page=2)
 *   {blog_path}/category/{slug}    پست‌های یک دسته
 *   {blog_path}/{slug}             صفحه‌ی پست (پیش‌نویس فقط برای مدیر، با noindex)
 *   {blog_path}/feed               فید RSS
 */
final class Front
{
    /** اگه مسیر مال بلاگ بود، صفحه رو نمایش می‌ده و true برمی‌گردونه */
    public function handle(string $path): bool
    {
        $base = Blog::config('blog_path');
        $path = '/' . trim(rawurldecode((string) parse_url($path, PHP_URL_PATH)), '/');
        if ($path !== $base && !str_starts_with($path, $base . '/')) {
            return false;
        }
        $rest = trim(substr($path, strlen($base)), '/');

        if ($rest === 'feed') {
            $this->feed();
            return true;
        }
        if ($rest === '') {
            $page = $this->listing(null);
        } elseif (preg_match('#^category/([a-z0-9-]+)$#', $rest, $m)) {
            $cat = Category::findBySlug($m[1]);
            $page = $cat ? $this->listing($cat) : $this->notFound();
        } elseif (preg_match('#^[A-Za-z0-9-]+$#', $rest)) {
            $page = $this->post($rest);
            if ($page === null) {
                return true; // ریدایرکت شد
            }
        } else {
            $page = $this->notFound();
        }

        http_response_code($page->status);
        $layout = Blog::config('front_layout');
        if (!is_callable($layout)) {
            throw new \LogicException('mdblog: front_layout تعریف نشده.');
        }
        $layout($page);
        return true;
    }

    private function crumbs(array $extra): array
    {
        $home = Blog::config('home_crumb') ?? [Blog::config('site_name'), '/'];
        return array_merge([$home, ['بلاگ', Blog::config('blog_path')]], $extra);
    }

    private function listing(?array $cat): Page
    {
        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $total = Post::countPublished($cat ? (int) $cat['id'] : null);
        $pages = max(1, (int) ceil($total / max(1, (int) Blog::config('per_page'))));
        if ($page > $pages) {
            return $this->notFound();
        }

        $base  = $cat ? Category::url($cat) : Blog::config('blog_path');
        $title = $cat ? $cat['name'] . ' — ' . Blog::config('blog_title') : Blog::config('blog_title');
        $desc  = $cat ? (trim((string) $cat['description']) ?: 'مطالب ' . $cat['name'] . ' در ' . Blog::config('blog_title') . '.') : (string) Blog::config('blog_description');
        $crumbs = $this->crumbs($cat ? [[$cat['name'], $base]] : []);

        $p = new Page();
        $p->type        = 'list';
        $p->title       = $title . ($page > 1 ? ' — صفحه ' . $page : '');
        $p->description = Seo::metaText($desc);
        $p->canonical   = Seo::abs($base . ($page > 1 ? '?page=' . $page : ''));
        $blogLd = ['@type' => 'Blog', 'name' => Blog::config('blog_title'), 'url' => Seo::abs(Blog::config('blog_path')), 'inLanguage' => 'fa-IR'];
        if (Blog::config('publisher_id')) {
            $blogLd['publisher'] = ['@id' => Blog::config('publisher_id')];
        }
        $p->jsonLd = [$blogLd, Seo::breadcrumb($crumbs)];
        $p->html = Blog::view('front/list', [
            'posts'      => Post::published($page, $cat ? (int) $cat['id'] : null),
            'categories' => array_values(array_filter(Category::all(), fn ($c) => (int) $c['post_count'] > 0)),
            'currentCat' => $cat,
            'page'       => $page,
            'pages'      => $pages,
            'baseUrl'    => $base,
            'heading'    => $cat ? $cat['name'] : Blog::config('blog_title'),
            'intro'      => $desc,
            'crumbs'     => $crumbs,
        ]);
        return $p;
    }

    private function post(string $slug): ?Page
    {
        $post = Post::findBySlug(strtolower($slug));
        $isAdmin = Blog::isAdmin();
        if (!$post || (!Post::isLive($post) && !$isAdmin)) {
            return $this->notFound();
        }
        if ($post['slug'] !== $slug) {
            header('Location: ' . Post::url($post), true, 301);
            return null;
        }
        $live = Post::isLive($post);
        if ($live && !$isAdmin) {
            Post::incrementViews((int) $post['id']);
        }

        $render = Markdown::render((string) $post['content_md'], !$live);
        $faq    = Post::faqList($post);
        $url    = Post::url($post);
        $title  = $post['seo_title'] ?: $post['title'];
        $desc   = $post['meta_desc'] ?: ($post['excerpt'] ?: Seo::metaText(strip_tags($render['html'])));

        $crumbs = $this->crumbs(!empty($post['category_slug']) ? [[$post['category_name'], Category::url(['slug' => $post['category_slug']])]] : []);
        $crumbs[] = [$post['title'], $url];

        $ogFn = Blog::config('og_image');
        $og = is_callable($ogFn) ? $ogFn($post) : ($post['cover'] ?? null);

        $author = Blog::config('author') ?? ['@type' => 'Organization', 'name' => Blog::config('site_name'), 'url' => Seo::baseUrl() . '/'];
        $ld = array_filter([
            '@type'            => 'BlogPosting',
            'headline'         => mb_substr($post['title'], 0, 110),
            'description'      => Seo::metaText($desc, 300),
            'url'              => Seo::abs($url),
            'mainEntityOfPage' => Seo::abs($url),
            'image'            => $post['cover'] ? [Seo::abs($post['cover'])] : null,
            'datePublished'    => $post['published_at'] ? date('c', strtotime($post['published_at'])) : null,
            'dateModified'     => date('c', strtotime($post['updated_at'])),
            'wordCount'        => (int) $post['word_count'],
            'inLanguage'       => 'fa-IR',
            'articleSection'   => $post['category_name'] ?? null,
            'author'           => $author,
            'publisher'        => Blog::config('publisher_id') ? ['@id' => Blog::config('publisher_id')] : $author,
        ], fn ($v) => $v !== null);
        $jsonLd = [$ld, Seo::breadcrumb($crumbs)];
        if ($faq) {
            $jsonLd[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => [
                '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faq)];
        }

        $relatedHtml = '';
        $spec = Importer::relatedSpec();
        if ($spec && ($values = Post::relatedValues($post))) {
            try {
                $relatedHtml = (string) ($spec['render'])($values);
            } catch (\Throwable $e) {
                $relatedHtml = '';
            }
        }

        $p = new Page();
        $p->type        = 'post';
        $p->post        = $post;
        $p->title       = $title;
        $p->description = Seo::metaText($desc);
        $p->canonical   = Seo::abs($url);
        $p->robots      = $live ? '' : 'noindex, nofollow';
        $p->ogType      = 'article';
        $p->ogImage     = $og ? Seo::abs($og) : null;
        $p->ogImageAlt  = $post['cover_alt'] ?: $post['title'];
        $p->jsonLd      = $jsonLd;
        $p->html = Blog::view('front/post', [
            'post'        => $post,
            'html'        => $render['html'],
            'toc'         => count($render['toc']) >= 3 ? $render['toc'] : [],
            'faq'         => $faq,
            'isPreview'   => !$live,
            'relatedHtml' => $relatedHtml,
            'relatedPosts' => Post::related($post),
            'crumbs'      => $crumbs,
            'shareUrl'    => Seo::abs($url),
        ]);
        return $p;
    }

    public function notFound(): Page
    {
        $p = new Page();
        $p->type   = 'not_found';
        $p->status = 404;
        $p->title  = 'صفحه پیدا نشد';
        $p->robots = 'noindex, follow';
        $p->html   = Blog::view('front/not_found');
        return $p;
    }

    private function feed(): void
    {
        $x = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>' . "\n";
        echo '<title>' . $x(Blog::config('blog_title')) . '</title>';
        echo '<link>' . $x(Seo::abs(Blog::config('blog_path'))) . '</link>';
        echo '<atom:link href="' . $x(Seo::abs(Blog::config('blog_path') . '/feed')) . '" rel="self" type="application/rss+xml"/>';
        echo '<description>' . $x(Blog::config('blog_description')) . '</description>';
        echo '<language>fa-IR</language>' . "\n";
        foreach (Post::published(1, null, 20) as $p) {
            $link = Seo::abs(Post::url($p));
            echo '<item><title>' . $x($p['title']) . '</title><link>' . $x($link) . '</link>';
            echo '<guid isPermaLink="true">' . $x($link) . '</guid>';
            echo '<pubDate>' . date(DATE_RSS, strtotime($p['published_at'])) . '</pubDate>';
            if (!empty($p['category_name'])) {
                echo '<category>' . $x($p['category_name']) . '</category>';
            }
            echo '<description>' . $x($p['excerpt'] ?: $p['meta_desc']) . "</description></item>\n";
        }
        echo '</channel></rss>';
    }
}
