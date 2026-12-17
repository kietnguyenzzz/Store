<?php
declare(strict_types=1);

function seed_codevault_database(PDO $pdo): void
{
    $now = gmdate('Y-m-d H:i:s');

    // 1. Users
    $ensureUser = static function (string $username, string $fullName, string $email, string $password, string $role) use ($pdo, $now): int {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $stmt->execute(['u' => $username, 'e' => $email]);
        $existing = $stmt->fetchColumn();
        if ($existing) {
            return (int) $existing;
        }
        $ins = $pdo->prepare('INSERT INTO users (username, full_name, email, password_hash, role, enabled, created_at, updated_at) VALUES (:u, :f, :e, :p, :r, 1, :c, :up)');
        $ins->execute([
            'u' => $username,
            'f' => $fullName,
            'e' => $email,
            'p' => password_hash($password, PASSWORD_BCRYPT),
            'r' => $role,
            'c' => $now,
            'up' => $now,
        ]);
        return (int) $pdo->lastInsertId();
    };

    $ensureUser('admin', 'Quản trị CodeVault', 'admin@codevault.store', 'Admin@123', 'ADMIN');
    $ensureUser('customer', 'Nguyễn Minh Khôi', 'customer@codevault.store', 'Customer@123', 'CUSTOMER');

    // 2. Categories
    $ensureCategory = static function (string $name, string $slug, string $desc, string $icon, int $sort) use ($pdo, $now): int {
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :s LIMIT 1');
        $stmt->execute(['s' => $slug]);
        $existing = $stmt->fetchColumn();
        if ($existing) {
            return (int) $existing;
        }
        $ins = $pdo->prepare('INSERT INTO categories (name, slug, description, icon, sort_order, active, created_at, updated_at) VALUES (:n, :s, :d, :i, :so, 1, :c, :u)');
        $ins->execute(['n' => $name, 's' => $slug, 'd' => $desc, 'i' => $icon, 'so' => $sort, 'c' => $now, 'u' => $now]);
        return (int) $pdo->lastInsertId();
    };

    $catWeb = $ensureCategory('Mã nguồn Website', 'ma-nguon-website', 'Hệ thống website thương mại điện tử, bán tài khoản số, booking và landing page tự vận hành.', 'globe', 1);
    $catSaas = $ensureCategory('SaaS & Quản trị', 'saas-quan-tri', 'Bộ khung SaaS đa tenant, CRM, quản lý dự án và dashboard phân tích dữ liệu chuẩn production.', 'layers', 2);
    $catApi = $ensureCategory('Backend API & Microservice', 'backend-api', 'Starter kit REST/GraphQL API, cổng thanh toán tự động, xác thực JWT/OAuth2 và webhook.', 'server', 3);
    $catTool = $ensureCategory('Tool & Automation', 'tool-automation', 'Công cụ CLI, bot Telegram/Zalo, cronjob monitor và script tự động hóa vận hành.', 'terminal', 4);

    // 3. Create sample placeholder zip in storage/packages/ so demo downloads actually work!
    $packagesDir = dirname(__DIR__) . '/storage/packages';
    if (!is_dir($packagesDir)) {
        @mkdir($packagesDir, 0775, true);
    }
    $sampleZipRel = 'demo-codevault-starter.zip';
    $sampleZipAbs = $packagesDir . '/' . $sampleZipRel;
    if (!is_file($sampleZipAbs) && class_exists(ZipArchive::class)) {
        $zip = new ZipArchive();
        if ($zip->open($sampleZipAbs, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFromString('README.md', "# CodeVault Store — Source Code Package\n\nCảm ơn bạn đã mua mã nguồn tại CodeVault Store!\n\n## Hướng dẫn cài đặt nhanh\n1. Giải nén file vào thư mục webroot.\n2. Copy `.env.example` thành `.env` và cấu hình MySQL.\n3. Chạy `php database/migrate.php` để khởi tạo bảng.\n4. Truy cập website và kích hoạt License Key của bạn.\n");
            $zip->addFromString('VERSION.txt', "1.0.0\nBuilt by CodeVault Store\n");
            $zip->close();
        }
    }
    $sampleZipSize = is_file($sampleZipAbs) ? (int) filesize($sampleZipAbs) : 1024;

    // 4. Products
    $products = [
        [
            'category_id' => $catWeb,
            'product_code' => 'CV-SHOPKEY',
            'name' => 'ShopKey Pro — Hệ Thống Bán Key & Tài Khoản Số Tự Động',
            'slug' => 'shopkey-pro-ban-key-tai-khoan-so',
            'badge_text' => 'Bán chạy',
            'short_description' => 'Website bán key phần mềm, tài khoản số, nạp tiền tự động VietQR/SePay/VNPay và giao hàng tức thì 24/7.',
            'description' => "ShopKey Pro là bộ mã nguồn hoàn chỉnh giúp bạn mở shop bán key bản quyền, mã kích hoạt và sản phẩm số tự động hoàn toàn.\n\nHệ thống hỗ trợ nạp tiền tự động qua VietQR (SePay/Casso), tích hợp VNPay, quản lý kho key thông minh chống trùng lặp, cấp mã giảm giá, lịch sử giao dịch minh bạch và trang quản trị trực quan.",
            'features_text' => "Nạp tiền & thanh toán tự động 24/7 qua VietQR, SePay, Casso, VNPay\nQuản lý kho key/tài khoản số tự động xuất hàng khi thanh toán xong\nHệ thống mã giảm giá, chiết khấu đại lý và cộng tác viên\nBảo mật 2 lớp, chống spam đơn, log hoạt động quản trị chi tiết\nGiao diện Dark/Light tối ưu SEO và tốc độ tải dưới 0.5s",
            'requirements_text' => "PHP 8.2+ (khuyến nghị PHP 8.3) kèm PDO MySQL, OpenSSL, cURL\nMySQL 8.0 hoặc MariaDB 10.6+\nVPS/Hosting hỗ trợ Apache/Nginx (1 vCPU, 1GB RAM trở lên)",
            'tech_stack' => 'PHP 8.3, MySQL 8, Vanilla JS, VietQR, SePay',
            'tags' => 'shopkey, ban-key, tai-khoan-so, vietqr, php',
            'price' => 2500000,
            'sale_price' => 1890000,
            'version' => '3.2.0',
            'changelog' => "v3.2.0 — Bổ sung webhook Casso & cải thiện tốc độ xuất kho key\nv3.1.0 — Thêm chế độ Light/Dark và xuất báo cáo doanh thu\nv3.0.0 — Viết lại lõi PHP 8.3 chuẩn MVC, tăng gấp 3 tốc độ phản hồi",
            'license_type' => '1 License vĩnh viễn / 1 Domain',
            'demo_url' => 'https://demo.codevault.store/shopkey',
            'demo_admin_url' => 'https://demo.codevault.store/shopkey/admin',
            'demo_credentials' => 'admin / 123456',
            'docs_url' => 'https://docs.codevault.store/shopkey',
            'featured' => 1,
            'download_count' => 148,
        ],
        [
            'category_id' => $catWeb,
            'product_code' => 'CV-LDPAGE',
            'name' => 'LDPage Builder — Nền Tảng Tạo Landing Page Bán Hàng',
            'slug' => 'ldpage-builder-tao-landing-page',
            'badge_text' => 'Mới nhất',
            'short_description' => 'Bộ mã nguồn kéo-thả tạo Landing Page chuyển đổi cao, gắn tên miền riêng và đồng bộ đơn hàng về Telegram/Zalo.',
            'description' => "LDPage Builder cho phép triển khai hàng chục Landing Page giới thiệu sản phẩm/dịch vụ chỉ từ một trang quản trị duy nhất.\n\nTích hợp sẵn các block Hero, bảng giá, đánh giá khách hàng, form đặt hàng, pixel đo lường quảng cáo và xuất hóa đơn nhanh.",
            'features_text' => "Trình dựng section kéo-thả trực quan không cần viết code\nGắn nhiều tên miền riêng trên cùng một hệ thống\nTự động bắn thông báo đơn hàng mới về Telegram Bot\nTích hợp Facebook Pixel, Google Analytics, TikTok Pixel",
            'requirements_text' => "PHP 8.2+, MySQL 8.0, Nginx/Apache\nVPS 2 vCPU / 2GB RAM nếu chạy đa tên miền",
            'tech_stack' => 'PHP 8.3, MySQL, AlpineJS, Tailwind CSS',
            'tags' => 'landing-page, marketing, builder, php',
            'price' => 2000000,
            'sale_price' => 1490000,
            'version' => '2.1.0',
            'changelog' => "v2.1.0 — Bổ sung 12 mẫu section mới & tối ưu Core Web Vitals\nv2.0.0 — Hỗ trợ gắn custom domain tự động",
            'license_type' => '1 License vĩnh viễn',
            'demo_url' => 'https://demo.codevault.store/ldpage',
            'demo_admin_url' => 'https://demo.codevault.store/ldpage/admin',
            'demo_credentials' => 'admin / 123456',
            'docs_url' => 'https://docs.codevault.store/ldpage',
            'featured' => 1,
            'download_count' => 94,
        ],
        [
            'category_id' => $catSaas,
            'product_code' => 'CV-SAASPRO',
            'name' => 'SaaS Core Kit — Bộ Khung Đa Tenant & Thanh Toán Định Kỳ',
            'slug' => 'saas-core-kit-da-tenant',
            'badge_text' => 'Bán chạy',
            'short_description' => 'Tiết kiệm 3 tháng phát triển với bộ khung SaaS có sẵn Workspace, phân quyền RBAC, gói cước và cổng thanh toán.',
            'description' => "SaaS Core Kit được thiết kế dành riêng cho các đội ngũ muốn ra mắt sản phẩm phần mềm dịch vụ nhanh chóng.\n\nKiến trúc sạch sẽ, tách biệt rõ tầng Service/Repository, dễ dàng tùy biến thêm nghiệp vụ cốt lõi của bạn mà không lo nợ kỹ thuật.",
            'features_text' => "Quản lý Workspace/Team và mời thành viên qua email\nPhân quyền RBAC chi tiết theo vai trò\nQuản lý gói cước (Free / Pro / Enterprise) & gia hạn tự động\nAPI key cho khách hàng tích hợp và Audit Log đầy đủ",
            'requirements_text' => "PHP 8.3, MySQL 8 hoặc PostgreSQL 15\nRedis (tùy chọn cho queue/cache)",
            'tech_stack' => 'PHP 8.3, MySQL, REST API, Redis, Docker',
            'tags' => 'saas, rbac, multi-tenant, starter-kit',
            'price' => 3200000,
            'sale_price' => null,
            'version' => '1.8.0',
            'changelog' => "v1.8.0 — Thêm webhook billing và xuất hóa đơn PDF\nv1.5.0 — Nâng cấp RBAC & Audit Log",
            'license_type' => 'Commercial License',
            'demo_url' => 'https://demo.codevault.store/saas',
            'demo_admin_url' => 'https://demo.codevault.store/saas/admin',
            'demo_credentials' => 'admin@demo.vn / Demo@123',
            'docs_url' => 'https://docs.codevault.store/saas',
            'featured' => 1,
            'download_count' => 76,
        ],
        [
            'category_id' => $catApi,
            'product_code' => 'CV-PAYHUB',
            'name' => 'PayHub Gateway — Cổng Thanh Toán VietQR, SePay & VNPay',
            'slug' => 'payhub-gateway-vietqr-sepay-vnpay',
            'badge_text' => 'Mới',
            'short_description' => 'Microservice & SDK tích hợp thanh toán ngân hàng Việt Nam chuẩn idempotent, đối soát tự động và chống gian lận.',
            'description' => "PayHub Gateway đóng gói toàn bộ nghiệp vụ tích hợp thanh toán phổ biến nhất tại Việt Nam vào một dịch vụ gọn nhẹ.\n\nTự động sinh mã VietQR, xác thực chữ ký webhook SePay/Casso/VNPay, chống xử lý trùng giao dịch và cung cấp dashboard đối soát theo ngày.",
            'features_text' => "Sinh mã VietQR động theo chuẩn Napas247\nXác thực chữ ký HMAC-SHA512 cho VNPay IPN & Return\nWebhook Idempotency chống cộng tiền 2 lần\nTự động retry webhook về ứng dụng chính khi mạng lỗi",
            'requirements_text' => "PHP 8.2+ hoặc Docker Container\nMySQL 8 / SQLite, SSL (HTTPS) cho webhook",
            'tech_stack' => 'PHP 8.3, VietQR, SePay, Casso, VNPay',
            'tags' => 'payment, vietqr, vnpay, sepay, webhook',
            'price' => 1290000,
            'sale_price' => 990000,
            'version' => '2.0.1',
            'changelog' => "v2.0.1 — Vá lỗi xử lý giao dịch chuyển khoản trễ sau hạn\nv2.0.0 — Hỗ trợ đồng thời SePay và Casso",
            'license_type' => 'Unlimited Projects',
            'demo_url' => 'https://demo.codevault.store/payhub',
            'demo_admin_url' => null,
            'demo_credentials' => null,
            'docs_url' => 'https://docs.codevault.store/payhub',
            'featured' => 0,
            'download_count' => 112,
        ],
        [
            'category_id' => $catTool,
            'product_code' => 'CV-CRONMON',
            'name' => 'CronMon Pro — Hệ Thống Giám Sát Uptime & Cronjob',
            'slug' => 'cronmon-pro-giam-sat-uptime-cronjob',
            'badge_text' => null,
            'short_description' => 'Theo dõi tình trạng website, API và cronjob 24/7, cảnh báo tức thì qua Telegram/Discord khi sự cố xảy ra.',
            'description' => "CronMon Pro giúp lập trình viên và doanh nghiệp chủ động phát hiện lỗi downtime, hết hạn SSL hoặc cronjob không chạy trước khi khách hàng báo lỗi.\n\nHỗ trợ trang Status Page công khai và báo cáo độ ổn định (SLA) theo tháng.",
            'features_text' => "Kiểm tra HTTP/HTTPS, Ping, Port và hết hạn chứng chỉ SSL\nGiám sát heartbeat cho Cronjob & Backup định kỳ\nCảnh báo đa kênh: Telegram, Discord, Slack, Email\nTrang Public Status Page tùy chỉnh theo thương hiệu",
            'requirements_text' => "PHP 8.2+, cURL extension, Cronjob mỗi 1 phút\nMySQL 8.0",
            'tech_stack' => 'PHP 8.3, cURL, MySQL, Telegram Bot API',
            'tags' => 'uptime, monitoring, cronjob, devops',
            'price' => 890000,
            'sale_price' => 690000,
            'version' => '1.4.0',
            'changelog' => "v1.4.0 — Thêm kiểm tra hạn SSL & cảnh báo trước 14 ngày",
            'license_type' => '1 License vĩnh viễn',
            'demo_url' => 'https://demo.codevault.store/cronmon',
            'demo_admin_url' => 'https://demo.codevault.store/cronmon/admin',
            'demo_credentials' => 'admin / 123456',
            'docs_url' => 'https://docs.codevault.store/cronmon',
            'featured' => 0,
            'download_count' => 63,
        ],
        [
            'category_id' => $catSaas,
            'product_code' => 'CV-CHATHUB',
            'name' => 'ChatHub AI — Widget CSKH Đa Kênh & Trợ Lý Tự Động',
            'slug' => 'chathub-ai-widget-cskh-da-kenh',
            'badge_text' => 'Mới nhất',
            'short_description' => 'Gom tin nhắn khách hàng từ Website, Zalo, Telegram về một màn hình quản lý duy nhất kèm kịch bản trả lời tự động.',
            'description' => "ChatHub AI giúp shop bán hàng và doanh nghiệp số phản hồi khách hàng chỉ trong vài giây.\n\nNhúng 1 dòng script lên mọi website, phân chia hội thoại cho nhân viên, gắn nhãn khách hàng tiềm năng và thống kê hiệu suất CSKH.",
            'features_text' => "Nhúng Live Chat siêu nhẹ (< 15KB) vào bất kỳ website nào\nĐồng bộ tin nhắn Telegram & Zalo OA tập trung\nTrả lời nhanh theo mẫu (Quick Replies) và FAQ tự động\nGắn thẻ phân loại khách hàng & lịch sử đơn hàng",
            'requirements_text' => "PHP 8.3, MySQL 8, HTTPS cho Webhook",
            'tech_stack' => 'PHP 8.3, Vanilla JS, REST API, Webhooks',
            'tags' => 'livechat, cskh, telegram, zalo, ai',
            'price' => 1790000,
            'sale_price' => null,
            'version' => '1.2.0',
            'changelog' => "v1.2.0 — Bổ sung bộ lọc hội thoại chưa đọc và thống kê phản hồi",
            'license_type' => '1 License vĩnh viễn',
            'demo_url' => 'https://demo.codevault.store/chathub',
            'demo_admin_url' => 'https://demo.codevault.store/chathub/admin',
            'demo_credentials' => 'admin / 123456',
            'docs_url' => 'https://docs.codevault.store/chathub',
            'featured' => 1,
            'download_count' => 52,
        ],
    ];

    $checkProd = $pdo->prepare('SELECT id FROM products WHERE product_code = :code LIMIT 1');
    $insProd = $pdo->prepare(
        'INSERT INTO products (
            category_id, product_code, name, slug, badge_text, short_description, description,
            features_text, requirements_text, tech_stack, tags, price, sale_price, version,
            changelog, license_type, thumbnail_url, gallery_json, demo_url, demo_admin_url,
            demo_credentials, docs_url, file_path, file_original_name, file_size,
            external_download_url, download_count, featured, active, created_at, updated_at
        ) VALUES (
            :category_id, :product_code, :name, :slug, :badge_text, :short_description, :description,
            :features_text, :requirements_text, :tech_stack, :tags, :price, :sale_price, :version,
            :changelog, :license_type, :thumbnail_url, :gallery_json, :demo_url, :demo_admin_url,
            :demo_credentials, :docs_url, :file_path, :file_original_name, :file_size,
            :external_download_url, :download_count, :featured, 1, :created_at, :updated_at
        )'
    );

    foreach ($products as $p) {
        $checkProd->execute(['code' => $p['product_code']]);
        if ($checkProd->fetchColumn()) {
            continue;
        }
        $insProd->execute([
            'category_id' => $p['category_id'],
            'product_code' => $p['product_code'],
            'name' => $p['name'],
            'slug' => $p['slug'],
            'badge_text' => $p['badge_text'],
            'short_description' => $p['short_description'],
            'description' => $p['description'],
            'features_text' => $p['features_text'],
            'requirements_text' => $p['requirements_text'],
            'tech_stack' => $p['tech_stack'],
            'tags' => $p['tags'],
            'price' => $p['price'],
            'sale_price' => $p['sale_price'],
            'version' => $p['version'],
            'changelog' => $p['changelog'],
            'license_type' => $p['license_type'],
            'thumbnail_url' => null,
            'gallery_json' => null,
            'demo_url' => $p['demo_url'],
            'demo_admin_url' => $p['demo_admin_url'],
            'demo_credentials' => $p['demo_credentials'],
            'docs_url' => $p['docs_url'],
            'file_path' => is_file($sampleZipAbs) ? $sampleZipRel : null,
            'file_original_name' => strtolower($p['product_code']) . '-v' . $p['version'] . '.zip',
            'file_size' => $sampleZipSize,
            'external_download_url' => null,
            'download_count' => $p['download_count'],
            'featured' => $p['featured'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    // 5. Coupons
    $ensureCoupon = static function (string $code, string $type, float $val, float $minOrder, ?float $maxDiscount, ?int $limit) use ($pdo, $now): void {
        $stmt = $pdo->prepare('SELECT id FROM coupons WHERE code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        if ($stmt->fetchColumn()) {
            return;
        }
        $ins = $pdo->prepare('INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, used_count, starts_at, expires_at, active, created_at) VALUES (:c, :t, :v, :m, :mx, :l, 0, NULL, NULL, 1, :cr)');
        $ins->execute(['c' => $code, 't' => $type, 'v' => $val, 'm' => $minOrder, 'mx' => $maxDiscount, 'l' => $limit, 'cr' => $now]);
    };

    $ensureCoupon('CODEVAULT10', 'PERCENT', 10, 500000, 300000, 100);
    $ensureCoupon('WELCOME100K', 'FIXED', 100000, 800000, null, 50);

    // 6. Default Store Settings
    $defaults = [
        'store_name' => 'CodeVault Store',
        'store_tagline' => 'Kho mã nguồn chất lượng cao — Tự vận hành, sẵn sàng triển khai',
        'announcement_text' => 'Miễn phí hỗ trợ cài đặt lần đầu · Cập nhật mã nguồn trọn đời · Thanh toán VietQR tự động 24/7',
        'bank_code' => 'MB',
        'bank_account_no' => '0123456789',
        'bank_account_name' => 'CODEVAULT STORE',
        'order_expiry_minutes' => '30',
        'support_telegram' => 'https://t.me/codevaultstore',
        'support_zalo' => 'https://zalo.me/0900000000',
        'support_email' => 'support@codevault.store',
        'company_tax_code' => '0318889999',
    ];
    $checkSetting = $pdo->prepare('SELECT setting_key FROM settings WHERE setting_key = :k LIMIT 1');
    $insSetting = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :u)');
    foreach ($defaults as $k => $v) {
        $checkSetting->execute(['k' => $k]);
        if (!$checkSetting->fetchColumn()) {
            $insSetting->execute(['k' => $k, 'v' => $v, 'u' => $now]);
        }
    }
}
