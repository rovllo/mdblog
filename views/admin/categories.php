<?php
use MdBlog\Blog;
use MdBlog\Category;
use MdBlog\Csrf;
?>
<style>
.mdba .cat-form{display:grid;grid-template-columns:1fr 1fr 2fr auto;gap:8px;align-items:center}
.mdba .cat-row{padding:12px 0;border-bottom:1px solid var(--a-border)}
.mdba .cat-row:last-child{border-bottom:none}
@media (max-width:800px){.mdba .cat-form{grid-template-columns:1fr}}
</style>
<p style="margin:0 0 14px"><a href="<?= htmlspecialchars(Blog::adminUrl()) ?>" class="btn sm">→ بازگشت به پست‌ها</a></p>

<div class="card">
    <div class="card-h">دسته‌ی جدید</div>
    <div class="card-b">
        <form method="post" action="<?= htmlspecialchars(Blog::adminUrl('cat_save')) ?>" class="cat-form">
            <?= Csrf::field() ?>
            <input type="text" name="name" placeholder="نام دسته" required>
            <input type="text" name="slug" placeholder="english-slug" class="ltr" required>
            <input type="text" name="description" placeholder="توضیح کوتاه (در صفحه‌ی دسته نمایش داده می‌شه)">
            <button class="btn pri">افزودن</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-h">دسته‌ها</div>
    <div class="card-b">
        <?php foreach ($categories as $c): ?>
            <div class="cat-row">
                <form method="post" class="cat-form">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="cat_id" value="<?= (int) $c['id'] ?>">
                    <input type="text" name="name" value="<?= htmlspecialchars($c['name']) ?>" required>
                    <input type="text" name="slug" value="<?= htmlspecialchars($c['slug']) ?>" class="ltr" required>
                    <input type="text" name="description" value="<?= htmlspecialchars($c['description'] ?? '') ?>" placeholder="توضیح">
                    <div style="display:flex;gap:6px">
                        <button class="btn sm" formaction="<?= htmlspecialchars(Blog::adminUrl('cat_save')) ?>">ذخیره</button>
                        <button class="btn sm danger" formaction="<?= htmlspecialchars(Blog::adminUrl('cat_delete')) ?>" onclick="return confirm('دسته حذف بشه؟ پست‌هاش بدون دسته می‌شن.')">حذف</button>
                    </div>
                </form>
                <div class="hint"><?= (int) $c['post_count'] ?> پست منتشرشده · <span dir="ltr"><?= htmlspecialchars(Category::url($c)) ?></span></div>
            </div>
        <?php endforeach; ?>
        <?php if (!$categories): ?><div class="empty">هنوز دسته‌ای نیست.</div><?php endif; ?>
    </div>
</div>
