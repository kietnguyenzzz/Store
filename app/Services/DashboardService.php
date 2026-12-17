<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class DashboardService
{
    public function getAdminMetrics(): array
    {
        $pdo = Database::connection();

        $totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'PAID'")->fetchColumn();
        $paidOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'PAID'")->fetchColumn();
        $pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'PENDING_PAYMENT'")->fetchColumn();
        $totalCustomers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'CUSTOMER'")->fetchColumn();
        $activeProducts = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE active = 1")->fetchColumn();
        $totalDownloads = (int) $pdo->query("SELECT COALESCE(SUM(download_count), 0) FROM products")->fetchColumn();

        // 14-day revenue series (works cleanly on both MySQL & SQLite)
        $since = gmdate('Y-m-d', time() - 13 * 86400) . ' 00:00:00';
        $stmt = $pdo->prepare(
            "SELECT SUBSTR(paid_at, 1, 10) AS day_key, COALESCE(SUM(total), 0) AS revenue, COUNT(*) AS orders_count
             FROM orders
             WHERE status = 'PAID' AND paid_at >= :since
             GROUP BY SUBSTR(paid_at, 1, 10)
             ORDER BY day_key ASC"
        );
        $stmt->execute(['since' => $since]);
        $byDay = [];
        foreach ($stmt->fetchAll() as $row) {
            $byDay[$row['day_key']] = [
                'revenue' => (float) $row['revenue'],
                'orders' => (int) $row['orders_count'],
            ];
        }

        $chartDays = [];
        $maxRevenue = 0.0;
        for ($i = 13; $i >= 0; $i--) {
            $dayKey = gmdate('Y-m-d', time() - $i * 86400);
            $rev = $byDay[$dayKey]['revenue'] ?? 0.0;
            if ($rev > $maxRevenue) {
                $maxRevenue = $rev;
            }
            $chartDays[] = [
                'date' => $dayKey,
                'label' => date('d/m', strtotime($dayKey)),
                'revenue' => $rev,
                'orders' => $byDay[$dayKey]['orders'] ?? 0,
            ];
        }

        $topProducts = $pdo->query(
            "SELECT p.id, p.product_code, p.name, p.slug, p.price, p.sale_price, p.download_count,
                    COUNT(oi.id) AS sales_count, COALESCE(SUM(oi.unit_price), 0) AS revenue
             FROM products p
             LEFT JOIN order_items oi ON oi.product_id = p.id
             LEFT JOIN orders o ON o.id = oi.order_id AND o.status = 'PAID'
             GROUP BY p.id
             ORDER BY revenue DESC, p.download_count DESC
             LIMIT 5"
        )->fetchAll();

        $recentOrders = $pdo->query(
            "SELECT o.order_code, o.status, o.total, o.payment_method, o.created_at, u.username, u.email
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             ORDER BY o.created_at DESC
             LIMIT 8"
        )->fetchAll();

        $checklist = $this->buildGoLiveChecklist($pdo);

        return [
            'total_revenue' => $totalRevenue,
            'paid_orders' => $paidOrders,
            'pending_orders' => $pendingOrders,
            'total_customers' => $totalCustomers,
            'active_products' => $activeProducts,
            'total_downloads' => $totalDownloads,
            'chart_days' => $chartDays,
            'chart_max_revenue' => max(1.0, $maxRevenue),
            'top_products' => $topProducts,
            'recent_orders' => $recentOrders,
            'checklist' => $checklist,
        ];
    }

    private function buildGoLiveChecklist(\PDO $pdo): array
    {
        $settings = new SettingService();
        $mailer = new MailService($settings);

        $bankNo = trim($settings->get('bank_account_no', ''));
        $bankReady = $bankNo !== '' && $bankNo !== '0123456789';

        $autoPayReady = $settings->hasSecret('sepay_webhook_secret')
            || $settings->hasSecret('casso_secure_token')
            || ($settings->get('vnpay_tmn_code', '') !== '' && $settings->hasSecret('vnpay_hash_secret'));

        $smtpReady = $mailer->isConfigured();

        $deliverableProducts = (int) $pdo->query(
            "SELECT COUNT(*) FROM products WHERE active = 1 AND ((file_path IS NOT NULL AND file_path != '') OR (external_download_url IS NOT NULL AND external_download_url != ''))"
        )->fetchColumn();

        $adminRow = $pdo->query("SELECT password_hash FROM users WHERE role = 'ADMIN' ORDER BY id ASC LIMIT 1")->fetch();
        $defaultPasswordChanged = $adminRow ? !password_verify('Admin@123', (string) $adminRow['password_hash']) : true;

        $supportReady = (trim($settings->get('support_telegram', '')) !== '' && !str_contains($settings->get('support_telegram', ''), 'codevaultstore'))
            || (trim($settings->get('support_zalo', '')) !== '' && !str_contains($settings->get('support_zalo', ''), '0900000000'));

        $items = [
            [
                'done' => $deliverableProducts > 0,
                'title' => 'Đăng mã nguồn kèm file .ZIP hoặc link tải',
                'detail' => $deliverableProducts > 0 ? "Đang có {$deliverableProducts} mã nguồn sẵn sàng giao tự động." : 'Hãy đăng ít nhất 1 sản phẩm có file tải.',
                'action_url' => '/admin/products/new',
                'action_label' => 'Đăng sản phẩm',
            ],
            [
                'done' => $bankReady,
                'title' => 'Cập nhật số tài khoản ngân hàng VietQR thật',
                'detail' => $bankReady ? 'Đã cấu hình tài khoản ngân hàng nhận tiền.' : 'Đang dùng STK mẫu 0123456789 — cần đổi sang STK của bạn.',
                'action_url' => '/admin/settings',
                'action_label' => 'Cấu hình VietQR',
            ],
            [
                'done' => $autoPayReady,
                'title' => 'Kết nối đối soát thanh toán tự động (SePay / Casso / VNPay)',
                'detail' => $autoPayReady ? 'Đã kích hoạt khóa thanh toán tự động 24/7.' : 'Thêm Webhook Secret hoặc VNPay key để tự duyệt đơn.',
                'action_url' => '/admin/settings',
                'action_label' => 'Cài đặt cổng',
            ],
            [
                'done' => $smtpReady,
                'title' => 'Cấu hình Email SMTP (đăng nhập Email OTP & khôi phục mật khẩu)',
                'detail' => $smtpReady ? 'Máy chủ SMTP đã sẵn sàng gửi mã OTP.' : 'Nhập thông tin SMTP để khách đăng nhập bằng Email trên production.',
                'action_url' => '/admin/settings',
                'action_label' => 'Cấu hình SMTP',
            ],
            [
                'done' => $defaultPasswordChanged,
                'title' => 'Đổi mật khẩu Admin mặc định',
                'detail' => $defaultPasswordChanged ? 'Mật khẩu quản trị đã được bảo vệ.' : 'Đang dùng mật khẩu mặc định Admin@123 — hãy đổi ngay trước khi public.',
                'action_url' => '/account/profile',
                'action_label' => 'Đổi mật khẩu',
            ],
            [
                'done' => $supportReady,
                'title' => 'Cập nhật kênh hỗ trợ Telegram / Zalo của shop',
                'detail' => $supportReady ? 'Đã cập nhật thông tin liên hệ hỗ trợ.' : 'Đang dùng link hỗ trợ mẫu — hãy thay bằng link của bạn.',
                'action_url' => '/admin/settings',
                'action_label' => 'Cập nhật liên hệ',
            ],
        ];

        $completed = count(array_filter($items, static fn(array $i): bool => $i['done']));
        return [
            'items' => $items,
            'completed' => $completed,
            'total' => count($items),
            'percent' => (int) round(($completed / max(1, count($items))) * 100),
        ];
    }
}
