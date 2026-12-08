<?php
/**
 * استایل بخش عمومی — همه زیر .mdb تا با CSS سایت تداخل نکنه.
 * رنگ‌ها با متغیرهای --mdb-* از تنظیمات theme میان (کلیدها بدون پیشوند: accent، text، ...).
 */
if (defined('MDBLOG_FRONT_CSS')) {
    return;
}
define('MDBLOG_FRONT_CSS', true);

$theme = array_replace([
    'text'      => '#d7dee8',
    'heading'   => '#ffffff',
    'muted'     => '#94a3b8',
    'accent'    => '#ff6b35',
    'accent-2'  => null,
    'on-accent' => '#ffffff',
    'surface'   => 'rgba(255,255,255,0.04)',
    'border'    => 'rgba(255,255,255,0.09)',
    'img-bg'    => 'rgba(0,0,0,0.25)',
    'max'       => '1180px',
], (array) \MdBlog\Blog::config('theme', []));
$theme['accent-2'] ??= $theme['accent'];
$vars = '';
foreach ($theme as $k => $v) {
    if (preg_match('/^[a-z0-9-]+$/', $k) && !preg_match('/[;{}<>]/', (string) $v)) {
        $vars .= "--mdb-{$k}:{$v};";
    }
}
$extCss = implode("\n", array_map(fn ($e) => $e->frontCss(), \MdBlog\Blog::extensions()));
?>
<style>
.mdb{<?= $vars ?>--mdb-grad:linear-gradient(135deg,var(--mdb-accent) 0%,var(--mdb-accent-2) 100%);color:var(--mdb-text);width:100%;max-width:var(--mdb-max);margin:0 auto;padding:30px 24px 80px;direction:rtl;text-align:right}
.mdb *{box-sizing:border-box}
.mdb a{color:inherit}
.mdb .mdb-crumb{font-size:12.5px;color:var(--mdb-muted);margin-bottom:14px}
.mdb .mdb-crumb a{color:var(--mdb-muted);text-decoration:none}
.mdb .mdb-crumb a:hover{color:var(--mdb-accent)}
.mdb .blog-head{text-align:center;max-width:700px;margin:0 auto 26px}
.mdb .blog-head h1{font-size:26px;margin:0 0 10px;color:var(--mdb-heading)}
.mdb .blog-head p{color:var(--mdb-muted);font-size:14px;line-height:2;margin:0}
.mdb .blog-cats{display:flex;justify-content:center;flex-wrap:wrap;gap:8px;margin-bottom:34px}
.mdb .blog-cats a{font-size:13px;text-decoration:none;border:1px solid var(--mdb-border);background:var(--mdb-surface);border-radius:20px;padding:6px 16px;transition:.2s}
.mdb .blog-cats a:hover{color:var(--mdb-accent)}
.mdb .blog-cats a.active{background:var(--mdb-grad);color:var(--mdb-on-accent);border-color:transparent}
.mdb .post-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.mdb .post-card{display:flex;flex-direction:column;text-decoration:none;background:var(--mdb-surface);border:1px solid var(--mdb-border);border-radius:16px;overflow:hidden;transition:transform .3s,box-shadow .3s}
.mdb .post-card:hover{transform:translateY(-4px);box-shadow:0 14px 40px rgba(0,0,0,.3)}
.mdb .post-card .cv{aspect-ratio:16/10;background:var(--mdb-img-bg);overflow:hidden}
.mdb .post-card .cv img{width:100%;height:100%;object-fit:cover;transition:transform .6s;display:block}
.mdb .post-card:hover .cv img{transform:scale(1.04)}
.mdb .post-card .bd{padding:16px 18px 18px;display:flex;flex-direction:column;flex:1}
.mdb .post-card .cat{font-size:11.5px;color:var(--mdb-accent);margin-bottom:6px}
.mdb .post-card h2{font-size:16px;color:var(--mdb-heading);line-height:1.8;margin:0 0 8px}
.mdb .post-card p{font-size:13px;color:var(--mdb-muted);line-height:1.9;flex:1;margin:0}
.mdb .post-card .mt{font-size:11.5px;color:var(--mdb-muted);opacity:.8;margin-top:12px}
.mdb .post-card.featured{grid-column:span 3;flex-direction:row}
.mdb .post-card.featured .cv{flex:1.3;aspect-ratio:auto;min-height:320px}
.mdb .post-card.featured .bd{flex:1;padding:30px;justify-content:center}
.mdb .post-card.featured h2{font-size:22px}
.mdb .post-card.featured p{flex:0;font-size:14px}
.mdb .blog-empty{text-align:center;color:var(--mdb-muted);padding:60px 0}
.mdb .pager{display:flex;justify-content:center;gap:6px;margin-top:40px}
.mdb .pager a,.mdb .pager span{min-width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid var(--mdb-border);text-decoration:none;font-size:13px;padding:0 10px}
.mdb .pager span.cur{background:var(--mdb-grad);color:var(--mdb-on-accent);border-color:transparent}
.mdb .preview-bar{background:rgba(247,147,30,.12);border:1px solid rgba(247,147,30,.4);color:#fbbf75;border-radius:10px;padding:10px 16px;font-size:13px;margin-bottom:20px}
.mdb .preview-bar a{color:#fbbf75}
.mdb .post-header{max-width:780px;margin:0 auto 24px;text-align:center}
.mdb .post-header .cat{display:inline-block;font-size:12px;color:var(--mdb-accent);text-decoration:none;border:1px solid var(--mdb-border);border-radius:20px;padding:3px 14px;margin-bottom:14px}
.mdb .post-header h1{font-size:28px;line-height:1.7;color:var(--mdb-heading);margin:0 0 12px}
.mdb .post-header .mt{font-size:13px;color:var(--mdb-muted)}
.mdb .post-cover{max-width:1000px;margin:0 auto 34px;border-radius:16px;overflow:hidden;background:var(--mdb-img-bg)}
.mdb .post-cover img{width:100%;display:block;max-height:560px;object-fit:cover}
.mdb .post-cover figcaption,.mdb .article figcaption{text-align:center;font-size:12px;color:var(--mdb-muted);padding:8px 10px 0}
.mdb .post-layout{display:grid;grid-template-columns:minmax(0,740px) 240px;gap:48px;justify-content:center}
.mdb .post-layout.no-toc{grid-template-columns:minmax(0,740px)}
.mdb .toc{position:sticky;top:90px;align-self:start;font-size:13px;border-right:2px solid var(--mdb-border);padding-right:16px}
.mdb .toc b{display:block;color:var(--mdb-heading);font-size:13.5px;margin-bottom:10px}
.mdb .toc a{display:block;color:var(--mdb-muted);text-decoration:none;padding:4px 0;line-height:1.7}
.mdb .toc a.l3{padding-right:12px;font-size:12.5px}
.mdb .toc a:hover,.mdb .toc a.on{color:var(--mdb-accent)}
.mdb .article{font-size:16.5px;line-height:2.15;color:var(--mdb-text);user-select:text}
.mdb .article>*{margin-top:0;margin-bottom:0}
.mdb .article>*+*{margin-top:1.1em}
.mdb .article h2{font-size:22px;color:var(--mdb-heading);margin-top:1.9em;line-height:1.7;scroll-margin-top:90px}
.mdb .article h3{font-size:18px;color:var(--mdb-heading);margin-top:1.5em;scroll-margin-top:90px}
.mdb .article a{color:var(--mdb-accent);text-decoration:none;border-bottom:1px solid currentColor}
.mdb .article strong{color:var(--mdb-heading)}
.mdb .article ul,.mdb .article ol{padding-right:24px}
.mdb .article li+li{margin-top:.35em}
.mdb .article blockquote{border-right:3px solid var(--mdb-accent);background:var(--mdb-surface);padding:12px 18px;border-radius:8px;margin-right:0;margin-left:0}
.mdb .article img{max-width:100%;height:auto;border-radius:12px;display:block;margin:0 auto}
.mdb .article figure{margin-right:0;margin-left:0}
.mdb .article code{background:var(--mdb-img-bg);border:1px solid var(--mdb-border);border-radius:4px;padding:1px 6px;font-size:14px}
.mdb .article hr{border:none;border-top:1px solid var(--mdb-border)}
.mdb .table-wrap{overflow-x:auto}
.mdb .article table{width:100%;border-collapse:collapse;font-size:14.5px}
.mdb .article th,.mdb .article td{border:1px solid var(--mdb-border);padding:9px 12px;text-align:right}
.mdb .article th{background:var(--mdb-surface);color:var(--mdb-heading)}
.mdb .mdb-img-todo{border:2px dashed rgba(247,147,30,.5);border-radius:12px;padding:22px;text-align:center;color:#fbbf75;font-size:13.5px;background:rgba(247,147,30,.05)}
.mdb .post-cta{background:var(--mdb-surface);border:1px solid var(--mdb-border);border-radius:14px;padding:22px;text-align:center}
.mdb .post-cta p{margin:0 0 12px;color:var(--mdb-heading)}
.mdb .article .post-cta a,.mdb .post-cta a{display:inline-block;background:var(--mdb-grad);color:var(--mdb-on-accent)!important;border:none!important;font-weight:bold;font-size:14.5px;padding:11px 26px;border-radius:10px}
.mdb .post-faq{margin-top:46px}
.mdb .post-faq h2{font-size:21px;color:var(--mdb-heading);margin:0 0 14px}
.mdb .post-faq details{background:var(--mdb-surface);border:1px solid var(--mdb-border);border-radius:12px;margin-bottom:8px}
.mdb .post-faq summary{cursor:pointer;padding:14px 18px;color:var(--mdb-heading);font-size:15px;list-style:none;display:flex;justify-content:space-between;gap:10px}
.mdb .post-faq summary::-webkit-details-marker{display:none}
.mdb .post-faq summary::after{content:'+';color:var(--mdb-accent);font-size:18px}
.mdb .post-faq details[open] summary::after{content:'−'}
.mdb .post-faq details p{padding:0 18px 16px;margin:0;color:var(--mdb-muted);font-size:14.5px;line-height:2}
.mdb .post-share{display:flex;gap:8px;flex-wrap:wrap;margin-top:34px;padding-top:20px;border-top:1px solid var(--mdb-border);align-items:center;font-size:13px;color:var(--mdb-muted)}
.mdb .post-share a,.mdb .post-share button{font-family:inherit;display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--mdb-text);text-decoration:none;background:var(--mdb-surface);border:1px solid var(--mdb-border);border-radius:8px;padding:7px 12px;cursor:pointer}
.mdb .post-share a:hover,.mdb .post-share button:hover{color:var(--mdb-accent)}
.mdb .post-section{max-width:1000px;margin:54px auto 0}
.mdb .post-section h2{font-size:18px;color:var(--mdb-heading);margin:0 0 16px}
.mdb .rel-posts{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.mdb .rel-posts a{text-decoration:none;background:var(--mdb-surface);border:1px solid var(--mdb-border);border-radius:14px;overflow:hidden}
.mdb .rel-posts .cv{aspect-ratio:16/10;background:var(--mdb-img-bg)}
.mdb .rel-posts img{width:100%;height:100%;object-fit:cover;display:block}
.mdb .rel-posts h3{font-size:14px;color:var(--mdb-heading);line-height:1.8;padding:12px 14px;margin:0}
.mdb .mdb-404{text-align:center;padding:80px 0}
.mdb .mdb-404 h1{font-size:26px;margin:0 0 12px;color:var(--mdb-heading)}
.mdb .mdb-404 a{color:var(--mdb-accent)}
<?= $extCss ?>

@media (max-width:1000px){.mdb .post-grid{grid-template-columns:1fr 1fr}.mdb .post-card.featured{grid-column:span 2}.mdb .post-layout{grid-template-columns:minmax(0,1fr)}.mdb .toc{display:none}}
@media (max-width:680px){.mdb{padding:22px 16px 60px}.mdb .post-grid,.mdb .rel-posts{grid-template-columns:1fr}.mdb .post-card.featured{grid-column:span 1;flex-direction:column}.mdb .post-card.featured .cv{min-height:0;aspect-ratio:16/10}.mdb .post-card.featured .bd{padding:18px}.mdb .post-card.featured h2{font-size:18px}.mdb .post-header h1{font-size:22px}.mdb .article{font-size:15.5px}.mdb .article h2{font-size:19px}}
</style>
