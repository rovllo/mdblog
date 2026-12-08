<?php

namespace MdBlog;

/** تبدیل تصویر به WebP با حداکثر عرض مشخص (چرخش EXIF هم اصلاح می‌شه) */
final class Image
{
    public static function toWebp(string $source, string $destination, int $quality = 82, int $maxWidth = 1600): bool
    {
        $info = @getimagesize($source);
        if (!$info) {
            return false;
        }

        $image = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/gif'  => @imagecreatefromgif($source),
            'image/png'  => @imagecreatefrompng($source),
            'image/webp' => @imagecreatefromwebp($source),
            default      => false,
        };
        if (!$image) {
            return false;
        }

        if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);
            if (!empty($exif['Orientation'])) {
                $image = match ((int) $exif['Orientation']) {
                    3       => imagerotate($image, 180, 0),
                    6       => imagerotate($image, -90, 0),
                    8       => imagerotate($image, 90, 0),
                    default => $image,
                };
            }
        }

        $w = imagesx($image);
        $h = imagesy($image);
        if ($w > $maxWidth) {
            $nw  = $maxWidth;
            $nh  = (int) round($h * ($maxWidth / $w));
            $tmp = imagecreatetruecolor($nw, $nh);
            imagealphablending($tmp, false);
            imagesavealpha($tmp, true);
            imagecopyresampled($tmp, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($image);
            $image = $tmp;
        } else {
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
        }

        $dir = dirname($destination);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ok = imagewebp($image, $destination, $quality);
        imagedestroy($image);
        return $ok;
    }
}
