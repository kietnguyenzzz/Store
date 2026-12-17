<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\MailService;
use App\Services\SettingService;

final class AdminSettingController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        $values = (new SettingService())->adminFormValues();

        Response::html(View::render('admin/settings', [
            'pageTitle' => 'Cấu hình cửa hàng & Thanh toán',
            'values' => $values,
            'sepayWebhookUrl' => full_url('/api/webhooks/sepay'),
            'cassoWebhookUrl' => full_url('/api/webhooks/casso'),
            'vnpayIpnUrl' => full_url('/api/webhooks/vnpay-ipn'),
            'vnpayReturnUrl' => full_url('/payments/vnpay/return'),
            'googleRedirectUri' => full_url('/auth/google/callback'),
        ], 'layouts/admin'));
    }

    public function save(Request $request): void
    {
        Auth::requireAdmin($request);
        (new SettingService())->saveAll($request->allPost());
        Session::flash('success', 'Đã lưu cấu hình hệ thống, thanh toán & SMTP Email.');
        Response::redirect('/admin/settings');
    }

    public function testMail(Request $request): void
    {
        $admin = Auth::requireAdmin($request);
        try {
            $to = Validator::email((string) ($request->input('test_email', '') ?: $admin['email']));
            $mailer = new MailService();
            $html = $mailer->buildOtpHtml(
                'Kiểm tra cấu hình SMTP thành công',
                '888888',
                'Email thử nghiệm này xác nhận máy chủ SMTP của bạn đã sẵn sàng gửi mã đăng nhập Email OTP cho khách hàng.',
                10
            );
            $res = $mailer->send($to, 'Test SMTP — CodeVault Store', $html, 'SMTP test thanh cong.');
            if ($res['delivered']) {
                Session::flash('success', 'Đã gửi email thử nghiệm thành công tới ' . $to . '.');
            } else {
                Session::flash('success', 'SMTP chưa cấu hình — đã ghi log email thử nghiệm vào storage/logs/ (chế độ local).');
            }
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/settings');
    }
}
