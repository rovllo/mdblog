<?php
use MdBlog\Blog;
use MdBlog\Csrf;
use MdBlog\Settings;

$activeKey   = (string) ($px['key'] ?? '');
$savedKey    = (string) ($pxSaved['key'] ?? '');
$codeKey     = (string) ($pxCode['key'] ?? '');
$keySource   = $savedKey !== '' ? 'panel' : ($codeKey !== '' ? 'code' : '');
?>
<style>
.mdba .set-form label{display:block;font-size:12px;color:var(--a-muted);margin:14px 0 6px}
.mdba .set-form label:first-of-type{margin-top:0}
.mdba .set-form input[type=text],.mdba .set-form input[type=password]{width:100%;max-width:520px}
.mdba .set-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:16px}
.mdba .badge{display:inline-block;font-size:11px;padding:2px 8px;border-radius:20px;border:1px solid var(--a-border);color:var(--a-muted)}
.mdba .badge.on{color:var(--a-accent);border-color:var(--a-accent)}
</style>
<p style="margin:0 0 14px"><a href="<?= htmlspecialchars(Blog::adminUrl()) ?>" class="btn sm">→ بازگشت به پست‌ها</a></p>

<?php if (!$writable): ?>
    <div class="flash err">پوشه‌ی data_dir قابل نوشتن نیست؛ تنظیمات ذخیره نمی‌شه. به کاربر وب‌سرور (مثلاً IIS_IUSRS) اجازه‌ی نوشتن روی این پوشه رو بده.</div>
<?php endif; ?>

<div class="card">
    <div class="card-h">
        جست‌وجوی عکس از Pixabay
        <?php if ($activeKey !== ''): ?>
            <span class="badge on">فعال<?= $keySource === 'code' ? ' (از فایل تنظیمات سایت)' : '' ?></span>
        <?php else: ?>
            <span class="badge">غیرفعال</span>
        <?php endif; ?>
    </div>
    <div class="card-b">
        <form method="post" action="<?= htmlspecialchars(Blog::adminUrl('settings_save')) ?>" class="set-form" autocomplete="off">
            <?= Csrf::field() ?>

            <label>کلید API</label>
            <input type="password" name="px_key" class="ltr"
                   placeholder="<?= $savedKey !== '' ? htmlspecialchars(Settings::mask($savedKey)) . ' — برای تغییر، کلید جدید رو وارد کن' : 'کلید API رو اینجا وارد کن' ?>">
            <p class="hint">کلید رایگان رو بعد از ثبت‌نام از <a href="https://pixabay.com/api/docs/" target="_blank" rel="noopener" class="ltr">pixabay.com/api/docs</a> بگیر. اگه خالی بذاری، کلید فعلی حفظ می‌شه.</p>
            <?php if ($savedKey !== ''): ?>
                <label style="display:flex;gap:6px;align-items:center;color:var(--a-text)"><input type="checkbox" name="px_clear" value="1"> حذف کلید ذخیره‌شده<?= $codeKey !== '' ? ' (کلید فایل تنظیمات سایت استفاده می‌شه)' : '' ?></label>
            <?php endif; ?>

            <label>پراکسی (اختیاری)</label>
            <input type="text" name="px_proxy" class="ltr" value="<?= htmlspecialchars((string) ($pxSaved['proxy'] ?? '')) ?>"
                   placeholder="<?= htmlspecialchars((string) ($pxCode['proxy'] ?? '') ?: 'socks5h://127.0.0.1:1080') ?>">
            <p class="hint">فقط وقتی لازمه که Pixabay از سرور سایت باز نمی‌شه (مثلاً سرور داخل ایران، با تونل SSH به سرور خارج).</p>

            <div class="set-row">
                <button class="btn pri">ذخیره</button>
                <?php if ($activeKey !== ''): ?>
                    <button class="btn" formaction="<?= htmlspecialchars(Blog::adminUrl('settings_test')) ?>">تست اتصال</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
