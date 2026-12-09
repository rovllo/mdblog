# mdblog

بلاگ مشترک سایت‌ها: نوشتن پست با هوش مصنوعی در قالب Markdown، آپلود فایل، ویرایشگر با تحلیل سئوی فارسی، انتخاب تصویر از چند منبع و انتشار.
PHP 8.1+ بدون Composer و بدون فریم‌ورک؛ با PDO و MySQL/MariaDB.

هر سایت یک کپی از این پکیج رو در `lib/mdblog/` داره و فقط تنظیمات و افزونه‌ی خودش رو می‌نویسه. تفاوت‌های سایت‌ها (محصولات روشنا، آلبوم‌های نوریک، متن‌های دعوت به اقدام، رنگ‌ها و ...) هیچ‌وقت داخل پکیج نوشته نمی‌شن.

| سایت | افزونه | تنظیمات |
|---|---|---|
| روشنا چاپ | `ShopExtension` — محصولات، `[product:]`، `[products:]` | `site/classes/RoshanaBlog/Setup.php` |
| نوریک استودیو | `GalleryExtension` — آلبوم‌ها، `[album:]`، `[photo:]`، انتخابگر عکس‌های سایت | `site/app/Blog/Setup.php` |

---

## امکانات

- **وارد کردن فایل md** با front matter (عنوان، slug، توضیح متا، کلمه‌ی کلیدی، دسته، FAQ، مرتبط‌ها، کاور) + تصاویر همراه
- **ویرایشگر** با تحلیل سئوی زنده (یکسان‌سازی ی/ک و نیم‌فاصله، تراکم کلمه‌ی کلیدی، تداخل با پست‌های دیگه، خوانایی، لینک‌ها، تصاویر)، پیش‌نمایش گوگل و پیشنهاد لینک داخلی
- **جای خالی تصویر** `[image: توضیح | english query]` (و شکل قدیمی `[photo-slot: توضیح]`) و `cover_slot` برای کاور؛ تا پر نشدن، پست منتشر نمی‌شه
- **انتخابگر تصویر چندمنبعی**: Pixabay (دانلود روی سرور خود سایت، با نام عکاس) و منابع هر سایت
- انتشار فوری یا زمان‌بندی‌شده، پیش‌نمایش پیش‌نویس برای مدیر
- **راهنمای نوشتن برای هوش مصنوعی** که هر بار از اطلاعات به‌روز سایت ساخته می‌شه
- صفحه‌های عمومی: لیست، دسته، پست (فهرست مطالب، FAQ، اشتراک‌گذاری، مطالب مرتبط)، فید RSS، داده‌ی ساختاریافته (BlogPosting، Breadcrumb، FAQPage)

---

## نصب در یک سایت

۱. کپی پکیج داخل مخزن سایت (بیرون از ریشه‌ی وب):

```bash
php bin/install.php ../mysite/lib/mdblog
```

۲. بوت در شروع برنامه:

```php
require dirname(__DIR__) . '/lib/mdblog/autoload.php';
MdBlog\Blog::boot([ /* تنظیمات — پایین */ ]);
```

۳. بخش عمومی (هر جا که مسیر درخواست به دست میاد):

```php
if (MdBlog\Blog::front()->handle($_SERVER['REQUEST_URI'])) exit;
```

۴. پنل (فقط بعد از چک لاگین مدیر):

```php
MdBlog\Blog::admin()->handle();   // همه‌ی صفحه‌ها و عمل‌ها با پارامتر a
```

جدول‌ها با اولین اتصال خودکار ساخته یا به‌روز می‌شن (با جدول‌های قبلی نوریک و روشنا سازگاره).

۵. نقشه‌ی سایت و صفحه‌ی اول: `Blog::sitemapUrls()` و `Blog::latest(3)`.

---

## به‌روزرسانی سایت‌ها بعد از تغییر پکیج

```bash
cd mdblog
php bin/install.php ../roshanachap/lib/mdblog
php bin/install.php ../noorikstudio/lib/mdblog
```

بعد هر مخزن رو کامیت و push کن و از صفحه‌ی «به‌روزرسانی» پنل همون سایت نصبش کن. نسخه‌ی نصب‌شده در `lib/mdblog/INSTALLED` نوشته می‌شه.
**فایل‌های `lib/mdblog` داخل سایت‌ها رو مستقیم ویرایش نکن**؛ با نصب بعدی پاک می‌شن.

---

## تنظیمات

| کلید | توضیح |
|---|---|
| `pdo` | شیء PDO یا تابعی که برمی‌گردونه (اتصال فقط وقتی لازم شد باز می‌شه) |
| `tables` | `['posts' => 'posts', 'categories' => 'post_categories']` |
| `url` | آدرس کامل سایت |
| `site_name`، `title_suffix` | نام سایت (نویسنده، مسیر صفحه) و پسوند عنوان در پیش‌نمایش گوگل |
| `blog_path`، `blog_title`، `blog_description`، `per_page` | آدرس و متن‌های بلاگ |
| `upload_dir`، `upload_url` | پوشه و آدرس تصاویر پست‌ها (`{id}/file.webp`) |
| `data_dir` | پوشه‌ی بیرون از وب برای کش Pixabay و نشانه‌ی ساخت جدول‌ها |
| `default_categories` | `[['slug', 'نام'], ...]` — فقط وقتی جدول دسته‌ها تازه ساخته می‌شه |
| `is_admin` | `fn(): bool` — نمایش پیش‌نویس و اجازه‌ی پنل |
| `csrf_token` | اختیاری: `fn(): string` توکن CSRF خود سایت (اگه middleware سایت فیلد `_csrf` رو چک می‌کنه) |
| `admin_url` | آدرس پنل بلاگ، مثل `/admin/blog` یا `/admin/blog.php` |
| `admin_layout` | `fn(string $title, string $html)` — چاپ صفحه داخل قالب پنل سایت |
| `front_layout` | `fn(MdBlog\Page $page)` — چاپ صفحه داخل قالب سایت (`$page->headTags()` تگ‌های head آماده رو داره) |
| `og_image` | اختیاری: `fn(array $post): ?string` |
| `author`، `publisher_id`، `home_crumb` | داده‌ی ساختاریافته و اولین آیتم مسیر صفحه |
| `cta` | `['' => ['text','label','url'], 'upload' => [...]]` → `[cta]` و `[cta:upload]` |
| `conversion` | `['label' => 'صفحه‌ی سفارش', 'patterns' => ['#^/order#']]` برای بررسی لینک تبدیل |
| `link_phrases` | `[['ثبت سفارش', '/order', 'عنوان'], ...]` برای پیشنهاد لینک داخلی |
| `main_pages` | `[['/order', 'توضیح'], ...]` در راهنمای نوشتن |
| `guide` | `intro`، `rules`، `audience_example`، `filename` — بخش‌های مخصوص سایت در راهنما |
| `pixabay` | `['key' => ..., 'proxy' => 'socks5h://127.0.0.1:1080']` — بدون key غیرفعاله. از پنل (تنظیمات بلاگ) هم قابل تنظیمه؛ مقدار پنل در `data_dir/settings.json` ذخیره می‌شه و بر مقدار کد اولویت داره |
| `theme` | رنگ‌های بخش عمومی: `accent`، `accent-2`، `on-accent`، `text`، `heading`، `muted`، `surface`، `border`، `img-bg`، `max` |
| `require_images_before_publish` | پیش‌فرض `true` |
| `extensions` | آرایه‌ای از `MdBlog\Extension` |

پنل از متغیرهای CSS پنل خود سایت (`--surface`، `--surface2`، `--border`، `--text`، `--muted`، `--accent`) استفاده می‌کنه؛ با `--mdb-a-*` هم می‌شه جداگانه تعیین‌شون کرد.

---

## افزونه (Extension)

همه‌ی متدها اختیاری‌اند:

| متد | کاربرد |
|---|---|
| `shortcodes()` | `['name' => fn(string $arg, ?int $count, bool $preview): string]` → `[name:arg\|N]` |
| `shortcodeDocs()` | توضیح کدها برای راهنما |
| `related()` | «مرتبط‌ها» زیر پست: `key` (فیلد front matter)، `label`، `options`، `resolve`، `render`، `doc`، `example` |
| `importMeta()` | فیلدهای اضافه‌ی فایل md (مثلاً `cover_photo`) |
| `guideFields()`، `guideRules()`، `guideCatalog()` | بخش‌های راهنمای نوشتن |
| `linkCandidates()` | عبارت‌ها و آدرس‌ها برای پیشنهاد لینک داخلی |
| `conversionPatterns()` | الگوهای آدرس صفحه‌های تبدیل |
| `imageSources()` | منابع انتخابگر تصویر (`MdBlog\ImageSource`) |
| `frontCss()` | CSS بلوک‌های کدهای کوتاه (زیر `.mdb`) |

### منبع تصویر (ImageSource)

`key()`، `label()`، `hint()`، `prefersQuery()` (جست‌وجو با بخش انگلیسی جای خالی یا با توضیح فارسی)،
`search($q, $page, $orientation)` → `['total', 'hits' => [['id','thumb','title','width','height','data'?]]]`،
`thumb($ref)` (برای نمایش تصویر کوچک از طریق سرور؛ وگرنه `null`) و
`pick($hit, $postId, $alt, $target)` → `['markdown' => ...]` برای داخل متن یا `['cover' => url, 'credit' => ...]` برای کاور.

---

## ساختار

```
autoload.php
bin/install.php          کپی پکیج در یک سایت
src/                     Blog، Post، Category، Markdown، SeoAnalyzer، Importer، WritingGuide، ...
src/Http/                Front (صفحه‌های عمومی)، Admin (پنل)
src/Sources/Pixabay.php
src/Text/                Parsedown (MIT)، FrontMatter، PersianText، Jalali
views/admin, views/front
```

Parsedown 1.8.0 — © Emanuil Rusev، MIT License.
