<?php

namespace MdBlog;

/**
 * تحلیل‌گر سئوی پست — مخصوص متن فارسی.
 * ─────────────────────────────────────────────────────────
 * تفاوت‌ها با افزونه‌هایی مثل Yoast:
 *  - یکسان‌سازی ی/ي و ک/ك و نیم‌فاصله موقع پیدا کردن کلمه‌ی کلیدی
 *  - کلمات ربط فارسی برای خوانایی
 *  - هشدار تداخل کلمه‌ی کلیدی با پست‌های دیگه
 *  - پیشنهاد لینک داخلی خودکار به پست‌ها و صفحه‌های افزونه‌ها
 *  - بررسی لینک به صفحه‌ی تبدیل (سفارش، محصول، ...)
 *  - هشدار جای خالی تصاویری که هنوز پر نشده‌اند
 *  - پشتیبانی از کلمات کلیدی هم‌خانواده (با کاما بعد از کلمه‌ی اصلی)
 *
 * ورودی: آرایه‌ی پست (title, seo_title, meta_desc, focus_keyword, slug,
 *        content_md, cover, cover_alt, faq, id)
 */
final class SeoAnalyzer
{
    public const TITLE_MIN = 30;
    public const TITLE_MAX = 60;
    public const META_MIN  = 120;
    public const META_MAX  = 160;

    private const TRANSITIONS = [
        'بنابراین', 'همچنین', 'اما', 'ولی', 'در نتیجه', 'به همین دلیل', 'علاوه بر این', 'از طرفی', 'از طرف دیگر',
        'در واقع', 'برای مثال', 'به عنوان مثال', 'مثلا', 'سپس', 'بعد از آن', 'در پایان', 'در نهایت', 'اول', 'دوم',
        'سوم', 'یعنی', 'به عبارت دیگر', 'با این حال', 'در حالی که', 'زیرا', 'چون', 'پس', 'در ضمن', 'به علاوه',
        'خلاصه', 'به طور کلی', 'نکته', 'مهم‌تر از همه', 'از این رو', 'هرچند', 'اگرچه', 'به این ترتیب',
    ];

    private array $checks = [];

    public static function analyze(array $post): array
    {
        return (new self())->run($post);
    }

    private function run(array $post): array
    {
        $md       = (string) ($post['content_md'] ?? '');
        $render   = Markdown::render($md);
        $html     = $render['html'];
        $text     = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</h2>', '</h3>', '</li>'], "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $words    = PersianText::wordCount($text);
        $postId   = (int) ($post['id'] ?? 0);

        $kwRaw    = array_values(array_filter(array_map('trim', preg_split('/[,،]/u', (string) ($post['focus_keyword'] ?? '')))));
        $keyword  = $kwRaw[0] ?? '';
        $related  = array_slice($kwRaw, 1);

        $title    = trim((string) ($post['seo_title'] ?? '')) ?: trim((string) ($post['title'] ?? ''));
        $meta     = trim((string) ($post['meta_desc'] ?? ''));
        $slug     = (string) ($post['slug'] ?? '');

        preg_match_all('#<h([23])[^>]*>(.*?)</h\1>#s', $html, $hm, PREG_SET_ORDER);
        $headings = array_map(fn ($h) => ['level' => (int) $h[1], 'text' => trim(strip_tags($h[2]))], $hm);

        preg_match('#<p>(.*?)</p>#s', $html, $fp);
        $firstPara = isset($fp[1]) ? strip_tags($fp[1]) : '';

        preg_match_all('#<img [^>]*>#', $html, $imgs);
        $imgTags = $imgs[0];
        $alts = [];
        foreach ($imgTags as $tag) {
            $alts[] = preg_match('/alt="([^"]*)"/', $tag, $am) ? html_entity_decode($am[1]) : '';
        }
        if (!empty($post['cover'])) {
            $alts[] = (string) ($post['cover_alt'] ?? '');
        }

        [$internal, $external, $hrefs] = $this->links($html);
        $paragraphs = array_map(fn ($p) => strip_tags($p), $this->matchAll('#<p>(.*?)</p>#s', $html));
        $sentences  = PersianText::sentences(implode("\n", $paragraphs));

        // ───── کلمه‌ی کلیدی ─────
        $kwCount = $keyword !== '' ? PersianText::countPhrase($text, $keyword) : 0;
        $kwWords = max(1, count(PersianText::words($keyword)));
        $density = $words > 0 ? round($kwCount * $kwWords / $words * 100, 2) : 0;

        if ($keyword === '') {
            $this->add('kw', 'keyword', 'bad', 'کلمه‌ی کلیدی اصلی تعیین نشده. بدون اون بقیه‌ی بررسی‌های کلمه‌ی کلیدی انجام نمی‌شه.', 3);
        } else {
            $inTitle = PersianText::contains($title, $keyword);
            $atStart = $inTitle && mb_strpos(PersianText::normalize($title), PersianText::normalize($keyword)) <= 12;
            $this->add('kw_title', 'keyword', $inTitle ? ($atStart ? 'good' : 'ok') : 'bad',
                $inTitle ? ($atStart ? 'کلمه‌ی کلیدی ابتدای عنوان آمده.' : 'کلمه‌ی کلیدی در عنوان هست؛ بهتره نزدیک ابتدای عنوان باشه.')
                         : 'کلمه‌ی کلیدی در عنوان سئو نیست.', 3);

            $this->add('kw_meta', 'keyword', PersianText::contains($meta, $keyword) ? 'good' : 'bad',
                PersianText::contains($meta, $keyword) ? 'کلمه‌ی کلیدی در توضیح متا هست.' : 'کلمه‌ی کلیدی در توضیح متا نیست.', 2);

            $this->add('kw_intro', 'keyword', PersianText::contains($firstPara, $keyword) ? 'good' : 'bad',
                PersianText::contains($firstPara, $keyword) ? 'کلمه‌ی کلیدی در پاراگراف اول آمده.' : 'کلمه‌ی کلیدی در پاراگراف اول نیست؛ همون اول متن بگو موضوع چیه.', 2);

            $kwAll = array_merge([$keyword], $related);
            $hasAny = function (string $t) use ($kwAll): bool {
                foreach ($kwAll as $k) {
                    if (PersianText::contains($t, $k)) {
                        return true;
                    }
                }
                return false;
            };
            $hWith = count(array_filter($headings, fn ($h) => $hasAny($h['text'])));
            $hTotal = count($headings);
            $hStatus = $hWith === 0 ? 'bad' : ($hTotal > 2 && $hWith / $hTotal > 0.75 ? 'ok' : 'good');
            $this->add('kw_headings', 'keyword', $hStatus,
                $hWith === 0 ? 'کلمه‌ی کلیدی (یا هم‌خانواده‌اش) در هیچ زیرتیتری نیست.'
                    : ($hStatus === 'ok' ? "کلمه‌ی کلیدی در {$hWith} از {$hTotal} زیرتیتر تکرار شده؛ زیاده و طبیعی به نظر نمی‌رسه." : "کلمه‌ی کلیدی در {$hWith} زیرتیتر آمده."), 2);

            $dStatus = ($density >= 0.5 && $density <= 2.5) ? 'good' : (($density >= 0.3 && $density <= 3.5) ? 'ok' : 'bad');
            $dText = "تراکم کلمه‌ی کلیدی {$density}٪ ({$kwCount} بار). ";
            $dText .= $density < 0.5 ? 'کمه؛ چند بار دیگه به‌صورت طبیعی استفاده‌اش کن.' : ($density > 2.5 ? 'زیاده؛ ممکنه تکرار مصنوعی به نظر برسه.' : 'مناسبه.');
            $this->add('kw_density', 'keyword', $dStatus, $dText, 2);

            $altHas = (bool) array_filter($alts, fn ($a) => $hasAny($a));
            $this->add('kw_alt', 'keyword', $altHas ? 'good' : ($alts ? 'ok' : 'bad'),
                $altHas ? 'کلمه‌ی کلیدی (یا هم‌خانواده‌اش) در متن جایگزین (alt) حداقل یک تصویر آمده.' : 'کلمه‌ی کلیدی (یا هم‌خانواده‌اش) در alt هیچ تصویری نیست.', 1);

            if ($related) {
                $missing = array_filter($related, fn ($r) => !PersianText::contains($text, $r));
                $this->add('kw_related', 'keyword', $missing ? 'ok' : 'good',
                    $missing ? 'این کلمات هم‌خانواده در متن نیامدن: ' . implode('، ', $missing) : 'همه‌ی کلمات هم‌خانواده در متن آمده‌اند.', 1);
            }

            $dupes = $this->cannibals($keyword, $postId);
            $this->add('kw_unique', 'keyword', $dupes ? 'bad' : 'good',
                $dupes ? 'این کلمه‌ی کلیدی قبلاً برای این پست(ها) استفاده شده و با هم رقابت می‌کنن: ' . implode('، ', array_map(fn ($d) => '«' . $d['title'] . '»', $dupes))
                       : 'کلمه‌ی کلیدی در پست دیگه‌ای استفاده نشده.', 2);
        }

        // ───── عنوان، توضیح و آدرس ─────
        $tLen = mb_strlen($title);
        $this->add('title_len', 'meta', ($tLen >= self::TITLE_MIN && $tLen <= self::TITLE_MAX) ? 'good' : (($tLen >= 20 && $tLen <= 70) ? 'ok' : 'bad'),
            "عنوان سئو {$tLen} کاراکتره (مناسب: " . self::TITLE_MIN . ' تا ' . self::TITLE_MAX . ').', 2);

        $mLen = mb_strlen($meta);
        $this->add('meta_len', 'meta', $mLen === 0 ? 'bad' : (($mLen >= self::META_MIN && $mLen <= self::META_MAX) ? 'good' : (($mLen >= 70 && $mLen <= 180) ? 'ok' : 'bad')),
            $mLen === 0 ? 'توضیح متا خالیه؛ گوگل خودش یه تکه از متن رو انتخاب می‌کنه.' : "توضیح متا {$mLen} کاراکتره (مناسب: " . self::META_MIN . ' تا ' . self::META_MAX . ').', 2);

        $slugParts = $slug === '' ? 0 : count(explode('-', $slug));
        $this->add('slug', 'meta', !Seo::isValidSlug($slug) ? 'bad' : ($slugParts <= 5 ? 'good' : ($slugParts <= 8 ? 'ok' : 'bad')),
            !Seo::isValidSlug($slug) ? 'آدرس (slug) نامعتبره.' : ($slugParts <= 5 ? 'آدرس کوتاه و تمیزه.' : "آدرس {$slugParts} کلمه‌ست؛ کوتاه‌ترش کن (حداکثر ۵ کلمه)."), 1);

        // ───── محتوا ─────
        $this->add('length', 'content', $words >= 700 ? 'good' : ($words >= 350 ? 'ok' : 'bad'),
            "متن {$words} کلمه است. " . ($words >= 700 ? 'خوبه.' : ($words >= 350 ? 'قابل قبوله؛ برای رقابت بهتر، ۷۰۰+ کلمه پیشنهاد می‌شه.' : 'خیلی کوتاهه؛ حداقل ۳۵۰ کلمه بنویس.')), 3);

        $h2Count = count(array_filter($headings, fn ($h) => $h['level'] === 2));
        $badOrder = $headings && $headings[0]['level'] === 3;
        $this->add('headings', 'content', $h2Count === 0 ? 'bad' : ($badOrder ? 'ok' : 'good'),
            $h2Count === 0 ? 'متن هیچ زیرتیتر H2 (##) نداره.' : ($badOrder ? 'اولین زیرتیتر H3 است؛ ترتیب درست اول ## بعد ### است.' : "{$h2Count} زیرتیتر اصلی (H2) داره."), 2);

        $longest = $this->longestRunWithoutHeading($html);
        $this->add('subheading_gap', 'content', $longest <= 300 ? 'good' : 'ok',
            $longest <= 300 ? 'زیرتیترها خوب پخش شدن.' : "یه بخش {$longest} کلمه‌ای بدون زیرتیتر داری؛ بهتره هر ۳۰۰ کلمه یه زیرتیتر باشه.", 1);

        $hasFaq = !empty($post['faq']) && (is_array($post['faq']) ? count($post['faq']) : count(Post::faqList($post)));
        $this->add('faq', 'content', $hasFaq ? 'good' : 'ok',
            $hasFaq ? 'بخش سؤالات متداول داره.' : 'بخش سؤالات متداول (faq در مشخصات فایل) نداره؛ برای جست‌وجوهای سؤالی مفیده.', 1);

        // ───── لینک‌ها ─────
        $this->add('internal', 'links', $internal >= 3 ? 'good' : ($internal >= 1 ? 'ok' : 'bad'),
            "{$internal} لینک داخلی. " . ($internal >= 3 ? 'خوبه.' : 'حداقل ۳ لینک به صفحه‌های دیگه‌ی سایت بذار.'), 2);

        $patterns = (array) (Blog::config('conversion')['patterns'] ?? []);
        foreach (Blog::extensions() as $ext) {
            $patterns = array_merge($patterns, $ext->conversionPatterns());
        }
        if ($patterns) {
            $label = (string) (Blog::config('conversion')['label'] ?? 'صفحه‌ی سفارش');
            $money = str_contains($html, 'class="post-cta"') || (bool) array_filter($hrefs, function ($h) use ($patterns) {
                foreach ($patterns as $re) {
                    if (@preg_match($re, $h)) {
                        return true;
                    }
                }
                return false;
            });
            $this->add('money_link', 'links', $money ? 'good' : 'ok',
                $money ? "به {$label} لینک داده شده." : "به {$label} لینک نداده (از [cta] یا لینک مستقیم استفاده کن).", 2);
        }

        $this->add('external', 'links', $external >= 1 ? 'good' : 'ok',
            $external >= 1 ? "{$external} لینک بیرونی به منبع معتبر." : 'لینک بیرونی نداره؛ اگه به منبعی استناد می‌کنی، لینکش رو بذار.', 1);

        // ───── تصاویر ─────
        $imgCount = count($imgTags) + (!empty($post['cover']) ? 1 : 0);
        $this->add('cover', 'images', !empty($post['cover']) ? 'good' : 'bad',
            !empty($post['cover']) ? 'تصویر کاور داره.' : 'تصویر کاور نداره؛ برای پیش‌نمایش اشتراک‌گذاری و لیست بلاگ لازمه.', 2);
        $noAlt = count(array_filter($alts, fn ($a) => trim($a) === ''));
        $this->add('alts', 'images', $imgCount === 0 ? 'bad' : ($noAlt ? 'bad' : 'good'),
            $imgCount === 0 ? 'متن هیچ تصویری نداره.' : ($noAlt ? "{$noAlt} تصویر بدون متن جایگزین (alt)." : "{$imgCount} تصویر، همه با alt."), 2);

        $todo = count(Markdown::placeholders($md));
        if ($todo) {
            $this->add('img_todo', 'images', 'bad', "{$todo} جای خالی تصویر هنوز پر نشده؛ از بخش «جای خالی تصاویر» در ویرایشگر برای هر کدوم عکس انتخاب کن.", 2);
        }
        if (empty($post['cover']) && !empty($post['cover_slot'])) {
            $this->add('cover_todo', 'images', 'bad', 'کاور پیشنهادی هنوز انتخاب نشده: «' . Markdown::splitSlot($post['cover_slot'])[0] . '».', 1);
        }

        // ───── خوانایی ─────
        $sCount = count($sentences);
        $longS = count(array_filter($sentences, fn ($s) => PersianText::wordCount($s) > 25));
        $longPct = $sCount ? (int) round($longS / $sCount * 100) : 0;
        $this->add('sentences', 'readability', $longPct <= 25 ? 'good' : ($longPct <= 40 ? 'ok' : 'bad'),
            "{$longPct}٪ جمله‌ها بیشتر از ۲۵ کلمه‌ان" . ($longPct <= 25 ? '. خوبه.' : '؛ جمله‌های بلند رو بشکن.'), 1);

        $longP = count(array_filter($paragraphs, fn ($p) => PersianText::wordCount($p) > 150));
        $this->add('paragraphs', 'readability', $longP === 0 ? 'good' : 'ok',
            $longP === 0 ? 'پاراگراف‌ها کوتاه و خوانا هستن.' : "{$longP} پاراگراف بیشتر از ۱۵۰ کلمه داره.", 1);

        $trans = count(array_filter($sentences, function ($s) {
            $n = ' ' . PersianText::normalize($s) . ' ';
            foreach (self::TRANSITIONS as $t) {
                if (str_contains($n, ' ' . PersianText::normalize($t) . ' ')) {
                    return true;
                }
            }
            return false;
        }));
        $transPct = $sCount ? (int) round($trans / $sCount * 100) : 0;
        $this->add('transitions', 'readability', $transPct >= 20 ? 'good' : ($transPct >= 10 ? 'ok' : 'bad'),
            "{$transPct}٪ جمله‌ها کلمه‌ی ربط دارن (مثل «بنابراین»، «همچنین»، «برای مثال»)." . ($transPct >= 20 ? '' : ' بیشترش کن تا متن روان‌تر بشه.'), 1);

        // ───── امتیاز ─────
        $total = 0;
        $got   = 0;
        foreach ($this->checks as $c) {
            $total += $c['weight'];
            $got   += $c['weight'] * ['good' => 1, 'ok' => 0.5, 'bad' => 0][$c['status']];
        }
        $score = $total ? (int) round($got / $total * 100) : 0;

        // سقف امتیاز برای مشکلات اساسی: متن خیلی کوتاه یا بدون کلمه‌ی کلیدی
        // نباید با بقیه‌ی چک‌ها امتیاز بالا بگیره
        if ($keyword === '') {
            $score = min($score, 40);
        }
        if ($words < 350) {
            $score = min($score, 55);
        } elseif ($words < 600) {
            $score = min($score, 80);
        }

        $groups = [
            'keyword' => 'کلمه‌ی کلیدی', 'meta' => 'عنوان، توضیح و آدرس', 'content' => 'محتوا',
            'links' => 'لینک‌ها', 'images' => 'تصاویر', 'readability' => 'خوانایی',
        ];
        $grouped = [];
        foreach ($groups as $g => $label) {
            $items = array_values(array_filter($this->checks, fn ($c) => $c['group'] === $g));
            usort($items, fn ($a, $b) => ['bad' => 0, 'ok' => 1, 'good' => 2][$a['status']] <=> ['bad' => 0, 'ok' => 1, 'good' => 2][$b['status']]);
            if ($items) {
                $grouped[] = ['key' => $g, 'title' => $label, 'checks' => $items];
            }
        }

        return [
            'score'       => $score,
            'groups'      => $grouped,
            'stats'       => [
                'words' => $words, 'sentences' => $sCount, 'internal' => $internal, 'external' => $external,
                'images' => $imgCount, 'keyword_count' => $kwCount, 'density' => $density,
                'reading_minutes' => PersianText::readingMinutes($words),
            ],
            'headings'    => $headings,
            'suggestions' => $this->linkSuggestions($text, $hrefs, $postId),
        ];
    }

    private function add(string $id, string $group, string $status, string $text, int $weight): void
    {
        $this->checks[] = compact('id', 'group', 'status', 'text', 'weight');
    }

    private function matchAll(string $re, string $s): array
    {
        preg_match_all($re, $s, $m);
        return $m[1] ?? [];
    }

    /** @return array{0:int, 1:int, 2:string[]} [داخلی, بیرونی, آدرس لینک‌های داخلی (مسیر + query)] */
    private function links(string $html): array
    {
        $host = parse_url(Seo::baseUrl(), PHP_URL_HOST);
        $internal = 0;
        $external = 0;
        $paths = [];
        foreach ($this->matchAll('#<a [^>]*href="([^"]+)"#', $html) as $href) {
            $href = html_entity_decode($href);
            if (str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                continue;
            }
            $h = parse_url($href, PHP_URL_HOST);
            if ($h === null || $h === $host || $h === 'www.' . $host) {
                $internal++;
                $paths[] = $h === null ? $href : (parse_url($href, PHP_URL_PATH) ?: '/') . (($q = parse_url($href, PHP_URL_QUERY)) ? '?' . $q : '');
            } else {
                $external++;
            }
        }
        return [$internal, $external, array_unique($paths)];
    }

    /** طولانی‌ترین بخش متن (به کلمه) بین دو زیرتیتر */
    private function longestRunWithoutHeading(string $html): int
    {
        $parts = preg_split('#<h[23][^>]*>.*?</h[23]>#s', $html);
        $max = 0;
        foreach ($parts as $p) {
            $max = max($max, PersianText::wordCount(strip_tags($p)));
        }
        return $max;
    }

    private function cannibals(string $keyword, int $postId): array
    {
        $out = [];
        try {
            $rows = Db::all('SELECT id, title, focus_keyword FROM {posts} WHERE focus_keyword IS NOT NULL');
        } catch (\Throwable $e) {
            return [];
        }
        $norm = PersianText::normalize($keyword);
        foreach ($rows as $r) {
            if ((int) $r['id'] === $postId) {
                continue;
            }
            $main = trim(preg_split('/[,،]/u', (string) $r['focus_keyword'])[0] ?? '');
            if ($main !== '' && PersianText::normalize($main) === $norm) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /**
     * پیشنهاد لینک داخلی: اگه کلمه‌ی کلیدی پست دیگه، یا عبارت‌های افزونه‌ها (محصول، آلبوم، ...)
     * در متن آمده ولی بهش لینک نشده، پیشنهاد بده.
     */
    private function linkSuggestions(string $text, array $linked, int $postId): array
    {
        $candidates = [];
        try {
            foreach (Post::allLiveBrief() as $p) {
                if ((int) $p['id'] === $postId) {
                    continue;
                }
                $kw = trim(preg_split('/[,،]/u', (string) $p['focus_keyword'])[0] ?? '');
                if ($kw !== '') {
                    $candidates[] = ['phrase' => $kw, 'url' => Post::url($p), 'title' => $p['title'], 'type' => 'پست'];
                }
            }
            foreach (Blog::extensions() as $ext) {
                foreach ($ext->linkCandidates() as $c) {
                    if (mb_strlen((string) $c['phrase']) >= 4) {
                        $candidates[] = $c + ['title' => $c['phrase'], 'type' => 'صفحه'];
                    }
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        foreach ((array) Blog::config('link_phrases') as $lp) {
            $candidates[] = ['phrase' => $lp[0], 'url' => $lp[1], 'title' => $lp[2] ?? $lp[0], 'type' => 'صفحه'];
        }

        $out = [];
        $seen = [];
        foreach ($candidates as $c) {
            $u = strtok($c['url'], '#');
            if (in_array($u, $linked, true) || isset($seen[$c['url']])) {
                continue;
            }
            if (PersianText::contains($text, $c['phrase'])) {
                $out[] = $c;
                $seen[$c['url']] = true;
            }
            if (count($out) >= 8) {
                break;
            }
        }
        return $out;
    }
}
