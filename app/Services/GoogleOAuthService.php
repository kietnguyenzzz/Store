<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;

final class GoogleOAuthService
{
    private const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    private const USERINFO_ENDPOINT = 'https://www.googleapis.com/oauth2/v3/userinfo';

    public function __construct(
        private readonly SettingService $settings = new SettingService()
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function clientId(): string
    {
        return trim($this->settings->get('google_client_id', ''));
    }

    public function clientSecret(): string
    {
        return trim($this->settings->get('google_client_secret', ''));
    }

    public function redirectUri(): string
    {
        return full_url('/auth/google/callback');
    }

    public function buildAuthorizationUrl(string $state): string
    {
        if (!$this->isConfigured()) {
            throw new AppException('Đăng nhập Google chưa được cấu hình. Admin vui lòng điền Google Client ID & Secret trong Admin → Cấu hình.', 503);
        }

        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return self::AUTH_ENDPOINT . '?' . $query;
    }

    /**
     * Exchanges the Google authorization code for a verified user profile.
     *
     * @return array{google_id:string,email:string,name:string,avatar_url:?string}
     */
    public function exchangeCodeForProfile(string $code): array
    {
        if (!$this->isConfigured()) {
            throw new AppException('Đăng nhập Google chưa được cấu hình.', 503);
        }
        $code = trim($code);
        if ($code === '') {
            throw new AppException('Thiếu mã xác thực từ Google.', 400);
        }

        $tokenResponse = $this->httpPostForm(self::TOKEN_ENDPOINT, [
            'code' => $code,
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = (string) ($tokenResponse['access_token'] ?? '');
        if ($accessToken === '') {
            throw new AppException('Không thể lấy Access Token từ Google. Kiểm tra lại Client Secret và Redirect URI.', 401);
        }

        $info = $this->httpGetJson(self::USERINFO_ENDPOINT, [
            'Authorization: Bearer ' . $accessToken,
        ]);

        $googleId = trim((string) ($info['sub'] ?? ''));
        $email = strtolower(trim((string) ($info['email'] ?? '')));
        $verified = (bool) ($info['email_verified'] ?? false);
        $name = trim((string) ($info['name'] ?? ''));
        $avatar = trim((string) ($info['picture'] ?? '')) ?: null;

        if ($googleId === '' || $email === '' || !$verified) {
            throw new AppException('Tài khoản Google chưa xác minh email hợp lệ.', 403);
        }

        return [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name !== '' ? $name : (explode('@', $email)[0] ?: 'Member'),
            'avatar_url' => $avatar,
        ];
    }

    private function httpPostForm(string $url, array $fields): array
    {
        $payload = http_build_query($fields);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            ]);
            $raw = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if (!is_string($raw)) {
                throw new AppException('Lỗi kết nối tới Google OAuth: ' . $err, 502);
            }
            return (array) json_decode($raw, true);
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
                'content' => $payload,
                'timeout' => 12,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if (!is_string($raw)) {
            throw new AppException('Không thể kết nối tới máy chủ Google OAuth.', 502);
        }
        return (array) json_decode($raw, true);
    }

    private function httpGetJson(string $url, array $headers = []): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $headers),
            ]);
            $raw = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if (!is_string($raw)) {
                throw new AppException('Lỗi lấy thông tin tài khoản Google: ' . $err, 502);
            }
            return (array) json_decode($raw, true);
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", array_merge(['Accept: application/json'], $headers)) . "\r\n",
                'timeout' => 12,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if (!is_string($raw)) {
            throw new AppException('Không thể lấy thông tin tài khoản từ Google.', 502);
        }
        return (array) json_decode($raw, true);
    }
}
