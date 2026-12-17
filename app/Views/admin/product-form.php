<?php
$isEdit = $product !== null;
$action = $isEdit ? '/admin/products/' . (int) $product['id'] : '/admin/products';
$val = static fn(string $key, string $default = ''): string => $isEdit ? (string) ($product[$key] ?? $default) : old($key, $default);
?>
<div class="stack" style="max-width:960px;">
    <div class="between">
        <div>
            <a href="/admin/products" class="small muted">← Quay lại danh sách mã nguồn</a>
            <h1 style="margin:6px 0 0;"><?= $isEdit ? 'Chỉnh sửa mã nguồn' : 'Đăng mã nguồn mới' ?></h1>
        </div>
    </div>

    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card card-body stack">
        <?= csrf_field() ?>

        <div class="form-row-2">
            <div class="field">
                <label for="name">Tên mã nguồn *</label>
                <input id="name" name="name" class="input" value="<?= e($val('name')) ?>" required>
            </div>
            <div class="field">
                <label for="product_code">Mã sản phẩm (Monospace) *</label>
                <input id="product_code" name="product_code" class="input mono" value="<?= e($val('product_code')) ?>" placeholder="VD: CV-SHOPKEY" required>
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="category_id">Danh mục *</label>
                <select id="category_id" name="category_id" class="input" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === $val('category_id') ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="badge_text">Nhãn nổi bật (tùy chọn)</label>
                <input id="badge_text" name="badge_text" class="input" value="<?= e($val('badge_text')) ?>" placeholder="Bán chạy / Mới nhất">
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="price">Giá gốc (VNĐ) *</label>
                <input id="price" name="price" type="number" step="1000" min="1000" class="input" value="<?= e($val('price')) ?>" required>
            </div>
            <div class="field">
                <label for="sale_price">Giá khuyến mãi (VNĐ, để trống nếu không giảm)</label>
                <input id="sale_price" name="sale_price" type="number" step="1000" min="0" class="input" value="<?= e($val('sale_price')) ?>">
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="version">Phiên bản *</label>
                <input id="version" name="version" class="input mono" value="<?= e($val('version', '1.0.0')) ?>" required>
            </div>
            <div class="field">
                <label for="license_type">Loại giấy phép</label>
                <input id="license_type" name="license_type" class="input" value="<?= e($val('license_type', '1 License vĩnh viễn')) ?>">
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="tech_stack">Công nghệ (phân tách bằng dấu phẩy)</label>
                <input id="tech_stack" name="tech_stack" class="input" value="<?= e($val('tech_stack')) ?>" placeholder="PHP 8.3, MySQL, VietQR, Tailwind">
            </div>
            <div class="field">
                <label for="tags">Từ khóa tìm kiếm (Tags)</label>
                <input id="tags" name="tags" class="input" value="<?= e($val('tags')) ?>" placeholder="shopkey, ban-key, vietqr">
            </div>
        </div>

        <div class="field">
            <label for="short_description">Mô tả ngắn (hiển thị trên card)</label>
            <input id="short_description" name="short_description" class="input" value="<?= e($val('short_description')) ?>" maxlength="320">
        </div>

        <div class="field">
            <label for="description">Bài viết mô tả chi tiết (hỗ trợ tiêu đề H2/H3, ảnh trong bài, bảng so sánh, video YouTube &amp; tự tạo Mục lục)</label>
            <div class="editor-shell" data-article-editor>
                <div class="editor-toolbar">
                    <div class="editor-tools">
                        <button type="button" class="editor-btn" data-md-insert="## Tiêu đề mục lớn&#10;" title="Tiêu đề H2">H2</button>
                        <button type="button" class="editor-btn" data-md-insert="### Tiêu đề mục nhỏ&#10;" title="Tiêu đề H3">H3</button>
                        <button type="button" class="editor-btn" data-md-wrap="**" title="In đậm"><strong>B</strong></button>
                        <button type="button" class="editor-btn" data-md-wrap="*" title="In nghiêng"><em>I</em></button>
                        <button type="button" class="editor-btn" data-md-insert="- Tính năng nổi bật 1&#10;- Tính năng nổi bật 2&#10;" title="Danh sách">• List</button>
                        <button type="button" class="editor-btn" data-md-insert="> Lưu ý quan trọng hoặc cam kết cho khách hàng.&#10;" title="Hộp ghi chú">Ghi chú</button>
                        <button type="button" class="editor-btn" data-md-insert="| Hạng mục | Chi tiết |&#10;| --- | --- |&#10;| Phiên bản | 1.0.0 |&#10;| Hỗ trợ | Miễn phí cài đặt lần đầu |&#10;" title="Chèn bảng">Bảng</button>
                        <button type="button" class="editor-btn" data-md-youtube title="Nhúng video YouTube">YouTube</button>
                        <button type="button" class="editor-btn" data-md-upload-trigger title="Upload ảnh chèn thẳng vào bài viết">+ Chèn ảnh</button>
                        <input type="file" accept="image/*" data-md-upload-input style="display:none;">
                    </div>
                    <div class="editor-tools">
                        <button type="button" class="editor-btn is-active" data-md-tab="write">Soạn thảo</button>
                        <button type="button" class="editor-btn" data-md-tab="preview">Xem trước</button>
                    </div>
                </div>
                <textarea id="description" name="description" class="editor-textarea" placeholder="## Giới thiệu tổng quan&#10;Viết bài giới thiệu chi tiết mã nguồn, chèn ảnh minh họa, bảng so sánh và video demo..."><?= e($val('description')) ?></textarea>
                <div class="editor-preview article-prose" data-md-preview></div>
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="features_text">Chức năng chính (mỗi dòng 1 ý)</label>
                <textarea id="features_text" name="features_text" class="input"><?= e($val('features_text')) ?></textarea>
            </div>
            <div class="field">
                <label for="requirements_text">Yêu cầu môi trường (mỗi dòng 1 ý)</label>
                <textarea id="requirements_text" name="requirements_text" class="input"><?= e($val('requirements_text')) ?></textarea>
            </div>
        </div>

        <div class="field">
            <label for="changelog">Lịch sử cập nhật (Changelog — mỗi dòng 1 phiên bản)</label>
            <textarea id="changelog" name="changelog" class="input" style="min-height:80px;"><?= e($val('changelog')) ?></textarea>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="demo_url">Link Demo trang khách</label>
                <input id="demo_url" name="demo_url" class="input" value="<?= e($val('demo_url')) ?>" placeholder="https://demo.codevault.store/...">
            </div>
            <div class="field">
                <label for="demo_admin_url">Link Demo trang quản trị</label>
                <input id="demo_admin_url" name="demo_admin_url" class="input" value="<?= e($val('demo_admin_url')) ?>">
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="demo_credentials">Tài khoản Demo (hiển thị nút Copy)</label>
                <input id="demo_credentials" name="demo_credentials" class="input mono" value="<?= e($val('demo_credentials')) ?>" placeholder="admin / 123456">
            </div>
            <div class="field">
                <label for="docs_url">Link tài liệu cài đặt</label>
                <input id="docs_url" name="docs_url" class="input" value="<?= e($val('docs_url')) ?>">
            </div>
        </div>

        <div style="padding:16px; background:var(--bg-soft); border-radius:12px; border:1px solid var(--border);" class="stack-sm">
            <strong>Tệp mã nguồn bảo mật (chỉ người đã thanh toán mới tải được)</strong>
            <div class="form-row-2">
                <div class="field">
                    <label for="source_zip">Upload gói mã nguồn (.zip)</label>
                    <input id="source_zip" name="source_zip" type="file" accept=".zip" class="input">
                    <?php if ($isEdit && !empty($product['file_path'])): ?>
                        <div class="xs text-success">Đang có tệp: <?= e($product['file_original_name']) ?> (<?= format_bytes((int) $product['file_size']) ?>)</div>
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label for="external_download_url">Hoặc Link tải dự phòng (Google Drive / GitHub Private)</label>
                    <input id="external_download_url" name="external_download_url" class="input" value="<?= e($val('external_download_url')) ?>">
                </div>
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="thumbnail_file">Ảnh đại diện (Upload JPG/PNG/WEBP)</label>
                <input id="thumbnail_file" name="thumbnail_file" type="file" accept="image/*" class="input">
                <input name="thumbnail_url" class="input small" value="<?= e($val('thumbnail_url')) ?>" placeholder="Hoặc dán URL ảnh đại diện">
            </div>
            <div class="field">
                <label for="gallery_files">Ảnh giao diện xem trước (nhiều ảnh)</label>
                <input id="gallery_files" name="gallery_files[]" type="file" accept="image/*" multiple class="input">
                <?php if ($isEdit && !empty($product['gallery_json'])): ?>
                    <label class="xs muted"><input type="checkbox" name="clear_gallery" value="1"> Xóa bộ ảnh preview cũ khi lưu</label>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex flex-wrap" style="gap:20px;">
            <label class="flex small"><input type="checkbox" name="featured" value="1" <?= ($isEdit ? (bool) $product['featured'] : false) ? 'checked' : '' ?>> Hiển thị ở mục Nổi bật</label>
            <?php if ($isEdit): ?>
                <label class="flex small"><input type="checkbox" name="active" value="1" <?= (bool) $product['active'] ? 'checked' : '' ?>> Đang mở bán (Active)</label>
            <?php endif; ?>
        </div>

        <div class="flex">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Lưu cập nhật' : 'Đăng mã nguồn' ?></button>
            <a href="/admin/products" class="btn btn-ghost">Hủy</a>
        </div>
    </form>
</div>
