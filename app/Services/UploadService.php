<?php

namespace App\Services;

use Cloudinary\Cloudinary;

class UploadService
{
    public static function uploadImage(array $file, string $destinationDir, array $allowedExt = ['jpg', 'jpeg', 'png', 'webp']): ?string
    {
        $allowedDirectories = [rtrim(UPLOAD_PRODUCT_DIR, '/\\'), rtrim(UPLOAD_PAYMENT_DIR, '/\\')];
        $normalizedDestination = rtrim(str_replace('\\', '/', $destinationDir), '/');
        $normalizedAllowed = array_map(static fn(string $directory): string => rtrim(str_replace('\\', '/', $directory), '/'), $allowedDirectories);
        if (!in_array($normalizedDestination, $normalizedAllowed, true)) {
            throw new \RuntimeException('Direktori upload tidak diizinkan.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload file gagal.');
        }

        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new \RuntimeException('Ukuran file maksimal 2MB.');
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('File upload tidak valid.');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            throw new \RuntimeException('Format file tidak didukung.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $mimeByExt = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
        if (!isset($mimeByExt[$ext]) || $mimeByExt[$ext] !== $mime || @getimagesize($file['tmp_name']) === false) {
            throw new \RuntimeException('Isi file bukan gambar yang valid.');
        }

        if (
            !empty($_ENV['CLOUDINARY_CLOUD_NAME']) &&
            !empty($_ENV['CLOUDINARY_API_KEY']) &&
            !empty($_ENV['CLOUDINARY_API_SECRET'])
        ) {
            return self::uploadToCloudinary($file, $destinationDir, $ext);
        }

        return self::uploadToLocal($file, $destinationDir, $ext);
    }

    private static function uploadToCloudinary(array $file, string $destinationDir, string $ext): string
    {
        $cloudinary = new Cloudinary([
            'cloud' => [
                'cloud_name' => $_ENV['CLOUDINARY_CLOUD_NAME'],
                'api_key'    => $_ENV['CLOUDINARY_API_KEY'],
                'api_secret' => $_ENV['CLOUDINARY_API_SECRET'],
            ],
            'url' => [
                'secure' => true,
            ],
        ]);

        $folder = rtrim(str_replace('\\', '/', $destinationDir), '/') === rtrim(str_replace('\\', '/', UPLOAD_PAYMENT_DIR), '/')
            ? 'beauty-care/payments'
            : 'beauty-care/products';

        $result = $cloudinary->uploadApi()->upload($file['tmp_name'], [
            'folder' => $folder,
            'resource_type' => 'image',
            'public_id' => bin2hex(random_bytes(24)),
            'format' => $ext,
        ]);

        return $result['secure_url'];
    }

    private static function uploadToLocal(array $file, string $destinationDir, string $ext): string
    {
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0750, true);
        }

        $filename = bin2hex(random_bytes(24)) . '.' . $ext;
        $target = rtrim($destinationDir, '/') . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Gagal menyimpan file upload.');
        }

        return $filename;
    }

    public static function uploadMultipleImages(array $files, string $destinationDir): array
    {
        $uploaded = [];

        if (empty($files['name']) || !is_array($files['name'])) {
            return $uploaded;
        }

        if (count($files['name']) > 10) throw new \RuntimeException('Maksimal 10 gambar per unggahan.');
        foreach ($files['name'] as $index => $name) {
            if (!$name) {
                continue;
            }

            $file = [
                'name' => $files['name'][$index],
                'type' => $files['type'][$index],
                'tmp_name' => $files['tmp_name'][$index],
                'error' => $files['error'][$index],
                'size' => $files['size'][$index],
            ];

            $uploaded[] = self::uploadImage($file, $destinationDir);
        }

        return $uploaded;
    }
}