<?php use MdBlog\Blog; ?>
<style>
.mdba .g-body{font-size:13.5px;line-height:2.1}
.mdba .g-body h1{font-size:19px;color:var(--a-accent);margin:0 0 12px}
.mdba .g-body h2{font-size:16px;margin:26px 0 10px;padding-top:14px;border-top:1px solid var(--a-border)}
.mdba .g-body h3{font-size:14px;color:var(--a-accent);margin:18px 0 8px}
.mdba .g-body p,.mdba .g-body ul,.mdba .g-body ol{margin:0 0 10px}
.mdba .g-body ul,.mdba .g-body ol{padding-right:22px}
.mdba .g-body code{background:rgba(0,0,0,.25);border:1px solid var(--a-border);border-radius:4px;padding:1px 6px;font-size:12px;direction:ltr;display:inline-block;font-family:Consolas,monospace}
.mdba .g-body pre{background:rgba(0,0,0,.25);border:1px solid var(--a-border);border-radius:10px;padding:14px;overflow-x:auto;direction:ltr;text-align:left;margin:0 0 12px}
.mdba .g-body pre code{border:none;padding:0;display:block;white-space:pre}
.mdba .g-body table{font-size:12.5px;margin-bottom:12px}
.mdba .g-body th,.mdba .g-body td{border:1px solid var(--a-border);padding:7px 10px;vertical-align:top}
.mdba .g-body th{background:var(--a-surface2);color:var(--a-text)}
.mdba .g-body blockquote{border-right:3px solid var(--a-accent);background:var(--a-surface2);padding:10px 16px;border-radius:6px;margin:0 0 12px}
</style>

<div class="flash info">این متن رو کامل به هوش مصنوعی بده (کپی یا فایل)، بعد موضوع پست رو بگو. اطلاعات داخلش هر بار از روی سایت ساخته می‌شه؛ قبل از هر پست جدید، نسخه‌ی تازه رو بردار.</div>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
    <button type="button" class="btn pri" id="mdb-copy-guide"><span>کپی کل راهنما</span></button>
    <a href="<?= htmlspecialchars(Blog::adminUrl('guide_download')) ?>" class="btn">دانلود فایل md</a>
    <a href="<?= htmlspecialchars(Blog::adminUrl()) ?>" class="btn out">→ بازگشت به پست‌ها</a>
</div>

<div class="card"><div class="card-b g-body"><?= $rendered ?></div></div>
<textarea id="mdb-guide-raw" style="position:fixed;top:0;right:0;width:1px;height:1px;opacity:0;pointer-events:none" readonly tabindex="-1" aria-hidden="true"><?= htmlspecialchars($guide) ?></textarea>

<script>
document.getElementById('mdb-copy-guide').addEventListener('click', function () {
    var raw = document.getElementById('mdb-guide-raw'), span = this.querySelector('span');
    var done = function () { span.textContent = 'کپی شد ✓'; setTimeout(function () { span.textContent = 'کپی کل راهنما'; }, 1800); };
    var fallback = function () { raw.select(); document.execCommand('copy'); done(); };
    if (navigator.clipboard) navigator.clipboard.writeText(raw.value).then(done, fallback); else fallback();
});
</script>
