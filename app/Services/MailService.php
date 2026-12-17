<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Env;

final class MailService
{
    public function __construct(
        private readonly SettingService $settings = new SettingService()
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->settings->get('smtp_host', '') !== ''
            && $this->settings->get('smtp_username', '') !== ''
            && $this->settings->get('smtp_password', '') !== '';
    }

    /**
     * Sends an email via SMTP when configured; in local mode without SMTP, logs the message
     * and returns delivered=false with local_preview=true so development works out of the box.
     */
    public function send(string $toEmail, string $subject, string $htmlBody, string $plainBody = ''): array
    {
        $toEmail = trim($toEmail);
        $storeName = $this->settings->get('store_name', 'CodeVault Store');
        $fromEmail = $this->settings->get('smtp_from_email', '') ?: $this->settings->get('smtp_username', '') ?: $this->settings->get('support_email', 'no-reply@codevault.store');
        $fromName = $this->settings->get('smtp_from_name', '') ?: $storeName;

        if (!$this->isConfigured()) {
            app_log('mail', 'Local mail preview (SMTP not configured)', [
                'to' => $toEmail,
                'subject' => $subject,
                'plain' => $plainBody !== '' ? $plainBody : strip_tags($htmlBody),
            ]);
            if (Env::isLocal()) {
                return ['delivered' => false, 'mode' => 'local_log'];
            }
            throw new AppException('Hệ thống chưa cấu hình máy chủ Email (SMTP). Vui lòng cấu hình trong Admin → Cấu hình.', 503);
        }

        $host = $this->settings->get('smtp_host', '');
        $port = max(1, (int) $this->settings->get('smtp_port', '587'));
        $encryption = strtolower($this->settings->get('smtp_encryption', 'tls'));
        $username = $this->settings->get('smtp_username', '');
        $password = $this->settings->get('smtp_password', '');

        $this->sendViaSmtp(
            $host,
            $port,
            $encryption,
            $username,
            $password,
            $fromEmail,
            $fromName,
            $toEmail,
            $subject,
            $htmlBody,
            $plainBody !== '' ? $plainBody : strip_tags($htmlBody)
        );

        app_log('mail', 'Email sent via SMTP', ['to' => $toEmail, 'subject' => $subject]);
        return ['delivered' => true, 'mode' => 'smtp'];
    }

    public function buildOtpHtml(string $title, string $code, string $subtitle, int $minutes = 10): string
    {
        $storeName = e($this->settings->get('store_name', 'CodeVault Store'));
        $safeTitle = e($title);
        $safeCode = e($code);
        $safeSubtitle = e($subtitle);
        return <<<HTML
<!DOCTYPE html>
<html lang="vi">
<body style="margin:0;padding:32px 16px;background:#f7f5f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#111318;">
  <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e6e3dc;border-radius:16px;overflow:hidden;">
    <div style="padding:24px 28px;border-bottom:1px solid #e6e3dc;background:#111318;color:#ffffff;">
      <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;color:#ff8666;font-weight:700;">{$storeName}</div>
      <h1 style="margin:6px 0 0;font-size:20px;line-height:1.3;">{$safeTitle}</h1>
    </div>
    <div style="padding:28px;">
      <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#475569;">{$safeSubtitle}</p>
      <div style="text-align:center;padding:20px;background:#faf9f6;border:1px dashed #d6d2c8;border-radius:12px;margin-bottom:20px;">
        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.12em;color:#64748b;margin-bottom:8px;">Mã xác thực 6 chữ số</div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:34px;font-weight:800;letter-spacing:0.24em;color:#e84c22;">{$safeCode}</div>
      </div>
      <p style="margin:0;font-size:13px;color:#64748b;line-height:1.6;">
        Mã có hiệu lực trong <strong>{$minutes} phút</strong> và chỉ dùng được một lần. Nếu bạn không yêu cầu mã này, hãy bỏ qua email.
      </p>
    </div>
  </div>
</body>
</html>
HTML;
    }

    private function sendViaSmtp(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $plainBody
    ): void {
        $transport = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($transport, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            throw new AppException("Không thể kết nối máy chủ SMTP ({$errstr}).", 502);
        }
        stream_set_timeout($socket, 12);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . (gethostname() ?: 'localhost'), [250]);

            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new AppException('Không thể bật mã hóa STARTTLS với máy chủ SMTP.', 502);
                }
                $this->command($socket, 'EHLO ' . (gethostname() ?: 'localhost'), [250]);
            }

            $this->command($socket, 'AUTH LOGIN', [334]);
            $this->command($socket, base64_encode($username), [334]);
            $this->command($socket, base64_encode($password), [235]);

            $this->command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $boundary = 'cv_' . bin2hex(random_bytes(8));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

            $headers = [
                'Date: ' . gmdate('r'),
                'From: ' . $encodedFrom . ' <' . $fromEmail . '>',
                'To: <' . $toEmail . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $body = implode("\r\n", [
                '--' . $boundary,
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($plainBody)),
                '--' . $boundary,
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($htmlBody)),
                '--' . $boundary . '--',
            ]);

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            $payload = preg_replace('/^\./m', '..', $payload) ?? $payload;

            fwrite($socket, $payload . "\r\n.\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221, 250]);
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, string $cmd, array $expectedCodes): string
    {
        fwrite($socket, $cmd . "\r\n");
        return $this->expect($socket, $expectedCodes);
    }

    private function expect($socket, array $expectedCodes): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new AppException('Lỗi gửi email SMTP (mã ' . $code . '). Kiểm tra lại cấu hình SMTP.', 502);
        }
        return $response;
    }
}
