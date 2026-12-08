<?php
/**
 * کپی mdblog داخل پروژه‌ی یک سایت (جایگزین کامل نسخه‌ی قبلی).
 *
 *   php bin/install.php ../roshanachap/lib/mdblog
 *
 * فقط autoload.php، src/، views/، VERSION و LICENSE کپی می‌شن. فایل تنظیمات و افزونه‌های سایت
 * بیرون از این پوشه نگه داشته می‌شن، پس با هر به‌روزرسانی دست نمی‌خورن.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$target = $argv[1] ?? '';
if ($target === '') {
    fwrite(STDERR, "usage: php bin/install.php <target-dir>   e.g. ../mysite/lib/mdblog\n");
    exit(1);
}
$root = dirname(__DIR__);
$target = rtrim($target, '/\\');
if (basename($target) !== 'mdblog') {
    fwrite(STDERR, "target folder must be named 'mdblog' (safety check)\n");
    exit(1);
}

function rrmdir(string $dir): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($dir);
}

function rcopy(string $src, string $dst): int
{
    $n = 0;
    @mkdir($dst, 0775, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $f) {
        $to = $dst . '/' . substr($f->getPathname(), strlen($src) + 1);
        if ($f->isDir()) {
            @mkdir($to, 0775, true);
        } else {
            copy($f->getPathname(), $to);
            $n++;
        }
    }
    return $n;
}

if (is_dir($target)) {
    rrmdir($target);
}
@mkdir($target, 0775, true);
$count = rcopy($root . '/src', $target . '/src') + rcopy($root . '/views', $target . '/views');
foreach (['autoload.php', 'VERSION', 'LICENSE'] as $f) {
    if (is_file($root . '/' . $f)) {
        copy($root . '/' . $f, $target . '/' . $f);
        $count++;
    }
}
$commit = trim((string) @shell_exec('git -C ' . escapeshellarg($root) . ' rev-parse --short HEAD 2>/dev/null'));
file_put_contents($target . '/INSTALLED', trim(file_get_contents($root . '/VERSION')) . ($commit ? " ({$commit})" : '') . "\n");
echo "mdblog → {$target} ({$count} files)\n";
