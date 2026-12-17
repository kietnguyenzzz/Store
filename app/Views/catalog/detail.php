<?php
use App\Core\View;
use App\Services\ArticleRenderer;

$effPrice = effective_price($product);
$hasSale = has_discount($product);
$features = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($product['features_text'] ?? '')) ?: [])));
$requirements = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($product['requirements_text'] ?? '')) ?: [])));
$changelogLines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($product['changelog'] ?? '')) ?: [])));
$techs = split_csv($product['tech_stack'] ?? '');
$article = ArticleRenderer::render((string) ($product['description'] ?? ''));
?>
<section class="page">
    <div class="container">
        <div class="small muted" style="margin-bottom:16px;">
            <a href="/">Trang chủ</a> ›
            <a href="/store?category=<?= urlencode($product['category_slug']) ?>"><?= e($product['category_name']) ?></a> ›
            <span><?= e($product['product_code']) ?></span>
        </div>

        <div class="detail-grid">
            <!-- Left Main Column -->
            <div class="stack">
                <div class="card">
                    <div class="product-thumb" style="aspect-ratio: 16/8;">
                        <?php if (!empty($product['thumbnail_url'])): ?>
                            <img src="<?= e($product['thumbnail_url']) ?>" alt="<?= e($product['name']) ?>">
                        <?php else: ?>
                            <div class="thumb-placeholder">
                                <div class="code-big" style="font-size:2rem;"><?= e($product['product_code']) ?></div>
                                <div class="sub">v<?= e($product['version']) ?> · <?= e($product['category_name']) ?></div>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($product['badge_text'])): ?>
                            <span class="thumb-badge-pill"><?= e($product['badge_text']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body stack-sm">
                        <div class="flex flex-wrap">
                            <span class="code-pill"><?= e($product['product_code']) ?></span>
                            <span class="badge badge-primary"><?= e($product['category_name']) ?></span>
                            <span class="badge badge-muted mono">v<?= e($product['version']) ?></span>
                            <span class="small muted">★ <?= number_format((float) $product['avg_rating'], 1) ?> (<?= (int) $product['review_count'] ?> đánh giá) · ↓ <?= (int) $product['download_count'] ?> lượt tải</span>
                        </div>
                        <h1 style="margin:4px 0 0; font-size:1.8rem; line-height:1.25;"><?= e($product['name']) ?></h1>
                        <p class="soft" style="margin:0;"><?= e($product['short_description']) ?></p>

                        <?php if ($techs !== []): ?>
                            <div class="flex flex-wrap" style="gap:8px; margin-top:6px;">
                                <?php foreach ($techs as $t): ?>
                                    <a href="/store?tech=<?= urlencode($t) ?>" class="tech-pill"><?= e($t) ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Overview / Rich Long-Form Article -->
                <div class="card card-body stack-sm">
                    <h2 style="margin:0;">Chi tiết mã nguồn</h2>
                    <?php if (count($article['toc']) >= 2): ?>
                        <nav class="article-toc" aria-label="Mục lục bài viết">
                            <div class="article-toc-title">Mục lục bài viết</div>
                            <ol>
                                <?php foreach ($article['toc'] as $item): ?>
                                    <li class="toc-h<?= (int) $item['level'] ?>">
                                        <a href="#<?= e($item['id']) ?>"><?= e($item['title']) ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </nav>
                    <?php endif; ?>
                    <div class="article-prose"><?= $article['html'] ?></div>
                </div>

                <?php if ($features !== []): ?>
                <div class="card card-body stack-sm">
                    <h2 style="margin:0;">Chức năng chính</h2>
                    <ul class="feature-list">
                        <?php foreach ($features as $f): ?>
                            <li><?= e($f) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ($requirements !== []): ?>
                <div class="card card-body stack-sm">
                    <h2 style="margin:0;">Yêu cầu môi trường vận hành</h2>
                    <ul class="feature-list">
                        <?php foreach ($requirements as $req): ?>
                            <li><?= e($req) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if (!empty($gallery)): ?>
                <div class="card card-body stack-sm">
                    <h2 style="margin:0;">Hình ảnh giao diện</h2>
                    <div class="gallery-grid">
                        <?php foreach ($gallery as $imgUrl): ?>
                            <div class="gallery-thumb" data-lightbox="<?= e($imgUrl) ?>">
                                <img src="<?= e($imgUrl) ?>" alt="Preview" loading="lazy">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($changelogLines !== []): ?>
                <div class="card card-body stack-sm">
                    <h2 style="margin:0;">Lịch sử cập nhật (Changelog)</h2>
                    <div class="stack-sm small mono soft">
                        <?php foreach ($changelogLines as $line): ?>
                            <div style="padding:8px 12px; background:var(--bg-soft); border-radius:8px; border:1px solid var(--border);"><?= e($line) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- FAQ -->
                <div class="stack-sm">
                    <h2 style="margin:0;">Câu hỏi thường gặp</h2>
                    <div class="faq-item">
                        <button type="button" class="faq-q">Mua xong tôi nhận mã nguồn bằng cách nào? <span>+</span></button>
                        <div class="faq-a">Ngay sau khi thanh toán VietQR hoặc VNPay thành công, đơn hàng tự động kích hoạt, hệ thống cấp License Key và mở khóa nút tải tệp <code>.zip</code> gốc trong mục <strong>Thư viện</strong>.</div>
                    </div>
                    <div class="faq-item">
                        <button type="button" class="faq-q">Giá bán đã bao gồm Hosting/VPS và Tên miền chưa? <span>+</span></button>
                        <div class="faq-a">Giá bán áp dụng cho 1 giấy phép mã nguồn vĩnh viễn và hỗ trợ cài đặt lần đầu miễn phí, chưa bao gồm chi phí Hosting/VPS và Tên miền.</div>
                    </div>
                    <div class="faq-item">
                        <button type="button" class="faq-q">Tôi có được nhận bản cập nhật sau khi mua không? <span>+</span></button>
                        <div class="faq-a">Có! Mọi bản vá lỗi và cập nhật phiên bản mới của mã nguồn đều được cập nhật trực tiếp trong Thư viện của bạn để tải lại bất cứ lúc nào.</div>
                    </div>
                </div>

                <!-- Reviews -->
                <div class="card card-body stack">
                    <div class="between">
                        <h2 style="margin:0;">Đánh giá từ khách hàng đã mua (<?= count($reviews) ?>)</h2>
                        <span class="badge badge-warning">★ <?= number_format((float) $product['avg_rating'], 1) ?> / 5.0</span>
                    </div>

                    <?php if ($canReview): ?>
                        <form method="post" action="/source/<?= (int) $product['id'] ?>/reviews" class="stack-sm" style="padding:16px; background:var(--bg-soft); border-radius:12px; border:1px solid var(--border);">
                            <?= csrf_field() ?>
                            <strong>Gửi đánh giá của bạn</strong>
                            <div class="field">
                                <label for="rating">Mức độ hài lòng</label>
                                <select id="rating" name="rating" class="input" style="max-width:220px;">
                                    <option value="5">★★★★★ — Rất hài lòng</option>
                                    <option value="4">★★★★☆ — Hài lòng</option>
                                    <option value="3">★★★☆☆ — Bình thường</option>
                                    <option value="2">★★☆☆☆ — Chưa tốt</option>
                                    <option value="1">★☆☆☆☆ — Kém</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="comment">Nhận xét chi tiết</label>
                                <textarea id="comment" name="comment" class="input" placeholder="Chia sẻ trải nghiệm cài đặt và vận hành mã nguồn..." required></textarea>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary btn-sm">Gửi đánh giá</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <?php if (empty($reviews)): ?>
                        <p class="muted small" style="margin:0;">Chưa có đánh giá nào cho mã nguồn này.</p>
                    <?php else: ?>
                        <div class="stack-sm">
                            <?php foreach ($reviews as $rv): ?>
                                <div style="padding:14px 16px; border:1px solid var(--border); border-radius:12px; background:var(--bg-soft);">
                                    <div class="between">
                                        <div>
                                            <strong><?= e($rv['full_name']) ?></strong>
                                            <span class="badge badge-success xs" style="margin-left:6px;">✓ Đã mua</span>
                                        </div>
                                        <span class="text-warning small"><?= str_repeat('★', (int) $rv['rating']) ?><?= str_repeat('☆', 5 - (int) $rv['rating']) ?></span>
                                    </div>
                                    <p class="soft small" style="margin:8px 0 4px;"><?= e($rv['comment']) ?></p>
                                    <div class="xs muted"><?= format_datetime($rv['created_at']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Sticky Purchase & Demo Sidebar -->
            <aside class="sticky-box stack">
                <div class="card card-body stack">
                    <div>
                        <div class="xs muted"><?= e($product['license_type']) ?></div>
                        <div class="flex" style="align-items:baseline; margin-top:4px;">
                            <span style="font-size:2rem; font-weight:800; color:var(--primary-hover);"><?= format_vnd($effPrice) ?></span>
                            <?php if ($hasSale): ?>
                                <span class="price-old" style="font-size:1rem;"><?= format_vnd($product['price']) ?></span>
                                <span class="badge badge-danger">-<?= discount_percent($product) ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="xs muted" style="margin-top:4px;">Giá trên chưa bao gồm Hosting/VPS và Tên miền.</div>
                    </div>

                    <?php if ($alreadyOwned): ?>
                        <a href="/downloads/<?= (int) $product['id'] ?>" class="btn btn-success btn-lg w-full">↓ Tải mã nguồn ngay</a>
                        <a href="/library" class="btn btn-secondary w-full">Xem License Key trong Thư viện</a>
                    <?php else: ?>
                        <form method="post" action="/orders/buy-now" class="stack-sm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="payment_method" value="VIETQR">
                            <button type="submit" class="btn btn-primary btn-lg w-full">Đặt mua ngay (VietQR / VNPay)</button>
                        </form>
                        <div class="flex" style="gap:10px;">
                            <form method="post" action="/cart/add" style="flex:1;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button type="submit" class="btn btn-secondary w-full">+ Thêm vào giỏ</button>
                            </form>
                            <form method="post" action="/account/wishlist/toggle">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button type="submit" class="btn btn-ghost" title="Lưu yêu thích"><?= $inWishlist ? '♥' : '♡' ?></button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <ul class="feature-list small" style="padding-top:12px; border-top:1px solid var(--border);">
                        <li>Giao mã nguồn `.zip` & License Key tự động 24/7</li>
                        <li>Miễn phí hỗ trợ cài đặt lần đầu lên Hosting/VPS</li>
                        <li>Cập nhật bản vá lỗi và nâng cấp miễn phí</li>
                        <li>Gói tải dung lượng: <strong><?= format_bytes(isset($product['file_size']) ? (int) $product['file_size'] : null) ?></strong></li>
                    </ul>
                </div>

                <?php if (!empty($product['demo_url']) || !empty($product['demo_admin_url']) || !empty($product['docs_url'])): ?>
                <div class="card card-body stack-sm">
                    <strong style="font-size:0.95rem;">Trải nghiệm Demo trực tiếp</strong>
                    <div class="demo-box stack-sm">
                        <?php if (!empty($product['demo_url'])): ?>
                            <a href="<?= e($product['demo_url']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm w-full">↗ Mở Demo Trang khách</a>
                        <?php endif; ?>
                        <?php if (!empty($product['demo_admin_url'])): ?>
                            <a href="<?= e($product['demo_admin_url']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm w-full">↗ Mở Demo Trang quản trị</a>
                        <?php endif; ?>
                        <?php if (!empty($product['demo_credentials'])): ?>
                            <div class="cred-row">
                                <span><?= e($product['demo_credentials']) ?></span>
                                <button type="button" class="btn btn-ghost btn-sm" style="padding:4px 8px;" data-copy="<?= e($product['demo_credentials']) ?>">Copy</button>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($product['docs_url'])): ?>
                            <a href="<?= e($product['docs_url']) ?>" target="_blank" rel="noopener" class="small text-primary">Xem tài liệu cài đặt →</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </aside>
        </div>

        <?php if (!empty($relatedProducts)): ?>
            <div style="margin-top:56px;">
                <h2 style="margin:0 0 20px;">Mã nguồn liên quan</h2>
                <div class="grid grid-3">
                    <?php foreach ($relatedProducts as $rel): ?>
                        <?= View::partial('partials/product-card', ['product' => $rel]) ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
