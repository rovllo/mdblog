<?php

namespace MdBlog\Sources;

use MdBlog\Http\Admin;
use MdBlog\Image;
use MdBlog\ImageSource;
use MdBlog\Post;

/**
 * جست‌وجو و دانلود تصویر از Pixabay برای پست‌های بلاگ.
 * ─────────────────────────────────────────────────────────
 * - تنظیمات: 'pixabay' => ['key' => ..., 'proxy' => 'socks5h://127.0.0.1:1080']
 * - پراکسی برای سرورهایی که Pixabay براشون بسته است (مثلاً تونل SSH به سرور خارج)
 * - طبق قوانین API، نتایج جست‌وجو ۲۴ ساعت کش می‌شن و تصویر انتخاب‌شده روی سرور خود سایت
 *   دانلود و ذخیره می‌شه (لینک مستقیم دائمی به Pixabay مجاز نیست).
 */
final class Pixabay implements ImageSource
{
    private const API = 'https://pixabay.com/api/';
    private const ALLOWED_HOSTS = ['pixabay.com', 'cdn.pixabay.com'];

    public function __construct(private string $apiKey, private string $proxy, private string $cacheDir)
    {
    }

    public function key(): string
    {
        return 'pixabay';
    }

    public function label(): string
    {
        return 'Pixabay';
    }

    public function hint(): string
    {
        return 'کلمه‌ی انگلیسی بنویس — مثلاً framed photos on wall. عکس روی سرور سایت ذخیره می‌شه و نام عکاس زیرش میاد.';
    }

    public function prefersQuery(): bool
    {
        return true;
    }

    /**
     * @return array{total:int, hits: array<int, array>}
     */
    public function search(string $query, int $page, string $orientation): array
    {
        $query = trim(mb_substr($query, 0, 100));
        if ($query === '') {
            return ['total' => 0, 'hits' => []];
        }
        $params = [
            'key'          => trim($this->apiKey),
            'q'            => $query,
            'image_type'   => 'photo',
            'orientation'  => in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'all',
            'safesearch'   => 'true',
            'per_page'     => 24,
            'page'         => max(1, min(20, $page)),
            'lang'         => 'en',
        ];

        $cacheFile = $this->cacheDir() . '/' . md5(json_encode($params)) . '.json';
        if (is_file($cacheFile) && filemtime($cacheFile) > time() - 86400) {
            $data = json_decode((string) file_get_contents($cacheFile), true);
        } else {
            $body = $this->get(self::API . '?' . http_build_query($params), 15);
            $data = json_decode($body, true);
            if (!is_array($data) || !isset($data['hits'])) {
                throw new \RuntimeException('پاسخ نامعتبر از Pixabay: ' . mb_substr(strip_tags($body), 0, 120));
            }
            @file_put_contents($cacheFile, json_encode($data));
        }

        $hits = array_map(fn ($h) => [
            'id'     => (string) (int) $h['id'],
            'thumb'  => Admin::thumbUrl($this->key(), (string) $h['previewURL']),
            'title'  => $h['user'] . ' · ' . $h['tags'],
            'width'  => (int) $h['imageWidth'],
            'height' => (int) $h['imageHeight'],
            'data'   => ['large' => (string) $h['largeImageURL'], 'user' => (string) $h['user']],
        ], $data['hits'] ?? []);

        return ['total' => (int) ($data['totalHits'] ?? 0), 'hits' => $hits];
    }

    /** دانلود یک فایل از Pixabay به یک فایل موقت؛ مسیر فایل موقت برمی‌گرده */
    private function downloadToTemp(string $url): string
    {
        $this->assertAllowed($url);
        $body = $this->get($url, 40);
        if (strlen($body) < 1000) {
            throw new \RuntimeException('فایل تصویر دریافت نشد.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'pxb');
        file_put_contents($tmp, $body);
        return $tmp;
    }

    /** تصویر کوچک از طریق سرور سایت (چون Pixabay از ایران مستقیم باز نمی‌شه) */
    public function thumb(string $ref): ?string
    {
        $this->assertAllowed($ref);
        $cache = $this->cacheDir() . '/t-' . md5($ref) . '.jpg';
        if (is_file($cache) && filemtime($cache) > time() - 86400) {
            return (string) file_get_contents($cache);
        }
        $body = $this->get($ref, 20);
        @file_put_contents($cache, $body);
        return $body;
    }

    /** دانلود، تبدیل به WebP و ذخیره در پوشه‌ی پست */
    public function pick(array $hit, int $postId, string $alt, string $target): array
    {
        $pxId = (int) ($hit['id'] ?? 0);
        $url  = (string) ($hit['data']['large'] ?? '');
        $user = trim(mb_substr(strip_tags((string) ($hit['data']['user'] ?? '')), 0, 60));
        if ($pxId <= 0 || $url === '') {
            throw new \RuntimeException('تصویر نامعتبر است.');
        }
        $tmp  = $this->downloadToTemp($url);
        $file = 'px-' . $pxId . '.webp';
        $ok   = Image::toWebp($tmp, Post::uploadDir($postId) . '/' . $file, 82, 1600);
        @unlink($tmp);
        if (!$ok) {
            throw new \RuntimeException('تبدیل تصویر ناموفق بود.');
        }
        $webUrl = Post::uploadUrl($postId, $file);
        $credit = 'عکس از ' . ($user !== '' ? $user : 'Pixabay') . ' در Pixabay';

        if ($target === 'cover') {
            return ['cover' => $webUrl, 'credit' => $credit];
        }
        $altMd = str_replace(['[', ']'], '', $alt !== '' ? $alt : 'توصیف تصویر');
        return ['markdown' => '![' . $altMd . '](' . $webUrl . ' "' . str_replace('"', '', $credit) . '")'];
    }

    private function assertAllowed(string $url): void
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array($host, self::ALLOWED_HOSTS, true)) {
            throw new \RuntimeException('آدرس تصویر مجاز نیست.');
        }
    }

    private function get(string $url, int $timeout): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => 'mdblog/1.0',
            CURLOPT_MAXFILESIZE    => 25 * 1024 * 1024,
        ]);
        $proxy = trim($this->proxy);
        if ($proxy !== '') {
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
            if (str_starts_with($proxy, 'socks5h://')) {
                curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_SOCKS5_HOSTNAME);
            }
        }
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('اتصال به Pixabay برقرار نشد' . ($proxy !== '' ? ' (تونل پراکسی را بررسی کنید)' : '') . ': ' . $err);
        }
        if ($code >= 400) {
            throw new \RuntimeException('Pixabay خطای ' . $code . ' برگرداند' . ($code === 400 || $code === 401 ? ' (کلید API را بررسی کنید)' : '') . '.');
        }
        return (string) $body;
    }

    private function cacheDir(): string
    {
        $dir = $this->cacheDir;
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        // پاک‌سازی ساده‌ی فایل‌های قدیمی‌تر از ۲ روز
        if (mt_rand(1, 50) === 1) {
            foreach (glob($dir . '/*') ?: [] as $f) {
                if (filemtime($f) < time() - 172800) {
                    @unlink($f);
                }
            }
        }
        return $dir;
    }
}
