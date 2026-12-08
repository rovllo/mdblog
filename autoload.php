<?php
/**
 * بارگذار کلاس‌های mdblog (بدون Composer):
 *   require __DIR__ . '/lib/mdblog/autoload.php';
 */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'MdBlog\\')) {
        return;
    }
    $rel = str_replace('\\', '/', substr($class, 7));
    foreach ([__DIR__ . '/src/' . $rel . '.php', __DIR__ . '/src/Text/' . $rel . '.php'] as $file) {
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
