<?php
use MdBlog\Blog;
use MdBlog\Category;
use MdBlog\Jalali;
use MdBlog\Post;

require __DIR__ . '/_style.php';
?>
<div class="mdb mdb-list">
    <nav class="mdb-crumb" aria-label="مسیر صفحه">
        <?php foreach ($crumbs as $i => [$n, $u]): ?><?= $i ? ' / ' : '' ?><?php if ($i === count($crumbs) - 1): ?><span><?= htmlspecialchars($n) ?></span><?php else: ?><a href="<?= htmlspecialchars($u) ?>"><?= htmlspecialchars($n) ?></a><?php endif; ?><?php endforeach; ?>
    </nav>

    <header class="blog-head">
        <h1><?= htmlspecialchars($heading) ?></h1>
        <?php if ($intro !== ''): ?><p><?= htmlspecialchars($intro) ?></p><?php endif; ?>
    </header>

    <?php if ($categories): ?>
        <nav class="blog-cats" aria-label="دسته‌های بلاگ">
            <a href="<?= htmlspecialchars(Blog::config('blog_path')) ?>" class="<?= !$currentCat ? 'active' : '' ?>">همه</a>
            <?php foreach ($categories as $c): ?>
                <a href="<?= htmlspecialchars(Category::url($c)) ?>" class="<?= $currentCat && (int) $currentCat['id'] === (int) $c['id'] ? 'active' : '' ?>"><?= htmlspecialchars($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (!$posts): ?>
        <div class="blog-empty">به‌زودی اولین مطالب این بخش منتشر می‌شن.</div>
    <?php else: ?>
        <div class="post-grid">
            <?php foreach ($posts as $i => $p):
                $featured = $i === 0 && $page === 1 && !$currentCat && count($posts) > 2; ?>
                <a href="<?= htmlspecialchars(Post::url($p)) ?>" class="post-card<?= $featured ? ' featured' : '' ?>">
                    <div class="cv">
                        <?php if ($p['cover']): ?>
                            <img src="<?= htmlspecialchars($p['cover']) ?>" alt="<?= htmlspecialchars($p['cover_alt'] ?: $p['title']) ?>" <?= $i < 3 ? '' : 'loading="lazy"' ?> decoding="async">
                        <?php endif; ?>
                    </div>
                    <div class="bd">
                        <?php if ($p['category_name']): ?><div class="cat"><?= htmlspecialchars($p['category_name']) ?></div><?php endif; ?>
                        <h2><?= htmlspecialchars($p['title']) ?></h2>
                        <p><?= htmlspecialchars($p['excerpt'] ?: ($p['meta_desc'] ?: '')) ?></p>
                        <div class="mt"><?= Jalali::formatFa($p['published_at'], 'd F Y') ?> · <?= (int) $p['reading_minutes'] ?> دقیقه مطالعه</div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pager" aria-label="صفحه‌ها">
                <?php for ($n = 1; $n <= $pages; $n++): ?>
                    <?php if ($n === $page): ?><span class="cur"><?= $n ?></span>
                    <?php else: ?><a href="<?= htmlspecialchars($baseUrl . ($n > 1 ? '?page=' . $n : '')) ?>"><?= $n ?></a><?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
