<?php
use MdBlog\Blog;
use MdBlog\Csrf;
use MdBlog\Jalali;
use MdBlog\Post;
?>
<style>
.mdba .bl-top{display:grid;grid-template-columns:1.3fr 1fr;gap:16px}
.mdba .bl-up label{display:block;font-size:12px;color:var(--a-muted);margin:12px 0 6px}
.mdba .bl-up label:first-of-type{margin-top:0}
.mdba .bl-up input[type=file]{width:100%;background:var(--a-surface2);border:1px solid var(--a-border);border-radius:8px;padding:8px}
.mdba .bl-up .row{display:flex;align-items:center;gap:12px;margin-top:14px;flex-wrap:wrap;font-size:12px;color:var(--a-muted)}
.mdba .tools a,.mdba .tools button{width:100%;text-align:right;font-family:inherit;background:none;display:block;padding:12px 14px;border:1px solid var(--a-border);border-radius:10px;color:var(--a-text);text-decoration:none;font-size:13px;margin-bottom:10px;cursor:pointer}
.mdba .tools a:hover,.mdba .tools button:hover{border-color:var(--a-accent);color:var(--a-accent)}
.mdba .tools small{display:block;color:var(--a-muted);font-size:11px;margin-top:3px}
@media (max-width:900px){.mdba .bl-top{grid-template-columns:1fr}}
</style>

<div class="bl-top">
    <div class="card">
        <div class="card-h">آپلود پست از فایل Markdown</div>
        <div class="card-b">
            <form method="post" action="<?= htmlspecialchars(Blog::adminUrl('import')) ?>" enctype="multipart/form-data" class="bl-up">
                <?= Csrf::field() ?>
                <label>فایل پست (<span dir="ltr">.md</span>)</label>
                <input type="file" name="md_file" accept=".md,.markdown,.txt" required>
                <label>تصاویر پست (اختیاری، چندتایی) — اسم فایل‌ها باید با اسم‌های داخل متن یکی باشه</label>
                <input type="file" name="images[]" accept="image/*" multiple>
                <div class="row">
                    <button class="btn pri">آپلود و ساخت پست</button>
                    <label style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" name="publish" value="1"> بلافاصله منتشر شود</label>
                </div>
                <p class="hint">اگه پستی با همین آدرس (slug) وجود داشته باشه، همون به‌روزرسانی می‌شه. جای خالی تصاویر بعد از آپلود در ویرایشگر پر می‌شن.</p>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-h">ابزارها</div>
        <div class="card-b tools">
            <a href="<?= htmlspecialchars(Blog::adminUrl('guide')) ?>">راهنمای نوشتن برای هوش مصنوعی<small>قوانین فایل، اطلاعات به‌روز سایت و پرامپت آماده</small></a>
            <form method="post" action="<?= htmlspecialchars(Blog::adminUrl('new')) ?>" style="margin:0">
                <?= Csrf::field() ?>
                <button type="submit">نوشتن پست جدید در ویرایشگر<small>بدون فایل، مستقیم در پنل</small></button>
            </form>
            <a href="<?= htmlspecialchars(Blog::adminUrl('categories')) ?>">دسته‌های بلاگ<small>نام و آدرس دسته‌ها</small></a>
            <a href="<?= htmlspecialchars(Blog::adminUrl('settings')) ?>">تنظیمات بلاگ<small>کلید Pixabay و پراکسی</small></a>
            <a href="<?= htmlspecialchars(Blog::config('blog_path')) ?>" target="_blank">مشاهده‌ی بلاگ در سایت ↗</a>
        </div>
    </div>
</div>

<?php if (!Blog::config('pixabay')['key'] && !$sources): ?>
    <div class="flash info">هیچ منبع تصویری فعال نیست. برای جست‌وجوی عکس از Pixabay، کلید API رو در <a href="<?= htmlspecialchars(Blog::adminUrl('settings')) ?>">تنظیمات بلاگ</a> وارد کن.</div>
<?php endif; ?>

<div class="card">
    <div class="card-h">پست‌ها (<?= count($posts) ?>)</div>
    <?php if (!$posts): ?>
        <div class="empty">هنوز پستی نداری. راهنمای هوش مصنوعی رو باز کن، به هوش مصنوعی بده و فایل md خروجی رو همین بالا آپلود کن.</div>
    <?php else: ?>
        <div class="tbl-wrap">
            <table>
                <thead><tr><th>عنوان</th><th>دسته</th><th>وضعیت</th><th>سئو</th><th>کلمه</th><th>بازدید</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($posts as $p):
                    $live = Post::isLive($p);
                    $scheduled = $p['status'] === 'published' && !$live;
                    $s = $p['seo_score'];
                    $tone = $s === null ? '' : ((int) $s >= 80 ? 'good' : ((int) $s >= 50 ? 'ok' : 'bad'));
                    $editUrl = Blog::adminUrl('edit', ['id' => (int) $p['id']]); ?>
                    <tr>
                        <td>
                            <a href="<?= htmlspecialchars($editUrl) ?>" style="color:var(--a-text);text-decoration:none;font-weight:700"><?= htmlspecialchars($p['title']) ?></a><br>
                            <span dir="ltr" style="font-size:11px;color:var(--a-muted2)"><?= htmlspecialchars(Post::url($p)) ?></span>
                        </td>
                        <td class="muted"><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                        <td>
                            <?php if ($live): ?><span class="badge live">منتشرشده · <?= Jalali::formatFa($p['published_at'], 'm/d') ?></span>
                            <?php elseif ($scheduled): ?><span class="badge sched">زمان‌بندی · <?= Jalali::formatFa($p['published_at'], 'm/d H:i') ?></span>
                            <?php else: ?><span class="badge draft">پیش‌نویس</span><?php endif; ?>
                        </td>
                        <td><?php if ($s !== null): ?><span class="score <?= $tone ?>"><?= (int) $s ?></span><?php endif; ?></td>
                        <td class="muted"><?= number_format((int) $p['word_count']) ?></td>
                        <td class="muted"><?= number_format((int) $p['views']) ?></td>
                        <td style="white-space:nowrap">
                            <a href="<?= htmlspecialchars($editUrl) ?>" class="btn sm">ویرایش</a>
                            <a href="<?= htmlspecialchars(Post::url($p)) ?>" target="_blank" class="btn sm out">مشاهده</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
