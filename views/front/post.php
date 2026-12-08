<?php
use MdBlog\Blog;
use MdBlog\Jalali;
use MdBlog\Post;

require __DIR__ . '/_style.php';
?>
<div class="mdb mdb-post">
    <?php if ($isPreview): ?>
        <div class="preview-bar">پیش‌نمایش — این پست هنوز منتشر نشده و فقط مدیر می‌بیندش. <a href="<?= htmlspecialchars(Blog::adminUrl('edit', ['id' => (int) $post['id']])) ?>">بازگشت به ویرایش</a></div>
    <?php endif; ?>

    <nav class="mdb-crumb" aria-label="مسیر صفحه">
        <?php foreach (array_slice($crumbs, 0, -1) as $i => [$n, $u]): ?><?= $i ? ' / ' : '' ?><a href="<?= htmlspecialchars($u) ?>"><?= htmlspecialchars($n) ?></a><?php endforeach; ?>
    </nav>

    <article>
        <header class="post-header">
            <?php if (!empty($post['category_slug'])): ?>
                <a class="cat" href="<?= htmlspecialchars(Blog::config('blog_path') . '/category/' . $post['category_slug']) ?>"><?= htmlspecialchars($post['category_name']) ?></a>
            <?php endif; ?>
            <h1><?= htmlspecialchars($post['title']) ?></h1>
            <div class="mt">
                <?php if ($post['published_at']): ?><time datetime="<?= date('c', strtotime($post['published_at'])) ?>"><?= Jalali::formatFa($post['published_at'], 'd F Y') ?></time> · <?php endif; ?>
                <?= (int) $post['reading_minutes'] ?> دقیقه مطالعه<?= Blog::config('site_name') ? ' · ' . htmlspecialchars(Blog::config('site_name')) : '' ?>
            </div>
        </header>

        <?php if ($post['cover']): ?>
            <figure class="post-cover">
                <img src="<?= htmlspecialchars($post['cover']) ?>" alt="<?= htmlspecialchars($post['cover_alt'] ?: $post['title']) ?>" fetchpriority="high">
                <?php if (!empty($post['cover_credit'])): ?><figcaption><?= htmlspecialchars($post['cover_credit']) ?></figcaption><?php endif; ?>
            </figure>
        <?php elseif ($isPreview && !empty($post['cover_slot'])): ?>
            <div class="mdb-img-todo" style="max-width:1000px;margin:0 auto 34px">کاور انتخاب نشده: <?= htmlspecialchars(\MdBlog\Markdown::splitSlot($post['cover_slot'])[0]) ?></div>
        <?php endif; ?>

        <div class="post-layout<?= $toc ? '' : ' no-toc' ?>">
            <div>
                <div class="article"><?= $html ?></div>

                <?php if ($faq): ?>
                    <section class="post-faq">
                        <h2>سؤالات متداول</h2>
                        <?php foreach ($faq as $f): ?>
                            <details><summary><?= htmlspecialchars($f['q']) ?></summary><p><?= htmlspecialchars($f['a']) ?></p></details>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>

                <div class="post-share">
                    اشتراک:
                    <button type="button" class="mdb-copy"><span>کپی لینک</span></button>
                    <a href="https://t.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($post['title']) ?>" target="_blank" rel="noopener">تلگرام</a>
                    <a href="https://wa.me/?text=<?= urlencode($post['title'] . ' ' . $shareUrl) ?>" target="_blank" rel="noopener">واتساپ</a>
                </div>
            </div>

            <?php if ($toc): ?>
                <aside class="toc" aria-label="فهرست مطالب">
                    <b>در این مطلب</b>
                    <?php foreach ($toc as $t): ?>
                        <a href="#<?= $t['id'] ?>" class="l<?= $t['level'] ?>"><?= htmlspecialchars($t['text']) ?></a>
                    <?php endforeach; ?>
                </aside>
            <?php endif; ?>
        </div>
    </article>

    <?= $relatedHtml ?>

    <?php if ($relatedPosts): ?>
        <section class="post-section">
            <h2>مطالب دیگر</h2>
            <div class="rel-posts">
                <?php foreach ($relatedPosts as $r): ?>
                    <a href="<?= htmlspecialchars(Post::url($r)) ?>">
                        <div class="cv"><?php if ($r['cover']): ?><img src="<?= htmlspecialchars($r['cover']) ?>" alt="<?= htmlspecialchars($r['cover_alt'] ?: $r['title']) ?>" loading="lazy"><?php endif; ?></div>
                        <h3><?= htmlspecialchars($r['title']) ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<script>
(function () {
    var btn = document.querySelector('.mdb-copy'), url = <?= json_encode($shareUrl) ?>;
    if (btn) btn.addEventListener('click', function () {
        var s = btn.querySelector('span'), old = s.textContent;
        var done = function () { s.textContent = 'کپی شد ✓'; setTimeout(function () { s.textContent = old; }, 1600); };
        if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, function () { prompt('لینک:', url); }); else prompt('لینک:', url);
    });
    var links = document.querySelectorAll('.mdb .toc a');
    if (!links.length || !('IntersectionObserver' in window)) return;
    var map = {};
    links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
            if (e.isIntersecting) { links.forEach(function (a) { a.classList.remove('on'); }); if (map[e.target.id]) map[e.target.id].classList.add('on'); }
        });
    }, { rootMargin: '0px 0px -70% 0px' });
    document.querySelectorAll('.mdb .article h2[id], .mdb .article h3[id]').forEach(function (h) { io.observe(h); });
})();
</script>
