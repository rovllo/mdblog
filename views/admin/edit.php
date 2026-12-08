<?php
use MdBlog\Blog;
use MdBlog\Csrf;
use MdBlog\Markdown;
use MdBlog\Post;
use MdBlog\Seo;
use MdBlog\SeoAnalyzer;

$id        = (int) $post['id'];
$live      = Post::isLive($post);
$scheduled = $post['status'] === 'published' && !$live;
$pubValue  = $post['published_at'] ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : '';
$saveUrl   = Blog::adminUrl('save', ['id' => $id]);
[$coverDesc, $coverQuery] = Markdown::splitSlot($post['cover_slot'] ?? '');
$extraCodes = array_values(array_filter($codes, fn ($c) => $c !== 'cta'));
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<style>
.mdba .ed-grid{display:grid;grid-template-columns:minmax(0,1fr) 370px;gap:18px;align-items:start}
.mdba .ed-side{position:sticky;top:76px;max-height:calc(100vh - 90px);overflow-y:auto;padding-left:2px}
.mdba .f{margin-bottom:12px}
.mdba .f label{display:flex;justify-content:space-between;font-size:11.5px;color:var(--a-muted);margin-bottom:6px}
.mdba .cnt.warn{color:#fbbf24}.mdba .cnt.bad{color:#f87171}.mdba .cnt.good{color:#4ade80}
.mdba .title-input{width:100%;background:transparent!important;border:none!important;border-bottom:1px solid var(--a-border)!important;border-radius:0!important;color:var(--a-text);font-size:21px!important;font-weight:700;padding:6px 0 12px!important;margin-bottom:14px}
.mdba .title-input:focus{border-color:var(--a-accent)!important}
.mdba .toolbar{display:flex;flex-wrap:wrap;gap:4px;margin-bottom:8px}
.mdba .toolbar button{background:var(--a-surface2);border:1px solid var(--a-border);color:var(--a-muted);border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;font-family:inherit}
.mdba .toolbar button:hover{color:var(--a-accent);border-color:var(--a-accent)}
.mdba .toolbar button.img{color:#fbbf24}
.mdba #mdb-content{min-height:600px;background:rgba(0,0,0,.25);border-radius:10px;padding:18px;font-size:14.5px;line-height:2.1;resize:vertical}
.mdba .todo-list{list-style:none;margin:0;padding:0}
.mdba .todo-list li{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px dashed var(--a-border);font-size:12.5px}
.mdba .todo-list li:last-child{border-bottom:none}
.mdba .todo-list .n{width:24px;height:24px;border-radius:50%;background:rgba(245,158,11,.15);color:#fbbf24;display:grid;place-items:center;font-size:11px;flex-shrink:0}
.mdba .todo-list .q{direction:ltr;color:var(--a-muted2);font-size:11.5px}
.mdba .todo-list button{margin-right:auto}
.mdba .img-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:8px;margin-top:10px}
.mdba .img-item{background:var(--a-surface2);border:1px solid var(--a-border);border-radius:8px;overflow:hidden;font-size:10.5px}
.mdba .img-item img{width:100%;aspect-ratio:4/3;object-fit:cover;display:block}
.mdba .img-item div{display:flex;justify-content:space-between;align-items:center;padding:5px 7px;gap:4px}
.mdba .img-item span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--a-muted);direction:ltr}
.mdba .img-item button{background:none;border:none;color:var(--a-accent);cursor:pointer;font-size:11px;font-family:inherit;padding:0 2px}
.mdba .img-item button.del{color:#f87171}
.mdba .act-row{display:flex;gap:6px;flex-wrap:wrap}
.mdba .act-row .btn{flex:1}
.mdba .score-head{display:flex;align-items:center;gap:14px;margin-bottom:12px}
.mdba .ring{width:74px;height:74px;border-radius:50%;display:grid;place-items:center;flex-shrink:0}
.mdba .ring span{width:60px;height:60px;border-radius:50%;background:var(--a-surface);display:grid;place-items:center;font-size:19px;font-weight:700}
.mdba .stats{font-size:11.5px;color:var(--a-muted);line-height:1.9}
.mdba .stats b{color:var(--a-text)}
.mdba .grp{border-top:1px solid var(--a-border);padding:8px 0}
.mdba .grp-h{display:flex;align-items:center;justify-content:space-between;font-size:12.5px;cursor:pointer;user-select:none}
.mdba .grp-h .dots{display:flex;gap:3px}
.mdba .grp-h .dots i{width:7px;height:7px;border-radius:50%;display:inline-block}
.mdba .grp ul{list-style:none;margin:6px 0 0;padding:0;display:none}
.mdba .grp.open ul{display:block}
.mdba .grp li{display:flex;gap:8px;font-size:11.5px;line-height:1.8;color:var(--a-muted);padding:3px 0}
.mdba .grp li i{width:8px;height:8px;border-radius:50%;margin-top:7px;flex-shrink:0}
.mdba .sugg code{direction:ltr;display:inline-block;color:var(--a-accent);font-size:11px}
.mdba .sugg button{background:none;border:none;color:#60a5fa;cursor:pointer;font-size:11px;font-family:inherit}
.mdba .serp{background:#fff;border-radius:10px;padding:14px 16px;direction:rtl;font-family:Tahoma,Arial,sans-serif}
.mdba .serp .u{color:#202124;font-size:12px;direction:ltr;text-align:right;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.mdba .serp .t{color:#1a0dab;font-size:18px;line-height:1.4;margin:4px 0 3px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.mdba .serp .d{color:#4d5156;font-size:13px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.mdba .cover-prev{width:100%;aspect-ratio:16/9;border-radius:8px;overflow:hidden;background:var(--a-surface2);border:1px solid var(--a-border);margin-bottom:6px;display:grid;place-items:center;color:var(--a-muted2);font-size:12px}
.mdba .cover-prev img{width:100%;height:100%;object-fit:cover}
.mdba .slot-hint{font-size:12px;color:#fbbf24;background:rgba(245,158,11,.08);border-radius:8px;padding:8px 10px;margin-bottom:10px;line-height:1.9}
.mdba .rel-checks{max-height:180px;overflow-y:auto;background:var(--a-surface2);border:1px solid var(--a-border);border-radius:8px;padding:6px 10px}
.mdba .rel-checks label{display:flex;gap:8px;align-items:center;font-size:12px;color:var(--a-text);padding:3px 0;cursor:pointer;margin:0;justify-content:flex-start}
.mdba .rel-checks small{color:var(--a-muted2)}
.mdb-px-bg{position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:5000;display:none;align-items:center;justify-content:center;padding:20px}
.mdb-px-bg.open{display:flex}
.mdba .px-box{background:var(--a-surface);border:1px solid var(--a-border);border-radius:14px;width:min(1000px,100%);max-height:90vh;display:flex;flex-direction:column}
.mdba .px-tabs{display:flex;gap:4px;padding:12px 18px 0}
.mdba .px-tabs button{background:none;border:1px solid var(--a-border);border-bottom:none;color:var(--a-muted);border-radius:8px 8px 0 0;padding:7px 14px;font-family:inherit;font-size:12.5px;cursor:pointer}
.mdba .px-tabs button.on{background:var(--a-surface2);color:var(--a-accent)}
.mdba .px-head{padding:12px 18px;border-bottom:1px solid var(--a-border);display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.mdba .px-head input{flex:1;min-width:200px}
.mdba .px-head select{width:auto}
.mdba .px-ctx{padding:8px 18px 0;font-size:12px;color:#fbbf24}
.mdba .px-sub{padding:8px 18px;font-size:12px;color:var(--a-muted);display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.mdba .px-sub input{flex:1;min-width:200px;padding:7px 10px}
.mdba .px-grid{padding:14px 18px;overflow-y:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px}
.mdba .px-grid button{border:2px solid transparent;border-radius:8px;overflow:hidden;padding:0;background:var(--a-surface2);cursor:pointer;position:relative;aspect-ratio:4/3}
.mdba .px-grid button:hover{border-color:var(--a-accent)}
.mdba .px-grid img{width:100%;height:100%;object-fit:cover;display:block}
.mdba .px-grid span{position:absolute;bottom:0;right:0;left:0;background:rgba(0,0,0,.65);color:#ddd;font-size:10px;padding:3px 6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mdba .px-foot{padding:10px 18px;border-top:1px solid var(--a-border);display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:var(--a-muted);gap:8px;flex-wrap:wrap}
.mdba .px-msg{padding:30px;text-align:center;color:var(--a-muted);grid-column:1/-1;font-size:13px}
@media (max-width:1100px){.mdba .ed-grid{grid-template-columns:1fr}.mdba .ed-side{position:static;max-height:none}}
</style>

<form method="post" action="<?= htmlspecialchars($saveUrl) ?>" enctype="multipart/form-data" id="mdb-form">
    <?= Csrf::field() ?>
    <div class="ed-grid">
        <div class="ed-main">
            <div class="card"><div class="card-b">
                <input type="text" name="title" class="title-input" value="<?= htmlspecialchars($post['title']) ?>" placeholder="عنوان پست" required>
                <div class="toolbar">
                    <button type="button" data-wrap="## |" title="زیرتیتر اصلی">H2</button>
                    <button type="button" data-wrap="### |" title="زیرتیتر فرعی">H3</button>
                    <button type="button" data-wrap="**|**" title="پررنگ"><b>B</b></button>
                    <button type="button" data-wrap="[|](/)" title="لینک">لینک</button>
                    <button type="button" data-wrap="- |" title="فهرست">• فهرست</button>
                    <button type="button" data-wrap="> |" title="نقل‌قول">❝</button>
                    <?php foreach ($extraCodes as $c): ?>
                        <button type="button" data-wrap="\n[<?= htmlspecialchars($c) ?>:|]\n">[<?= htmlspecialchars($c) ?>]</button>
                    <?php endforeach; ?>
                    <?php if (Blog::config('cta')): ?><button type="button" data-wrap="\n[cta]\n|">[cta]</button><?php endif; ?>
                    <button type="button" data-wrap="\n[image: | ]\n" title="جای خالی تصویر">[image]</button>
                    <?php if ($sources): ?><button type="button" class="img" id="mdb-pick-inline">+ درج تصویر</button><?php endif; ?>
                </div>
                <textarea name="content_md" id="mdb-content" spellcheck="false"><?= htmlspecialchars($post['content_md'] ?? '') ?></textarea>
                <div class="hint">Markdown — راهنمای کامل در <a href="<?= htmlspecialchars(Blog::adminUrl('guide')) ?>" target="_blank" style="color:var(--a-accent)">راهنمای نوشتن</a>. ذخیره با Ctrl+S.</div>
            </div></div>

            <div class="card" id="mdb-todo-card" style="display:none">
                <div class="card-h">جای خالی تصاویر <small>برای هر کدوم یک تصویر انتخاب کن</small></div>
                <div class="card-b"><ul class="todo-list" id="mdb-todo"></ul></div>
            </div>

            <div class="card">
                <div class="card-h">تصاویر آپلودی پست</div>
                <div class="card-b">
                    <input type="file" id="mdb-upload" accept="image/*" multiple>
                    <div class="hint">بعد از آپلود، روی «درج» بزن تا در محل مکان‌نما قرار بگیره. متن جایگزین (alt) رو توصیفی بنویس.</div>
                    <div class="img-list" id="mdb-imgs"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-h">سؤالات متداول (FAQ)</div>
                <div class="card-b">
                    <textarea name="faq_text" rows="7" placeholder="سؤال اول؟&#10;جواب اول.&#10;&#10;سؤال دوم؟&#10;جواب دوم."><?= htmlspecialchars($faqText) ?></textarea>
                    <div class="hint">هر سؤال: خط اول سؤال، خط بعد جواب. بین سؤال‌ها یک خط خالی. زیر پست نمایش داده می‌شه و به گوگل هم معرفی می‌شه.</div>
                </div>
            </div>
        </div>

        <div class="ed-side">
            <div class="card"><div class="card-b">
                <div style="display:flex;align-items:center;gap:8px;font-size:12.5px;margin-bottom:12px">
                    وضعیت:
                    <?php if ($live): ?><span class="badge live">منتشرشده</span>
                    <?php elseif ($scheduled): ?><span class="badge sched">زمان‌بندی‌شده</span>
                    <?php else: ?><span class="badge draft">پیش‌نویس</span><?php endif; ?>
                    <a href="<?= htmlspecialchars(Post::url($post)) ?>" target="_blank" style="margin-right:auto;font-size:12px;color:var(--a-accent);text-decoration:none"><?= $live ? 'مشاهده' : 'پیش‌نمایش' ?> ↗</a>
                </div>
                <div class="f">
                    <label>تاریخ انتشار <span>خالی = همین الان</span></label>
                    <input type="datetime-local" name="published_at" value="<?= $pubValue ?>" class="ltr">
                </div>
                <div class="act-row">
                    <button type="submit" name="do" value="save" class="btn">ذخیره</button>
                    <?php if ($post['status'] === 'published'): ?>
                        <button type="submit" name="do" value="unpublish" class="btn out" onclick="return confirm('پست به پیش‌نویس برگرده؟')">لغو انتشار</button>
                    <?php else: ?>
                        <button type="submit" name="do" value="publish" class="btn pri">انتشار</button>
                    <?php endif; ?>
                </div>
            </div></div>

            <div class="card">
                <div class="card-h">تحلیل سئو <small id="mdb-an-status"></small></div>
                <div class="card-b" id="mdb-analysis"></div>
            </div>

            <div class="card">
                <div class="card-h">پیش‌نمایش در گوگل</div>
                <div class="card-b"><div class="serp"><div class="u" id="mdb-serp-u"></div><div class="t" id="mdb-serp-t"></div><div class="d" id="mdb-serp-d"></div></div></div>
            </div>

            <div class="card">
                <div class="card-h">سئو</div>
                <div class="card-b">
                    <div class="f">
                        <label>کلمه‌ی کلیدی اصلی <span>هم‌خانواده‌ها بعد از کاما</span></label>
                        <input type="text" name="focus_keyword" value="<?= htmlspecialchars($post['focus_keyword'] ?? '') ?>">
                    </div>
                    <div class="f">
                        <label>عنوان سئو <span class="cnt" data-cnt="mdb-seo-title" data-min="<?= SeoAnalyzer::TITLE_MIN ?>" data-max="<?= SeoAnalyzer::TITLE_MAX ?>"></span></label>
                        <input type="text" name="seo_title" id="mdb-seo-title" value="<?= htmlspecialchars($post['seo_title'] ?? '') ?>" placeholder="خالی = همان عنوان پست">
                    </div>
                    <div class="f">
                        <label>توضیح متا <span class="cnt" data-cnt="mdb-meta" data-min="<?= SeoAnalyzer::META_MIN ?>" data-max="<?= SeoAnalyzer::META_MAX ?>"></span></label>
                        <textarea name="meta_desc" id="mdb-meta" rows="3"><?= htmlspecialchars($post['meta_desc'] ?? '') ?></textarea>
                    </div>
                    <div class="f">
                        <label>آدرس انگلیسی (slug)</label>
                        <input type="text" name="slug" value="<?= htmlspecialchars($post['slug']) ?>" class="ltr">
                        <div class="hint">آدرس پست: <span dir="ltr"><?= htmlspecialchars(Post::url($post)) ?></span> — بعد از انتشار عوضش نکن.</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-h">دسته و خلاصه<?= $spec ? ' و ' . htmlspecialchars($spec['label']) : '' ?></div>
                <div class="card-b">
                    <div class="f">
                        <label>دسته</label>
                        <select name="category_id">
                            <option value="">— بدون دسته —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) $post['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="f">
                        <label>خلاصه (برای کارت پست در لیست بلاگ)</label>
                        <textarea name="excerpt" rows="3"><?= htmlspecialchars($post['excerpt'] ?? '') ?></textarea>
                    </div>
                    <?php if ($spec): ?>
                        <div class="f">
                            <label><?= htmlspecialchars($spec['label']) ?> (زیر پست)</label>
                            <div class="rel-checks">
                                <?php foreach ($relOptions as $o): ?>
                                    <label><input type="checkbox" name="related[]" value="<?= htmlspecialchars((string) $o['value']) ?>" <?= in_array((string) $o['value'], $related, true) ? 'checked' : '' ?>> <?= htmlspecialchars($o['label']) ?> <?php if (!empty($o['hint'])): ?><small><?= htmlspecialchars($o['hint']) ?></small><?php endif; ?></label>
                                <?php endforeach; ?>
                                <?php if (!$relOptions): ?><span class="hint">موردی وجود نداره.</span><?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-h">تصویر کاور</div>
                <div class="card-b">
                    <?php if (!$post['cover'] && $coverDesc !== ''): ?>
                        <div class="slot-hint" id="mdb-cover-slot">کاور پیشنهادی: <?= htmlspecialchars($coverDesc) ?></div>
                    <?php endif; ?>
                    <div class="cover-prev" id="mdb-cover-prev"><?= $post['cover'] ? '<img src="' . htmlspecialchars($post['cover']) . '" alt="">' : 'بدون کاور' ?></div>
                    <div id="mdb-cover-credit" class="hint" style="margin:0 0 8px"><?= htmlspecialchars($post['cover_credit'] ?? '') ?></div>
                    <?php if ($sources): ?><button type="button" class="btn sm" id="mdb-pick-cover" style="width:100%;margin-bottom:10px">انتخاب کاور</button><?php endif; ?>
                    <div class="f"><input type="file" name="cover_file" accept="image/*"></div>
                    <div class="f">
                        <label>متن جایگزین کاور (alt)</label>
                        <input type="text" name="cover_alt" id="mdb-cover-alt" value="<?= htmlspecialchars($post['cover_alt'] ?? '') ?>" placeholder="توصیف دقیق تصویر">
                    </div>
                    <?php if ($post['cover']): ?>
                        <label style="font-size:12px;color:var(--a-muted);display:flex;gap:6px;align-items:center"><input type="checkbox" name="remove_cover" value="1"> حذف کاور</label>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-h">فایل پست</div>
    <div class="card-b">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start">
            <a href="<?= htmlspecialchars(Blog::adminUrl('export', ['id' => $id])) ?>" class="btn">دانلود فایل md</a>
            <form method="post" action="<?= htmlspecialchars(Blog::adminUrl('reimport', ['id' => $id])) ?>" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center" onsubmit="return confirm('متن و مشخصات پست با محتوای فایل جایگزین می‌شه. ادامه؟')">
                <?= Csrf::field() ?>
                <input type="file" name="md_file" accept=".md,.markdown,.txt" required>
                <input type="file" name="images[]" accept="image/*" multiple title="تصاویر (اختیاری)">
                <button class="btn out">جایگزینی با فایل جدید</button>
            </form>
            <form method="post" action="<?= htmlspecialchars(Blog::adminUrl('delete', ['id' => $id])) ?>" style="margin-right:auto" onsubmit="return confirm('پست و تصاویرش برای همیشه حذف بشن؟')">
                <?= Csrf::field() ?>
                <button class="btn danger">حذف پست</button>
            </form>
        </div>
        <p class="hint">برای بازنویسی با هوش مصنوعی: فایل md رو دانلود کن، همراه راهنما به هوش مصنوعی بده و خروجی رو با «جایگزینی» آپلود کن.</p>
    </div>
</div>

<?php if ($sources): ?>
<div class="mdb-px-bg" id="mdb-px">
    <div class="px-box">
        <div class="px-tabs" id="mdb-px-tabs"></div>
        <div class="px-ctx" id="mdb-px-ctx"></div>
        <div class="px-head">
            <input type="text" id="mdb-px-q" placeholder="جست‌وجو">
            <select id="mdb-px-orient">
                <option value="all">همه</option>
                <option value="horizontal">افقی</option>
                <option value="vertical">عمودی</option>
            </select>
            <button type="button" class="btn pri sm" id="mdb-px-go">جست‌وجو</button>
            <button type="button" class="btn out sm" id="mdb-px-close">بستن</button>
        </div>
        <div class="px-sub">متن جایگزین (alt): <input type="text" id="mdb-px-alt" placeholder="توصیف فارسی تصویر"></div>
        <div class="px-grid" id="mdb-px-grid"></div>
        <div class="px-foot">
            <span id="mdb-px-hint"></span>
            <button type="button" class="btn sm" id="mdb-px-more" style="display:none">نتایج بیشتر</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    const form = document.getElementById('mdb-form');
    const ta = document.getElementById('mdb-content');
    const POST_ID = <?= $id ?>;
    const CSRF = <?= json_encode(Csrf::token()) ?>;
    const URLS = {
        analyze: <?= json_encode(Blog::adminUrl('analyze', ['id' => $id])) ?>,
        images: <?= json_encode(Blog::adminUrl('images', ['id' => $id])) ?>,
        image_delete: <?= json_encode(Blog::adminUrl('image_delete', ['id' => $id])) ?>,
        img_search: <?= json_encode(Blog::adminUrl('img_search', ['id' => $id])) ?>,
        img_pick: <?= json_encode(Blog::adminUrl('img_pick', ['id' => $id])) ?>,
    };
    const SITE = <?= json_encode(preg_replace('#^https?://#', '', Seo::baseUrl()), $jsonFlags) ?>;
    const BLOG_PATH = <?= json_encode(trim(Blog::config('blog_path'), '/'), $jsonFlags) ?>;
    const SUFFIX = <?= json_encode((string) Blog::config('title_suffix'), $jsonFlags) ?>;
    const SOURCES = <?= json_encode($sources, $jsonFlags) ?>;
    const COVER_SLOT = <?= json_encode(['desc' => $coverDesc, 'query' => $coverQuery], $jsonFlags) ?>;
    const PH_RE = <?= '/' . trim(substr(Markdown::PLACEHOLDER_RE, 1, strrpos(Markdown::PLACEHOLDER_RE, '/') - 1)) . '/gmu' ?>;
    let dirty = false;

    const esc = s => { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; };

    async function call(action, fd) {
        fd = fd || new FormData();
        fd.append('_csrf', CSRF);
        const r = await fetch(URLS[action], { method: 'POST', body: fd, credentials: 'same-origin' });
        let d;
        try { d = await r.json(); } catch (e) { throw new Error('پاسخ نامعتبر از سرور (' + r.status + ')'); }
        if (!r.ok || d.error) throw new Error(d.error || ('HTTP ' + r.status));
        return d;
    }

    // ───── نوار ابزار ─────
    document.querySelectorAll('.mdba .toolbar button[data-wrap]').forEach(btn => btn.addEventListener('click', () => {
        const [before, after] = btn.dataset.wrap.replace(/\\n/g, '\n').split('|');
        const s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e);
        let pre = before;
        if (/^(#|-|>)/.test(before) && s > 0 && ta.value[s - 1] !== '\n') pre = '\n' + before;
        ta.setRangeText(pre + sel + (after || ''), s, e, 'end');
        if (!sel) ta.selectionStart = ta.selectionEnd = s + pre.length;
        ta.focus(); changed();
    }));
    function insertAtCursor(text) {
        ta.setRangeText(text, ta.selectionStart, ta.selectionEnd, 'end');
        ta.focus(); changed();
    }

    // ───── شمارنده‌ها و پیش‌نمایش گوگل ─────
    function counters() {
        document.querySelectorAll('.mdba .cnt[data-cnt]').forEach(c => {
            const n = [...document.getElementById(c.dataset.cnt).value.trim()].length, min = +c.dataset.min, max = +c.dataset.max;
            c.textContent = n ? n + ' کاراکتر' : '';
            c.className = 'cnt ' + (!n ? '' : (n >= min && n <= max ? 'good' : (n < min * 0.6 || n > max * 1.15 ? 'bad' : 'warn')));
        });
        document.getElementById('mdb-serp-t').textContent = (form.seo_title.value.trim() || form.title.value.trim()) + SUFFIX;
        document.getElementById('mdb-serp-d').textContent = form.meta_desc.value.trim() || form.excerpt.value.trim() || ta.value.replace(/[#>*\[\]()!-]/g, ' ').trim().slice(0, 160);
        document.getElementById('mdb-serp-u').textContent = SITE + ' › ' + BLOG_PATH.split('/').join(' › ') + ' › ' + form.slug.value.trim();
    }

    // ───── جای خالی تصاویر ─────
    function placeholders() {
        const list = []; let m; PH_RE.lastIndex = 0;
        while ((m = PH_RE.exec(ta.value))) list.push({ line: m[0].trim(), desc: (m[1] || '').trim(), query: (m[2] || '').trim() });
        return list;
    }
    function renderTodos() {
        const list = placeholders();
        document.getElementById('mdb-todo-card').style.display = list.length ? '' : 'none';
        document.getElementById('mdb-todo').innerHTML = list.map((p, i) => `<li><span class="n">${i + 1}</span><span>${esc(p.desc || 'بدون توضیح')}${p.query ? '<br><span class="q">' + esc(p.query) + '</span>' : ''}</span>
            ${SOURCES.length ? `<button type="button" class="btn sm" data-todo="${i}">انتخاب تصویر</button>` : ''}</li>`).join('');
        document.querySelectorAll('[data-todo]').forEach(b => b.addEventListener('click', () => {
            const p = list[+b.dataset.todo];
            openPicker({ mode: 'replace', line: p.line, desc: p.desc, query: p.query, alt: p.desc });
        }));
    }

    // ───── تحلیل سئو ─────
    const groupOpen = {};
    function renderAnalysis(a) {
        const tone = a.score >= 80 ? '#22c55e' : (a.score >= 50 ? '#f59e0b' : '#ef4444');
        const st = a.stats;
        let h = `<div class="score-head"><div class="ring" style="background:conic-gradient(${tone} ${a.score}%, rgba(127,127,127,.25) 0)"><span style="color:${tone}">${a.score}</span></div>
            <div class="stats"><b>${st.words}</b> کلمه · <b>${st.reading_minutes}</b> دقیقه مطالعه<br><b>${st.internal}</b> لینک داخلی · <b>${st.external}</b> بیرونی · <b>${st.images}</b> تصویر<br>
            کلمه‌ی کلیدی: <b>${st.keyword_count}</b> بار (${st.density}٪)</div></div>`;
        a.groups.forEach(g => {
            const open = groupOpen[g.key] ?? g.checks.some(c => c.status === 'bad');
            h += `<div class="grp ${open ? 'open' : ''}" data-key="${g.key}"><div class="grp-h"><span>${g.title}</span><span class="dots">${g.checks.map(c => `<i class="s-${c.status}"></i>`).join('')}</span></div>
                <ul>${g.checks.map(c => `<li><i class="s-${c.status}"></i><span>${esc(c.text)}</span></li>`).join('')}</ul></div>`;
        });
        if (a.suggestions && a.suggestions.length) {
            h += `<div class="grp open"><div class="grp-h"><span>پیشنهاد لینک داخلی</span></div><ul class="sugg" style="display:block">${a.suggestions.map(s =>
                `<li>«${esc(s.phrase)}» → ${esc(s.type)}: <code>${esc(s.url)}</code> <button type="button" data-link="${esc(s.url)}" data-phrase="${esc(s.phrase)}">لینک کن</button></li>`).join('')}</ul></div>`;
        }
        const box = document.getElementById('mdb-analysis');
        box.innerHTML = h;
        box.querySelectorAll('.grp-h').forEach(el => el.addEventListener('click', () => { const g = el.parentElement; g.classList.toggle('open'); groupOpen[g.dataset.key] = g.classList.contains('open'); }));
        box.querySelectorAll('button[data-link]').forEach(b => b.addEventListener('click', () => linkPhrase(b.dataset.phrase, b.dataset.link)));
    }
    function linkPhrase(phrase, url) {
        const re = new RegExp('(^|[^\\[\\p{L}])(' + phrase.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')(?![^\\[]*\\])', 'u');
        const m = re.exec(ta.value);
        if (!m) { alert('این عبارت دقیقاً با همین املا پیدا نشد؛ دستی لینکش کن.'); return; }
        const at = m.index + m[1].length;
        ta.value = ta.value.slice(0, at) + '[' + m[2] + '](' + url + ')' + ta.value.slice(at + m[2].length);
        changed();
    }

    let timer = null;
    function changed() {
        dirty = true; counters(); renderTodos();
        clearTimeout(timer);
        document.getElementById('mdb-an-status').textContent = '...';
        timer = setTimeout(analyze, 1100);
    }
    async function analyze() {
        const fd = new FormData(form);
        ['cover_file', '_csrf'].forEach(k => fd.delete(k));
        try { renderAnalysis(await call('analyze', fd)); document.getElementById('mdb-an-status').textContent = 'به‌روز'; }
        catch (e) { document.getElementById('mdb-an-status').textContent = 'خطا در تحلیل'; }
    }
    form.addEventListener('input', e => { if (e.target.type !== 'file') changed(); });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    ta.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); dirty = false; form.requestSubmit(form.querySelector('[value=save]')); }
    });

    // ───── تصاویر آپلودی ─────
    function renderImages(list) {
        document.getElementById('mdb-imgs').innerHTML = list.map(i => `<div class="img-item"><img src="${esc(i.url)}" alt="" loading="lazy"><div><span>${esc(i.name)}</span>
            <button type="button" data-ins="${esc(i.url)}">درج</button><button type="button" class="del" data-del="${esc(i.name)}">×</button></div></div>`).join('');
        document.querySelectorAll('[data-ins]').forEach(b => b.addEventListener('click', () => insertAtCursor('\n![توصیف تصویر](' + b.dataset.ins + ')\n')));
        document.querySelectorAll('[data-del]').forEach(b => b.addEventListener('click', async () => {
            if (!confirm('تصویر حذف بشه؟ اگه در متن استفاده شده، اون‌جا خراب می‌شه.')) return;
            const fd = new FormData(); fd.append('name', b.dataset.del);
            try { renderImages((await call('image_delete', fd)).images); } catch (e) { alert(e.message); }
        }));
    }
    document.getElementById('mdb-upload').addEventListener('change', async e => {
        const fd = new FormData();
        for (const f of e.target.files) fd.append('images[]', f);
        try { const d = await call('images', fd); renderImages(d.images); if (d.warnings && d.warnings.length) alert(d.warnings.join('\n')); }
        catch (err) { alert(err.message); }
        e.target.value = '';
    });

    // ───── انتخابگر تصویر (چند منبع) ─────
    let ctx = null, src = null, page = 1, query = '', shown = 0;
    const $ = id => document.getElementById(id);
    function openPicker(c) {
        ctx = c;
        $('mdb-px-alt').value = c.alt || '';
        $('mdb-px-ctx').innerHTML = c.mode === 'cover' ? (c.desc ? 'کاور پیشنهادی: <b>' + esc(c.desc) + '</b>' : 'انتخاب <b>کاور</b>')
            : (c.mode === 'replace' ? 'تصویر برای: <b>' + esc(c.desc || 'بدون توضیح') + '</b>' : 'درج تصویر در <b>محل مکان‌نما</b>');
        $('mdb-px-tabs').innerHTML = SOURCES.map(s => `<button type="button" data-src="${esc(s.key)}">${esc(s.label)}</button>`).join('');
        $('mdb-px-tabs').querySelectorAll('button').forEach(b => b.addEventListener('click', () => selectSource(b.dataset.src)));
        $('mdb-px').classList.add('open');
        selectSource(SOURCES[0].key);
    }
    function selectSource(key) {
        src = SOURCES.find(s => s.key === key);
        $('mdb-px-tabs').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.src === key));
        $('mdb-px-hint').textContent = src.hint || '';
        const q = src.query ? (ctx.query || '') : (ctx.desc || '');
        $('mdb-px-q').value = q;
        $('mdb-px-q').dir = src.query ? 'ltr' : 'rtl';
        search(true);
    }
    function closePicker() { $('mdb-px').classList.remove('open'); ctx = null; }
    async function search(reset) {
        const grid = $('mdb-px-grid');
        if (reset) { page = 1; shown = 0; query = $('mdb-px-q').value.trim(); grid.innerHTML = '<div class="px-msg">در حال جست‌وجو...</div>'; }
        const fd = new FormData();
        fd.append('src', src.key); fd.append('q', query); fd.append('page', page); fd.append('orientation', $('mdb-px-orient').value);
        try {
            const d = await call('img_search', fd);
            if (reset) grid.innerHTML = '';
            if (!d.hits.length && reset) { grid.innerHTML = '<div class="px-msg">' + (query ? 'نتیجه‌ای پیدا نشد؛ عبارت دیگه‌ای امتحان کن.' : 'عبارتی برای جست‌وجو بنویس.') + '</div>'; $('mdb-px-more').style.display = 'none'; return; }
            d.hits.forEach(h => {
                const b = document.createElement('button');
                b.type = 'button'; b.title = h.title || '';
                b.innerHTML = `<img src="${esc(h.thumb)}" alt="" loading="lazy"><span>${esc(h.title || '')}${h.width ? ' · ' + h.width + '×' + h.height : ''}</span>`;
                b.addEventListener('click', () => pick(h, b));
                grid.appendChild(b);
            });
            shown += d.hits.length;
            $('mdb-px-more').style.display = d.total > shown ? '' : 'none';
        } catch (e) {
            grid.innerHTML = '<div class="px-msg">' + esc(e.message) + '</div>';
        }
    }
    async function pick(h, btn) {
        if (!ctx) return;
        const alt = $('mdb-px-alt').value.trim();
        if (ctx.mode !== 'cover' && !alt && !confirm('متن جایگزین (alt) خالیه. بدون alt ادامه بدیم؟')) return;
        btn.style.opacity = '.4'; btn.disabled = true;
        const fd = new FormData();
        fd.append('src', src.key); fd.append('hit', JSON.stringify(h)); fd.append('alt', alt);
        fd.append('target', ctx.mode === 'cover' ? 'cover' : 'inline');
        try {
            const d = await call('img_pick', fd);
            if (d.images) renderImages(d.images);
            if (ctx.mode === 'cover') {
                $('mdb-cover-prev').innerHTML = '<img src="' + esc(d.cover) + '" alt="">';
                $('mdb-cover-credit').textContent = d.credit || '';
                const slot = $('mdb-cover-slot'); if (slot) slot.remove();
                const ca = $('mdb-cover-alt'); if (!ca.value.trim()) ca.value = d.alt || alt;
                changed();
            } else if (ctx.mode === 'replace' && ta.value.includes(ctx.line)) {
                ta.value = ta.value.replace(ctx.line, d.markdown); changed();
            } else {
                insertAtCursor('\n' + d.markdown + '\n');
            }
            closePicker();
        } catch (e) { alert(e.message); btn.style.opacity = ''; btn.disabled = false; }
    }
    if (SOURCES.length) {
        $('mdb-px-go').addEventListener('click', () => search(true));
        $('mdb-px-q').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(true); } });
        $('mdb-px-orient').addEventListener('change', () => search(true));
        $('mdb-px-more').addEventListener('click', () => { page++; search(false); });
        $('mdb-px-close').addEventListener('click', closePicker);
        $('mdb-px').addEventListener('click', e => { if (e.target.id === 'mdb-px') closePicker(); });
        $('mdb-pick-inline').addEventListener('click', () => openPicker({ mode: 'insert' }));
        $('mdb-pick-cover').addEventListener('click', () => openPicker({ mode: 'cover', desc: COVER_SLOT.desc, query: COVER_SLOT.query, alt: $('mdb-cover-alt').value || COVER_SLOT.desc }));
        document.body.appendChild($('mdb-px')).classList.add('mdba');
    }

    renderImages(<?= json_encode($images, $jsonFlags) ?>);
    renderAnalysis(<?= json_encode($analysis, $jsonFlags) ?>);
    counters(); renderTodos();
})();
</script>
