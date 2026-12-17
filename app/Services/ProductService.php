<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Validator;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;

final class ProductService
{
    public function __construct(
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly FileStorageService $storage = new FileStorageService()
    ) {
    }

    public function save(array $input, ?array $zipFile = null, ?array $thumbFile = null, ?array $galleryFiles = null, ?int $editingId = null): int
    {
        $existing = $editingId !== null ? $this->products->findInternalById($editingId) : null;
        if ($editingId !== null && !$existing) {
            throw new AppException('Không tìm thấy mã nguồn cần chỉnh sửa.', 404);
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        if (!$this->categories->findById($categoryId)) {
            throw new AppException('Danh mục không hợp lệ.', 422);
        }

        $name = Validator::requireNonEmpty((string) ($input['name'] ?? ''), 'Tên mã nguồn', 180);
        $rawCode = strtoupper(trim((string) ($input['product_code'] ?? '')));
        $productCode = $rawCode !== '' ? $rawCode : ('CV-' . strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($name)) ?: 'CODE', 0, 8)));
        if ($this->products->existsByCode($productCode, $editingId)) {
            throw new AppException("Mã sản phẩm '{$productCode}' đã tồn tại.", 409);
        }

        $slugInput = trim((string) ($input['slug'] ?? ''));
        $slug = $slugInput !== '' ? slugify($slugInput) : slugify($name);
        if ($this->products->existsBySlug($slug, $editingId)) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $price = Validator::positiveNumber($input['price'] ?? null, 'Giá bán');
        $salePrice = Validator::optionalPositiveNumber($input['sale_price'] ?? null, 'Giá khuyến mãi');
        if ($salePrice !== null && $salePrice >= $price) {
            throw new AppException('Giá khuyến mãi phải nhỏ hơn giá gốc.', 422);
        }

        // Handle thumbnail upload or URL
        $thumbnailUrl = Validator::optionalUrl($input['thumbnail_url'] ?? ($existing['thumbnail_url'] ?? null), 'Ảnh đại diện');
        if ($thumbFile && ($thumbFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $thumbnailUrl = $this->storage->storePublicImage($thumbFile, 'thumbnails');
        }

        // Handle gallery uploads (appended to existing gallery unless cleared)
        $existingGallery = [];
        if ($existing && !empty($existing['gallery_json']) && empty($input['clear_gallery'])) {
            $decoded = json_decode((string) $existing['gallery_json'], true);
            if (is_array($decoded)) {
                $existingGallery = $decoded;
            }
        }
        $newGallery = $this->storage->storeGalleryImages($galleryFiles);
        $mergedGallery = array_values(array_unique(array_merge($existingGallery, $newGallery)));
        $galleryJson = $mergedGallery !== [] ? json_encode($mergedGallery, JSON_UNESCAPED_SLASHES) : null;

        // Handle private .zip upload
        $filePath = $existing['file_path'] ?? null;
        $fileOriginalName = $existing['file_original_name'] ?? null;
        $fileSize = $existing['file_size'] ?? null;
        if ($zipFile && ($zipFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = $this->storage->storeSourceZip($zipFile);
            $filePath = $stored['path'];
            $fileOriginalName = $stored['original_name'];
            $fileSize = $stored['size'];
        }

        $payload = [
            'category_id' => $categoryId,
            'product_code' => $productCode,
            'name' => $name,
            'slug' => $slug,
            'badge_text' => trim((string) ($input['badge_text'] ?? '')) ?: null,
            'short_description' => trim((string) ($input['short_description'] ?? '')) ?: null,
            'description' => trim((string) ($input['description'] ?? '')) ?: null,
            'features_text' => trim((string) ($input['features_text'] ?? '')) ?: null,
            'requirements_text' => trim((string) ($input['requirements_text'] ?? '')) ?: null,
            'tech_stack' => trim((string) ($input['tech_stack'] ?? '')) ?: null,
            'tags' => trim((string) ($input['tags'] ?? '')) ?: null,
            'price' => $price,
            'sale_price' => $salePrice,
            'version' => trim((string) ($input['version'] ?? '1.0.0')) ?: '1.0.0',
            'changelog' => trim((string) ($input['changelog'] ?? '')) ?: null,
            'license_type' => trim((string) ($input['license_type'] ?? '1 License vĩnh viễn')) ?: '1 License vĩnh viễn',
            'thumbnail_url' => $thumbnailUrl,
            'gallery_json' => $galleryJson,
            'demo_url' => Validator::optionalUrl($input['demo_url'] ?? null, 'Link Demo khách'),
            'demo_admin_url' => Validator::optionalUrl($input['demo_admin_url'] ?? null, 'Link Demo quản trị'),
            'demo_credentials' => trim((string) ($input['demo_credentials'] ?? '')) ?: null,
            'docs_url' => Validator::optionalUrl($input['docs_url'] ?? null, 'Link tài liệu'),
            'file_path' => $filePath,
            'file_original_name' => $fileOriginalName,
            'file_size' => $fileSize,
            'external_download_url' => Validator::optionalUrl($input['external_download_url'] ?? null, 'Link tải dự phòng'),
            'featured' => !empty($input['featured']),
            'active' => $editingId === null ? true : !empty($input['active']),
        ];

        if ($editingId === null) {
            return $this->products->create($payload);
        }
        $this->products->update($editingId, $payload);
        return $editingId;
    }
}
