<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Env;

final class FileStorageService
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Stores a private .zip source package outside public/ in storage/packages/.
     * @return array{path:string, original_name:string, size:int}
     */
    public function storeSourceZip(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new AppException('Tải tệp mã nguồn thất bại (mã lỗi ' . (int) ($file['error'] ?? -1) . ').', 422);
        }

        $maxMb = max(5, Env::int('MAX_PACKAGE_UPLOAD_MB', 100));
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxMb * 1024 * 1024) {
            throw new AppException("Tệp mã nguồn phải có dung lượng từ 1 byte đến {$maxMb}MB.", 422);
        }

        $originalName = basename((string) ($file['name'] ?? 'source.zip'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            throw new AppException('Chỉ chấp nhận tệp nén định dạng .zip cho gói mã nguồn.', 422);
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmp) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $allowedZipMimes = ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip', 'application/octet-stream'];
        if (!in_array($mime, $allowedZipMimes, true)) {
            throw new AppException('Định dạng tệp ZIP không hợp lệ (' . $mime . ').', 422);
        }

        $dir = STORAGE_PATH . '/packages';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $storedName = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.zip';
        $dest = $dir . '/' . $storedName;

        if (!move_uploaded_file($tmp, $dest)) {
            if (!rename($tmp, $dest)) {
                throw new AppException('Không thể lưu tệp mã nguồn lên máy chủ.', 500);
            }
        }

        return [
            'path' => $storedName,
            'original_name' => $originalName,
            'size' => $size,
        ];
    }

    public function storePublicImage(array $file, string $subDir = 'thumbnails'): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new AppException('Tải hình ảnh thất bại.', 422);
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            throw new AppException('Hình ảnh không được vượt quá 5MB.', 422);
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmp) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        if (!isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            throw new AppException('Chỉ chấp nhận ảnh định dạng JPG, PNG, WEBP hoặc GIF.', 422);
        }

        $safeSub = in_array($subDir, ['thumbnails', 'gallery', 'articles'], true) ? $subDir : 'thumbnails';
        $dir = PUBLIC_PATH . '/uploads/' . $safeSub;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $filename = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED_IMAGE_MIMES[$mime];
        $dest = $dir . '/' . $filename;

        if (!move_uploaded_file($tmp, $dest)) {
            if (!rename($tmp, $dest)) {
                throw new AppException('Không thể lưu hình ảnh lên máy chủ.', 500);
            }
        }

        return '/uploads/' . $safeSub . '/' . $filename;
    }

    public function storeGalleryImages(?array $files): array
    {
        if (!$files || empty($files['name']) || !is_array($files['name'])) {
            return [];
        }
        $urls = [];
        $count = min(count($files['name']), 8);
        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $single = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
            $urls[] = $this->storePublicImage($single, 'gallery');
        }
        return $urls;
    }
}
