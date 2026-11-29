<?php
namespace App\Services;

final class ImageUrl
{
    public static function publicUrl(?string $image, string $folder = 'products'): string
    {
        if (!$image) return rtrim(BASE_URL, '/') . '/assets/img/1.jpg';
        if (preg_match('~^https://~i', $image)) return $image;
        $name = basename(str_replace('\\', '/', $image));
        return rtrim(BASE_URL, '/') . '/uploads/' . trim($folder, '/') . '/' . rawurlencode($name);
    }
}